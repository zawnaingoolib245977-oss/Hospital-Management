<?php

namespace App\Policies;

use App\Contracts\DoctorProfileInterface;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

class PatientVisitPolicy
{
    public function __construct(
        private DoctorProfileInterface $doctorProfiles,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, PatientVisit $patientVisit): bool
    {
        if (! $user->can('visits.view')) {
            return false;
        }

        $activeRole = request()?->attributes?->get('activeRole');

        if ($activeRole instanceof Role) {
            $activeRoleName = Str::lower((string) $activeRole->name);

            if ($activeRoleName === 'doctor') {
                return $this->ownsVisit($user, $patientVisit);
            }

            if ($activeRoleName === 'receptionist') {
                return true;
            }

            if ($activeRoleName === 'nurse') {
                return $user->hasRole('Nurse');
            }
        }

        if ($user->hasRole('Receptionist') && ! $user->hasRole('Doctor')) {
            return true;
        }

        if ($user->hasRole('Doctor')) {
            return $this->ownsVisit($user, $patientVisit);
        }

        if (! $user->hasRole(['Receptionist', 'Hospital Admin', 'super-admin'])) {
            $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

            if ($doctor !== null) {
                return (int) $patientVisit->doctor_profile_id === (int) $doctor->getKey();
            }
        }

        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PatientVisit $patientVisit): bool
    {
        return false;
    }

    public function delete(User $user, PatientVisit $patientVisit): bool
    {
        return false;
    }

    public function viewVitals(User $user, PatientVisit $patientVisit): bool
    {
        if (! $user->can('consultations.vitals.view')) {
            return false;
        }

        $role = $this->activeClinicalRole($user);

        if ($role === 'nurse') {
            return true;
        }

        if ($role !== 'doctor') {
            return false;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        return $doctor !== null && (int) $patientVisit->doctor_profile_id === (int) $doctor->getKey();
    }

    public function updateVitals(User $user, PatientVisit $patientVisit): bool
    {
        if (! $this->viewVitals($user, $patientVisit) || $patientVisit->statusOption?->key === 'completed') {
            return false;
        }

        $role = $this->activeClinicalRole($user);
        $hasConsultation = $patientVisit->relationLoaded('consultation')
            ? $patientVisit->consultation !== null
            : $patientVisit->consultation()->exists();

        if ($role === 'nurse') {
            return $hasConsultation
                ? $user->can('consultations.vitals.update')
                : $user->can('consultations.vitals.create');
        }

        if ($role === 'doctor') {
            return $hasConsultation
                ? $user->can('consultations.vitals.update')
                : $user->can('consultations.vitals.create');
        }

        return false;
    }

    private function activeClinicalRole(User $user): ?string
    {
        $activeRole = request()?->attributes?->get('activeRole');
        $roleName = $activeRole instanceof Role
            ? Str::lower((string) $activeRole->name)
            : null;

        if ($roleName === 'nurse') {
            return $user->hasRole('Nurse') ? 'nurse' : null;
        }

        if ($roleName === 'doctor') {
            return $user->hasRole('Doctor') ? 'doctor' : null;
        }

        if ($roleName === null) {
            return $user->hasRole('Nurse') ? 'nurse' : ($user->hasRole('Doctor') ? 'doctor' : null);
        }

        return null;
    }

    private function ownsVisit(User $user, PatientVisit $patientVisit): bool
    {
        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return false;
        }

        return (int) $patientVisit->doctor_profile_id === (int) $doctor->getKey();
    }
}
