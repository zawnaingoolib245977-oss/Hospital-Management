<?php

namespace App\Repositories;

use App\Contracts\DispensingInterface;
use App\Models\Dispensing;
use App\Models\Invoice;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DispensingRepository extends BaseRepository implements DispensingInterface
{
    private const DETAIL_RELATIONS = [
        'prescription.patient',
        'prescription.consultation.patientVisit.patient',
        'prescription.consultation.patientVisit.statusOption',
        'prescription.doctorProfile.staff.user',
        'prescription.doctorProfile.staff.department',
        'prescription.statusOption',
        'prescription.items.medicine',
        'statusOption',
        'dispenser',
        'items.prescriptionItem.medicine',
        'items.medicine',
        'items.medicineBatch',
    ];

    public function __construct()
    {
        parent::__construct('Dispensing');
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function findDetails(int $dispensingId): ?Dispensing
    {
        return Dispensing::query()
            ->with(self::DETAIL_RELATIONS)
            ->find($dispensingId);
    }

    public function findByPrescriptionId(int $prescriptionId): ?Dispensing
    {
        return Dispensing::query()
            ->where('prescription_id', $prescriptionId)
            ->first();
    }

    public function dispensingCodeExists(string $dispensingCode): bool
    {
        return Dispensing::query()
            ->where('dispensing_code', $dispensingCode)
            ->exists();
    }

    public function lockPrescriptionForDispensing(int $prescriptionId): ?Prescription
    {
        return Prescription::query()
            ->with(['items.medicine', 'statusOption', 'consultation.patientVisit'])
            ->whereKey($prescriptionId)
            ->lockForUpdate()
            ->first();
    }

    public function hasPaidInvoiceForVisit(int $visitId, int $patientId): bool
    {
        return $this->paidInvoiceQuery($visitId, $patientId)->exists();
    }

    public function lockPaidInvoiceForVisit(int $visitId, int $patientId): bool
    {
        return $this->paidInvoiceQuery($visitId, $patientId)
            ->lockForUpdate()
            ->first() !== null;
    }

    private function paidInvoiceQuery(int $visitId, int $patientId)
    {
        return Invoice::query()
            ->where('patient_visit_id', $visitId)
            ->where('patient_id', $patientId)
            ->whereColumn('paid_amount', 'total_amount')
            ->where('due_amount', 0)
            ->whereHas('statusOption', fn ($status) => $status
                ->where('key', 'paid')
                ->whereHas('category', fn ($category) => $category->where('key', 'invoice-status')))
            ->whereHas('payments', fn ($payments) => $payments
                ->whereColumn('payments.successful_invoice_id', 'payments.invoice_id')
                ->whereHas('statusOption', fn ($status) => $status
                    ->where('key', 'paid')
                    ->whereHas('category', fn ($category) => $category->where('key', 'payment-status')))
                ->whereHas('paymentMethodOption', fn ($method) => $method
                    ->whereIn('key', ['cash', 'kpay'])
                    ->whereHas('category', fn ($category) => $category->where('key', 'payment-method'))));
    }

    public function availableBatchesForMedicine(int $medicineId): Collection
    {
        return MedicineBatch::query()
            ->where('medicine_id', $medicineId)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->where('quantity_remaining', '>', 0)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();
    }

    public function lockBatches(array $batchIds): Collection
    {
        $batchIds = array_values(array_unique(array_map('intval', $batchIds)));

        if ($batchIds === []) {
            return new Collection();
        }

        return MedicineBatch::query()
            ->whereIn('id', $batchIds)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function decrementBatchStock(MedicineBatch $batch, float $quantity): MedicineBatch
    {
        $batch->decrement('quantity_remaining', $quantity);

        return $batch->refresh();
    }

    public function createWithItems(array $attributes, array $items): Dispensing
    {
        return $this->transaction(function () use ($attributes, $items): Dispensing {
            $dispensing = Dispensing::query()->create($attributes);
            $dispensing->items()->createMany($items);

            return $dispensing->refresh()->load([
                'prescription',
                'statusOption',
                'dispenser',
                'items.prescriptionItem.medicine',
                'items.medicine',
                'items.medicineBatch',
            ]);
        });
    }

    public function updatePrescriptionStatus(Prescription $prescription, int $statusOptionId): Prescription
    {
        $prescription->update([
            'status_option_id' => $statusOptionId,
        ]);

        return $prescription->refresh()->load('statusOption');
    }
}
