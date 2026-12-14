<?php

namespace App\Contracts;

use App\Models\Consultation;
use App\Models\Prescription;

interface PrescriptionInterface extends BaseInterface
{
    public function transaction(callable $callback): mixed;

    public function lockConsultationForPrescription(int $consultationId): ?Consultation;

    public function findByConsultationId(int $consultationId): ?Prescription;

    public function findDetails(int $prescriptionId): ?Prescription;

    public function paginatedPrescriptions(array $filters = [], ?int $doctorProfileId = null): mixed;

    public function prescriptionCodeExists(string $prescriptionCode): bool;

    /**
     * @param  array<int, int|string>  $medicineIds
     * @return array<int, int>
     */
    public function activeMedicineIds(array $medicineIds): array;

    public function createWithItems(array $attributes, array $items): Prescription;
}
