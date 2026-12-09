<?php

namespace App\Services\Appointment;

use App\Models\Appointment;

final class AppointmentCreationResult
{
    private function __construct(
        public readonly bool $created,
        public readonly ?Appointment $appointment,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {
    }

    public static function created(Appointment $appointment): self
    {
        return new self(true, $appointment, null, null);
    }

    public static function failed(string $reasonCode, string $message): self
    {
        return new self(false, null, $reasonCode, $message);
    }
}
