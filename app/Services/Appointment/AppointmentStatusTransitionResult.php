<?php

namespace App\Services\Appointment;

use App\Models\Appointment;

final class AppointmentStatusTransitionResult
{
    private function __construct(
        public readonly bool $transitioned,
        public readonly ?Appointment $appointment,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {
    }

    public static function transitioned(Appointment $appointment): self
    {
        return new self(true, $appointment, null, null);
    }

    public static function failed(string $reasonCode, string $message): self
    {
        return new self(false, null, $reasonCode, $message);
    }
}
