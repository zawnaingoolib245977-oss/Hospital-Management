<?php

namespace App\Contracts;

use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Collection;

interface PatientIdentityMatchingInterface extends BaseInterface
{
    public function lockPendingById(int $id): ?GuestAppointmentPendingBooking;

    /** @return Collection<int, Patient> */
    public function findCandidatePatientsByEmail(string $normalizedEmail): Collection;

    public function lockEmailMatchKey(string $emailHmac): void;

    public function findPatientById(int $id): ?Patient;

    public function createGuestPatient(array $attributes): Patient;

    public function savePending(GuestAppointmentPendingBooking $pending): GuestAppointmentPendingBooking;

    public function transaction(callable $callback): mixed;
}
