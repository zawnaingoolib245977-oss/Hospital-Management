<?php

namespace App\Policies;

use App\Contracts\DoctorProfileInterface;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function __construct(
        private DoctorProfileInterface $doctorProfiles,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('appointments.view');
    }

    public function view(User $user, Appointment $appointment): bool
    {
        if (! $user->can('appointments.view')) {
            return false;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctor === null) {
            return true;
        }

        return (int) $appointment->doctor_profile_id === (int) $doctor->getKey();
    }

    public function create(User $user): bool
    {
        return $user->can('appointments.create');
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.update');
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.cancel');
    }

    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->can('visits.create');
    }
}
