<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\GuestAppointmentPendingBooking;

final class GuestStaffReviewResult
{
    private function __construct(
        public readonly bool $success,
        public readonly string $reasonCode,
        public readonly ?string $message = null,
        public readonly ?Appointment $appointment = null,
        public readonly ?GuestAppointmentPendingBooking $pending = null,
    ) {}

    public static function success(string $reasonCode, ?Appointment $appointment = null, ?GuestAppointmentPendingBooking $pending = null, ?string $message = null): self
    {
        return new self(true, $reasonCode, $message, $appointment, $pending);
    }

    public static function failure(string $reasonCode, ?string $message = null, ?GuestAppointmentPendingBooking $pending = null): self
    {
        return new self(false, $reasonCode, $message, null, $pending);
    }
}
