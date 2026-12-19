<?php

namespace App\Policies;

use App\Contracts\DoctorProfileInterface;
use App\Models\Consultation;
use App\Models\Prescription;
use App\Models\User;
use App\Services\VisitStatusResolver;

class PrescriptionPolicy
{
    public function __construct(
        private DoctorProfileInterface $doctorProfiles,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('prescriptions.view');
    }

    public function recordHandwritten(User $user): bool
    {
        return $user->hasRole('Pharmacist')
            && $user->can('prescriptions.create');
    }

    public function view(User $user, Prescription $prescription): bool
    {
        if (! $user->can('prescriptions.view')) {
            return false;
        }

        if ($user->hasRole(['Hospital Admin', 'super-admin'])) {
            return true;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        // Pharmacists and other clinical viewers have no doctor profile and
        // may review prescriptions.
        if ($doctor === null) {
            return true;
        }

        return (int) $prescription->doctor_profile_id === (int) $doctor->getKey();
    }

    public function create(User $user, Consultation $consultation): bool
    {
        if ($user->hasRole(['Hospital Admin', 'super-admin'])) {
            return false;
        }

        if (! $user->can('prescriptions.create')) {
            return false;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return false;
        }

        if ((int) $consultation->doctor_profile_id !== (int) $doctor->getKey()) {
            return false;
        }

        $visitStatus = $consultation->patientVisit?->statusOption?->key;

        if ($visitStatus !== VisitStatusResolver::COMPLETED_KEY) {
            return false;
        }

        return true;
    }
}
