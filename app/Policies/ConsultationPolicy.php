<?php

namespace App\Policies;

use App\Contracts\DoctorProfileInterface;
use App\Models\Consultation;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;

class ConsultationPolicy
{
    public function __construct(
        private DoctorProfileInterface $doctorProfiles,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('consultations.view');
    }

    public function view(User $user, Consultation $consultation): bool
    {
        if (! $user->can('consultations.view')) {
            return false;
        }

        if ($user->hasRole(['Hospital Admin', 'super-admin'])) {
            return true;
        }

        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower((string) ($activeRole instanceof Role ? $activeRole->name : current_role()));
        $isDoctor = str_contains($roleName, 'doctor');

        if (! $isDoctor) {
            return true;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return false;
        }

        return (int) $consultation->doctor_profile_id === (int) $doctor->getKey();
    }

    public function start(User $user, PatientVisit $visit): bool
    {
        if ($user->hasRole(['Hospital Admin', 'super-admin'])) {
            return false;
        }

        if (! $user->can('consultations.create')) {
            return false;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return false;
        }

        return (int) $visit->doctor_profile_id === (int) $doctor->getKey();
    }

    public function complete(User $user, Consultation $consultation): bool
    {
        if ($user->hasRole(['Hospital Admin', 'super-admin'])) {
            return false;
        }

        if (! $user->can('consultations.update')) {
            return false;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return false;
        }

        return (int) $consultation->doctor_profile_id === (int) $doctor->getKey();
    }
}
