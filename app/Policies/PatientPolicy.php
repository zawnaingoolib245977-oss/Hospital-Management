<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use App\Contracts\DoctorProfileInterface;
use App\Models\PatientVisit;
use App\Models\Role;
use Illuminate\Support\Str;

class PatientPolicy
{
    public function __construct(private DoctorProfileInterface $doctorProfiles) {}

    public function viewAny(User $user): bool
    {
        return $user->can('patients.view');
    }

    public function view(User $user, Patient $patient): bool
    {
        if (! $user->can('patients.view')) {
            return false;
        }

        $activeRole = request()?->attributes?->get('activeRole');
        $roleName = $activeRole instanceof Role ? Str::lower((string) $activeRole->name) : null;
        if ($roleName === 'doctor' || ($roleName === null && $user->hasRole('Doctor'))) {
            $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());
            return $doctor !== null && (
                $patient->appointments()->where('doctor_profile_id', $doctor->getKey())->exists()
                || PatientVisit::query()->where('patient_id', $patient->getKey())->where('doctor_profile_id', $doctor->getKey())->exists()
                || PatientVisit::query()->where('patient_id', $patient->getKey())->whereHas('consultation', fn ($consultations) => $consultations->where('doctor_profile_id', $doctor->getKey()))->exists()
            );
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('patients.create');
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->can('patients.update');
    }

    public function delete(User $user, Patient $patient): bool
    {
        return false;
    }
}
