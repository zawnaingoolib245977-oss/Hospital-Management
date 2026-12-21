<?php

namespace App\Contracts;

use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PatientMedicalRecordInterface extends BaseInterface
{
    public function forPatient(Patient $patient): ?PatientMedicalRecord;

    public function saveForPatient(Patient $patient, array $data, int $userId): PatientMedicalRecord;

    public function historyForPatient(Patient $patient, ?int $doctorProfileId = null): Collection;

    public function completedHistoryForPatient(Patient $patient): Collection;

    public function paginatedPatients(
        array $filters = [],
        ?int $doctorProfileId = null,
        bool $requireVisit = false,
    ): LengthAwarePaginator;
}
