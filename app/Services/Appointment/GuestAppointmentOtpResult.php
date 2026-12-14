<?php

namespace App\Services\Appointment;

use App\Models\GuestAppointmentPendingBooking;

class GuestAppointmentOtpResult
{
    private function __construct(
        public readonly bool $success,
        public readonly string $reasonCode,
        public readonly ?string $message = null,
        public readonly ?GuestAppointmentPendingBooking $pending = null,
        public readonly ?string $publicToken = null,
    ) {
    }

    public static function success(string $reasonCode, ?GuestAppointmentPendingBooking $pending = null, ?string $publicToken = null, ?string $message = null): self
    {
        return new self(true, $reasonCode, $message, $pending, $publicToken);
    }

    public static function failure(string $reasonCode, ?string $message = null): self
    {
        return new self(false, $reasonCode, $message);
    }
}
