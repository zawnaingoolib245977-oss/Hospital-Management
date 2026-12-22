<?php

namespace App\Contracts;

use App\Models\Dispensing;
use App\Models\MedicineBatch;
use App\Models\Prescription;
use Illuminate\Support\Collection;

interface DispensingInterface extends BaseInterface
{
    public function transaction(callable $callback): mixed;

    public function findDetails(int $dispensingId): ?Dispensing;

    public function findByPrescriptionId(int $prescriptionId): ?Dispensing;

    public function dispensingCodeExists(string $dispensingCode): bool;

    public function lockPrescriptionForDispensing(int $prescriptionId): ?Prescription;

    public function hasPaidInvoiceForVisit(int $visitId, int $patientId): bool;

    public function lockPaidInvoiceForVisit(int $visitId, int $patientId): bool;

    /**
     * @return Collection<int, MedicineBatch>
     */
    public function availableBatchesForMedicine(int $medicineId): Collection;

    /**
     * @param  array<int, int|string>  $batchIds
     * @return Collection<int, MedicineBatch>
     */
    public function lockBatches(array $batchIds): Collection;

    public function decrementBatchStock(MedicineBatch $batch, float $quantity): MedicineBatch;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createWithItems(array $attributes, array $items): Dispensing;

    public function updatePrescriptionStatus(Prescription $prescription, int $statusOptionId): Prescription;
}
