<?php

namespace App\Policies;

use App\Contracts\DoctorProfileInterface;
use App\Models\Appointment;
use App\Models\Role;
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

        return $this->isAssignedDoctor($user, $appointment);
    }

    public function create(User $user): bool
    {
        return $user->can('appointments.create');
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.update')
            && $this->isAssignedDoctor($user, $appointment);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.cancel')
            && $this->isAssignedDoctor($user, $appointment);
    }

    public function checkIn(User $user, Appointment $appointment): bool
    {
        return $user->can('visits.create')
            && $this->isAssignedDoctor($user, $appointment);
    }

    private function isAssignedDoctor(User $user, Appointment $appointment): bool
    {
        $activeRole = request()->attributes->get('activeRole');
        $roleName = strtolower((string) ($activeRole instanceof Role ? $activeRole->name : current_role()));

        if (! str_contains($roleName, 'doctor')) {
            return true;
        }

        $doctor = $this->doctorProfiles->findByUserId((int) $user->getKey());

        return $doctor !== null
            && (int) $appointment->doctor_profile_id === (int) $doctor->getKey();
    }
}
