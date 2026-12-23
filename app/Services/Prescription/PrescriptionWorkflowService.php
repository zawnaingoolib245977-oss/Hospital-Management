<?php

namespace App\Services\Prescription;

use App\Contracts\DoctorProfileInterface;
use App\Contracts\PrescriptionInterface;
use App\Models\Consultation;
use App\Models\User;
use App\Models\Medicine;
use App\Support\UnitQuantity;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Creates a prescription for a completed consultation.
 *
 * Authorization is handled by the caller. This service enforces the domain
 * rules: the doctor must own the consultation, the parent visit must be
 * completed, exactly one prescription may exist per consultation, and every
 * selected medicine must be active.
 */
class PrescriptionWorkflowService
{
    private const PRESCRIPTION_CODE_PREFIX = 'RX-';

    public function __construct(
        private PrescriptionInterface $prescriptions,
        private DoctorProfileInterface $doctorProfiles,
        private VisitStatusResolver $visitStatusResolver,
        private PrescriptionStatusResolver $prescriptionStatusResolver,
    ) {}

    public function create(
        Consultation $consultation,
        array $data,
        ?User $doctor = null
    ): PrescriptionResult {
        $doctor ??= Auth::user();

        if (! $doctor instanceof User) {
            return PrescriptionResult::failed(
                'unauthenticated',
                'An authenticated doctor is required to create a prescription.'
            );
        }

        $doctorProfile = $this->doctorProfiles->findByUserId((int) $doctor->getKey());

        if ($doctorProfile === null) {
            return PrescriptionResult::failed(
                'doctor_profile_not_found',
                'No doctor profile is linked to the authenticated user.'
            );
        }

        $items = $this->normalizedItems($data['items'] ?? null);

        if ($items === []) {
            return PrescriptionResult::failed(
                'no_items',
                'At least one valid prescription item is required.'
            );
        }

        $medicineIds = array_map(
            static fn (array $item): int => $item['medicine_id'],
            $items
        );

        if (count($medicineIds) !== count(array_unique($medicineIds))) {
            return PrescriptionResult::failed(
                'duplicate_medicine',
                'Each medicine may only be prescribed once per prescription.'
            );
        }

        $activeMedicineIds = $this->prescriptions->activeMedicineIds($medicineIds);

        if (count($activeMedicineIds) !== count($medicineIds)) {
            return PrescriptionResult::failed(
                'inactive_medicine',
                'Only active medicines can be prescribed.'
            );
        }

        $completedStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::COMPLETED_KEY
        );
        $pendingStatus = $this->prescriptionStatusResolver->resolvePending();
        $notes = $this->normalizedNotes($data['notes'] ?? null);

        $result = $this->prescriptions->transaction(function () use (
            $consultation,
            $doctor,
            $doctorProfile,
            $items,
            $completedStatus,
            $pendingStatus,
            $notes
        ): PrescriptionResult {
            $lockedConsultation = $this->prescriptions->lockConsultationForPrescription(
                (int) $consultation->getKey()
            );

            if ($lockedConsultation === null) {
                return PrescriptionResult::failed(
                    'consultation_not_found',
                    'The consultation no longer exists.'
                );
            }

            if ((int) $lockedConsultation->doctor_profile_id !== (int) $doctorProfile->getKey()) {
                return PrescriptionResult::failed(
                    'not_consultation_owner',
                    'The consultation does not belong to the authenticated doctor.'
                );
            }

            $visitStatusId = $lockedConsultation->patientVisit?->status_option_id;

            if ((int) $visitStatusId !== (int) $completedStatus->getKey()) {
                return PrescriptionResult::failed(
                    'consultation_not_completed',
                    'Prescriptions can only be created for completed consultations.'
                );
            }

            if ($this->prescriptions->findByConsultationId(
                (int) $lockedConsultation->getKey()
            ) !== null) {
                return PrescriptionResult::failed(
                    'prescription_already_exists',
                    'A prescription already exists for this consultation.'
                );
            }

            $prescription = $this->prescriptions->createWithItems([
                'prescription_code' => $this->generatePrescriptionCode(),
                'consultation_id' => $lockedConsultation->getKey(),
                'doctor_profile_id' => $doctorProfile->getKey(),
                'prescribed_at' => now(),
                'notes' => $notes,
                'status_option_id' => $pendingStatus->getKey(),
                'created_by' => $doctor->getKey(),
            ], $items);

            return PrescriptionResult::created($prescription);
        });

        if ($result->successful && $result->prescription !== null) {
            try {
                app(\App\Services\PharmacistNotifications::class)->prescriptionReady($result->prescription);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $result;
    }

    public function recordHandwritten(
        array $data,
        User $pharmacist,
    ): PrescriptionResult {
        if (! $pharmacist->hasRole('Pharmacist') || ! $pharmacist->can('prescriptions.create')) {
            return PrescriptionResult::failed(
                'unauthorized',
                'Only an authorized Pharmacist can record a handwritten prescription.'
            );
        }

        $items = $this->normalizedItems($data['items'] ?? null);

        if ($items === []) {
            return PrescriptionResult::failed(
                'no_items',
                'At least one valid medicine item is required.'
            );
        }

        $medicineIds = array_map(static fn (array $item): int => $item['medicine_id'], $items);

        if (count($medicineIds) !== count(array_unique($medicineIds))) {
            return PrescriptionResult::failed(
                'duplicate_medicine',
                'Each medicine may only be recorded once per prescription.'
            );
        }

        $activeMedicineIds = $this->prescriptions->activeMedicineIds($medicineIds);

        if (count($activeMedicineIds) !== count($medicineIds)) {
            return PrescriptionResult::failed(
                'inactive_medicine',
                'Only active medicines can be recorded.'
            );
        }

        $pendingStatus = $this->prescriptionStatusResolver->resolvePending();
        $notes = $this->normalizedNotes($data['notes'] ?? null);
        $prescribedAt = $data['prescribed_at'];

        return $this->prescriptions->transaction(function () use (
            $pharmacist,
            $items,
            $pendingStatus,
            $notes,
            $prescribedAt,
            $data,
        ): PrescriptionResult {
            $prescription = $this->prescriptions->createWithItems([
                'prescription_code' => $this->generatePrescriptionCode(),
                'consultation_id' => null,
                'patient_id' => $data['patient_id'],
                'doctor_profile_id' => $data['doctor_profile_id'],
                'prescribed_at' => $prescribedAt,
                'notes' => $notes,
                'status_option_id' => $pendingStatus->getKey(),
                'created_by' => $pharmacist->getKey(),
            ], $items);

            return PrescriptionResult::created($prescription);
        });
    }

    private function generatePrescriptionCode(): string
    {
        do {
            $code = self::PRESCRIPTION_CODE_PREFIX.Str::upper(Str::random(10));
        } while ($this->prescriptions->prescriptionCodeExists($code));

        return $code;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizedItems(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $normalized = [];
        $medicineIds = collect($items)->filter(fn ($item) => is_array($item))
            ->pluck('medicine_id')->filter(fn ($id) => is_numeric($id))->unique()->all();
        $medicines = Medicine::query()->whereIn('id', $medicineIds)->get()->keyBy('id');

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $medicineId = filter_var($item['medicine_id'] ?? null, FILTER_VALIDATE_INT);
            $dosage = trim((string) ($item['dosage'] ?? ''));
            $frequency = trim((string) ($item['frequency'] ?? ''));
            $quantity = $item['quantity'] ?? null;

            if (
                $medicineId === false
                || (int) $medicineId <= 0
                || $dosage === ''
                || $frequency === ''
                || ! is_numeric($quantity)
                || (float) $quantity <= 0
                || ! ($medicine = $medicines->get((int) $medicineId))
                || ! UnitQuantity::accepts($medicine, $quantity)
            ) {
                continue;
            }

            $duration = $item['duration_days'] ?? null;
            $instructions = trim((string) ($item['instructions'] ?? ''));

            $normalized[] = [
                'medicine_id' => (int) $medicineId,
                'dosage' => $dosage,
                'frequency' => $frequency,
                'duration_days' => $duration === null || $duration === ''
                    ? null
                    : (int) $duration,
                'quantity' => $quantity,
                'instructions' => $instructions === '' ? null : $instructions,
            ];
        }

        return $normalized;
    }

    private function normalizedNotes(mixed $notes): ?string
    {
        $notes = trim((string) ($notes ?? ''));

        return $notes === '' ? null : $notes;
    }
}
