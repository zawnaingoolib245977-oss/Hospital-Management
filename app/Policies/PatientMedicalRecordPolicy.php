<?php

namespace App\Policies;

use App\Contracts\DoctorProfileInterface;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

class PatientMedicalRecordPolicy
{
    public function __construct(private DoctorProfileInterface $doctorProfiles) {}

    public function viewAny(User $user): bool
    {
        if (! $user->can('medical-records.view')) {
            return false;
        }

        $activeRole = request()?->attributes?->get('activeRole');
        $roleName = $activeRole instanceof Role
            ? Str::lower((string) $activeRole->name)
            : null;

        if (in_array($roleName, ['hospital admin', 'super-admin'], true)
            || ($roleName === null && $user->hasRole(['Hospital Admin', 'super-admin']))) {
            return true;
        }

        if ($roleName === 'doctor') {
            return $user->hasRole('Doctor') && $this->doctorProfiles->findByUserId((int) $user->getKey()) !== null;
        }

        if ($roleName === 'nurse') {
            return $user->hasRole('Nurse');
        }

        return $roleName === null && $user->hasRole(['Doctor', 'Nurse']);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->allowsPatientAccess($user, $patient, 'medical-records.view');
    }

    public function create(User $user, Patient $patient): bool
    {
        return $this->allowsPatientAccess($user, $patient, 'medical-records.create');
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->allowsPatientAccess($user, $patient, 'medical-records.update');
    }

    private function allowsPatientAccess(User $user, Patient $patient, string $permission): bool
    {
        if (! $user->can($permission)) {
            return false;
        }

        $activeRole = request()?->attributes?->get('activeRole');
        $roleName = $activeRole instanceof Role
            ? Str::lower((string) $activeRole->name)
            : null;

        if (in_array($roleName, ['hospital admin', 'super-admin'], true)
            || ($roleName === null && $user->hasRole(['Hospital Admin', 'super-admin']))) {
            return true;
        }

        if ($roleName === 'doctor' || ($roleName === null && $user->hasRole('Doctor'))) {
            if (! $user->hasRole('Doctor')) {
                return false;
            }

            $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

            return $doctor !== null && PatientVisit::query()
                ->where('patient_id', $patient->getKey())
                ->where('doctor_profile_id', $doctor->getKey())
                ->exists();
        }

        if ($permission !== 'medical-records.view') {
            return false;
        }

        $isActiveNurse = $roleName === 'nurse'
            ? $user->hasRole('Nurse')
            : ($roleName === null && $user->hasRole('Nurse'));

        return $isActiveNurse && PatientVisit::query()
            ->where('patient_id', $patient->getKey())
            ->exists();
    }
}
