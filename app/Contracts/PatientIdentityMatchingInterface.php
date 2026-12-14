<?php

namespace App\Contracts;

use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Collection;

interface PatientIdentityMatchingInterface extends BaseInterface
{
    public function lockPendingById(int $id): ?GuestAppointmentPendingBooking;

    /**
     * Returns patients whose normalised phone or email exactly matches the
     * supplied normalised value. Name is intentionally never used.
     *
     * @return Collection<int, Patient>
     */
    public function findCandidatePatients(?string $normalizedPhone, ?string $normalizedEmail): Collection;

    public function findPatientById(int $id): ?Patient;

    public function savePending(GuestAppointmentPendingBooking $pending): GuestAppointmentPendingBooking;

    public function transaction(callable $callback): mixed;
}
