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

    private function ownsVisit(User $user, PatientVisit $patientVisit): bool
    {
        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return false;
        }

        return (int) $patientVisit->doctor_profile_id === (int) $doctor->getKey();
    }
}
