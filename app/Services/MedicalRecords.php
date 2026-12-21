<?php

namespace App\Services;

use App\Contracts\PatientMedicalRecordInterface;
use App\Contracts\DoctorProfileInterface;
use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Models\Role;
use Illuminate\Support\Str;

class MedicalRecords extends Common
{
    public function __construct(
        private PatientMedicalRecordInterface $records,
        private DoctorProfileInterface $doctorProfiles,
    )
    {
        parent::__construct($records);
    }

    public function forPatient(Patient $patient): ?PatientMedicalRecord
    {
        return $this->records->forPatient($patient);
    }

    public function historyForPatient(Patient $patient, ?User $actor = null): Collection
    {
        $doctorProfileId = $actor && $this->isDoctor($actor)
            ? ($this->doctorProfiles->findByUserId((int) $actor->getKey())?->getKey() ?? -1)
            : null;

        return $this->records->historyForPatient($patient, $doctorProfileId);
    }

    public function completedHistoryForPatient(Patient $patient): Collection
    {
        return $this->records->completedHistoryForPatient($patient);
    }

    public function saveForPatient(Patient $patient, array $data, User $actor): PatientMedicalRecord
    {
        return $this->records->saveForPatient($patient, $data, (int) $actor->getKey());
    }

    public function paginatedPatients(array $filters, User $actor): LengthAwarePaginator
    {
        $activeRole = request()?->attributes?->get('activeRole');
        $roleName = $activeRole instanceof Role ? Str::lower((string) $activeRole->name) : null;

        if (in_array($roleName, ['hospital admin', 'super-admin'], true)
            || ($roleName === null && $actor->hasRole(['Hospital Admin', 'super-admin']))) {
            return $this->records->paginatedPatients($filters);
        }

        if ($roleName === 'doctor' || ($roleName === null && $actor->hasRole('Doctor'))) {
            $doctor = $this->doctorProfiles->findByUserId((int) $actor->getKey());

            return $this->records->paginatedPatients($filters, $doctor ? (int) $doctor->getKey() : -1);
        }

        return $this->records->paginatedPatients($filters, requireVisit: true);
    }

    private function isDoctor(User $actor): bool
    {
        $activeRole = request()?->attributes?->get('activeRole');
        $roleName = $activeRole instanceof Role ? Str::lower((string) $activeRole->name) : null;

        return $roleName === 'doctor' || ($roleName === null && $actor->hasRole('Doctor'));
    }
}
