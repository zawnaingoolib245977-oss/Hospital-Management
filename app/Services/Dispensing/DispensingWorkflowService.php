<?php

namespace App\Services\Dispensing;

use App\Contracts\DispensingInterface;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Services\DispensingStatusResolver;
use App\Services\PrescriptionStatusResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Dispenses a pending prescription in full.
 *
 * Authorization is handled by the caller. This service enforces the domain
 * rules: only pending prescriptions can be dispensed once, every prescribed
 * item must be fulfilled in full from non-expired stock using FEFO, prices
 * come from the selected batch, and stock plus dispensing records are
 * written inside a single transaction.
 */
class DispensingWorkflowService
{
    private const DISPENSING_CODE_PREFIX = 'DSP-';

    private const QUANTITY_PRECISION = 3;

    private const QUANTITY_EPSILON = 0.0001;

    public function __construct(
        private DispensingInterface $dispensings,
        private PrescriptionStatusResolver $prescriptionStatusResolver,
        private DispensingStatusResolver $dispensingStatusResolver,
    ) {}

    public function dispense(
        Prescription $prescription,
        ?User $dispenser = null,
        ?string $notes = null
    ): DispensingResult {
        $dispenser ??= Auth::user();

        if (! $dispenser instanceof User) {
            return DispensingResult::failed(
                'unauthenticated',
                'An authenticated dispenser is required to dispense a prescription.'
            );
        }

        $pendingStatus = $this->prescriptionStatusResolver->resolvePending();
        $dispensedStatus = $this->prescriptionStatusResolver->resolveDispensed();
        $completedStatus = $this->dispensingStatusResolver->resolveCompleted();
        $notes = $this->normalizedNotes($notes);

        $result = $this->dispensings->transaction(function () use (
            $prescription,
            $dispenser,
            $notes,
            $pendingStatus,
            $dispensedStatus,
            $completedStatus
        ): DispensingResult {
            $lockedPrescription = $this->dispensings->lockPrescriptionForDispensing(
                (int) $prescription->getKey()
            );

            if ($lockedPrescription === null) {
                return DispensingResult::failed(
                    'prescription_not_found',
                    'The prescription no longer exists.'
                );
            }

            if ($this->dispensings->findByPrescriptionId(
                (int) $lockedPrescription->getKey()
            ) !== null) {
                return DispensingResult::failed(
                    'already_dispensed',
                    'A dispensing already exists for this prescription.'
                );
            }

            if ((int) $lockedPrescription->status_option_id !== (int) $pendingStatus->getKey()) {
                return DispensingResult::failed(
                    'prescription_not_pending',
                    'Only pending prescriptions can be dispensed.'
                );
            }

            $visit = $lockedPrescription->consultation?->patientVisit;
            $patientId = $visit?->patient_id;
            if ($visit === null
                || $patientId === null
                || ($lockedPrescription->patient_id !== null
                    && (int) $lockedPrescription->patient_id !== (int) $patientId)
                || ! $this->dispensings->lockPaidInvoiceForVisit((int) $visit->getKey(), (int) $patientId)) {
                return DispensingResult::failed(
                    'payment_required',
                    'A paid cash invoice for this patient and visit is required before dispensing.'
                );
            }

            $items = $lockedPrescription->items;

            if ($items->isEmpty()) {
                return DispensingResult::failed(
                    'no_items',
                    'The prescription has no items to dispense.'
                );
            }

            $validationFailure = $this->validateItems($lockedPrescription, $items);

            if ($validationFailure !== null) {
                return $validationFailure;
            }

            $batchIds = [];

            foreach ($items as $item) {
                $batchIds = array_merge(
                    $batchIds,
                    $this->dispensings->availableBatchesForMedicine(
                        (int) $item->medicine_id
                    )->pluck('id')->all()
                );
            }

            $lockedBatches = $this->dispensings->lockBatches($batchIds);

            $batchesByMedicine = $this->usableBatchesByMedicine($lockedBatches);

            $batchRemaining = [];
            $allocatedByBatch = [];
            $dispensingItems = [];

            foreach ($items as $item) {
                $medicineId = (int) $item->medicine_id;
                $remaining = $this->roundQuantity((float) $item->quantity);

                foreach ($batchesByMedicine->get($medicineId, collect()) as $batch) {
                    if ($remaining <= self::QUANTITY_EPSILON) {
                        break;
                    }

                    if ((int) $batch->medicine_id !== $medicineId) {
                        return DispensingResult::failed(
                            'invalid_batch',
                            'A selected medicine batch does not match the prescribed medicine.'
                        );
                    }

                    $batchId = (int) $batch->getKey();

                    $available = $batchRemaining[$batchId]
                        ?? $this->roundQuantity((float) $batch->quantity_remaining);

                    if ($available <= self::QUANTITY_EPSILON) {
                        continue;
                    }

                    $quantity = $this->roundQuantity(min($available, $remaining));
                    $unitPrice = round((float) $batch->selling_price, 2);

                    $dispensingItems[] = [
                        'prescription_item_id' => $item->getKey(),
                        'medicine_id' => $medicineId,
                        'medicine_batch_id' => $batchId,
                        'quantity_dispensed' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => round($quantity * $unitPrice, 2),
                        'instructions' => $item->instructions,
                    ];

                    $batchRemaining[$batchId] = $this->roundQuantity($available - $quantity);
                    $allocatedByBatch[$batchId] = $this->roundQuantity(
                        ($allocatedByBatch[$batchId] ?? 0) + $quantity
                    );
                    $remaining = $this->roundQuantity($remaining - $quantity);
                }

                if ($remaining > self::QUANTITY_EPSILON) {
                    return DispensingResult::failed(
                        'insufficient_stock',
                        'Available stock is insufficient to dispense the full prescribed quantity.'
                    );
                }
            }

            $lockedBatchModels = $lockedBatches->keyBy(
                static fn (MedicineBatch $batch): int => (int) $batch->getKey()
            );

            $decrementPlan = [];

            foreach ($allocatedByBatch as $batchId => $quantity) {
                $batch = $lockedBatchModels->get((int) $batchId);

                if (! $batch instanceof MedicineBatch) {
                    return DispensingResult::failed(
                        'invalid_batch',
                        'A selected medicine batch is no longer available.'
                    );
                }

                $decrementPlan[] = [$batch, $quantity];
            }

            foreach ($decrementPlan as [$batch, $quantity]) {
                $this->dispensings->decrementBatchStock($batch, $quantity);
            }

            $dispensing = $this->dispensings->createWithItems([
                'dispensing_code' => $this->generateDispensingCode(),
                'prescription_id' => $lockedPrescription->getKey(),
                'dispensed_at' => now(),
                'status_option_id' => $completedStatus->getKey(),
                'dispensed_by' => $dispenser->getKey(),
                'notes' => $notes,
            ], $dispensingItems);

            $this->dispensings->updatePrescriptionStatus(
                $lockedPrescription,
                (int) $dispensedStatus->getKey()
            );

            return DispensingResult::created(
                $this->dispensings->findDetails((int) $dispensing->getKey()) ?? $dispensing
            );
        });

        if ($result->successful && $result->dispensing !== null) {
            try {
                app(\App\Services\PharmacistNotifications::class)->dispensingCompleted($result->dispensing, $dispenser);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $result;
    }

    public function hasPaidInvoice(Prescription $prescription): bool
    {
        $prescription->loadMissing('consultation.patientVisit');
        $visit = $prescription->consultation?->patientVisit;
        $patientId = $visit?->patient_id;

        if ($visit === null
            || $patientId === null
            || ($prescription->patient_id !== null && (int) $prescription->patient_id !== (int) $patientId)) {
            return false;
        }

        return $this->dispensings->hasPaidInvoiceForVisit((int) $visit->getKey(), (int) $patientId);
    }

    private function generateDispensingCode(): string
    {
        do {
            $code = self::DISPENSING_CODE_PREFIX.Str::upper(Str::random(10));
        } while ($this->dispensings->dispensingCodeExists($code));

        return $code;
    }

    private function validateItems(Prescription $prescription, iterable $items): ?DispensingResult
    {
        foreach ($items as $item) {
            if (! $item instanceof PrescriptionItem
                || (int) $item->prescription_id !== (int) $prescription->getKey()) {
                return DispensingResult::failed(
                    'invalid_prescription_item',
                    'A prescription item does not belong to this prescription.'
                );
            }

            if ($this->roundQuantity((float) $item->quantity) <= 0) {
                return DispensingResult::failed(
                    'invalid_quantity',
                    'Every prescription item must have a positive quantity.'
                );
            }

            if ($item->medicine === null
                || (int) $item->medicine->getKey() !== (int) $item->medicine_id) {
                return DispensingResult::failed(
                    'invalid_medicine',
                    'A prescription item is missing its medicine relationship.'
                );
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Collection<int, MedicineBatch>>
     */
    private function usableBatchesByMedicine(iterable $batches): Collection
    {
        $today = now()->toDateString();

        return collect($batches)
            ->filter(static fn (MedicineBatch $batch): bool => $batch->expiry_date !== null
                && $batch->expiry_date->toDateString() >= $today
                && (float) $batch->quantity_remaining > 0)
            ->values()
            ->groupBy(static fn (MedicineBatch $batch): int => (int) $batch->medicine_id);
    }

    private function roundQuantity(float $quantity): float
    {
        return round($quantity, self::QUANTITY_PRECISION);
    }

    private function normalizedNotes(?string $notes): ?string
    {
        $notes = trim((string) ($notes ?? ''));

        return $notes === '' ? null : $notes;
    }
}
