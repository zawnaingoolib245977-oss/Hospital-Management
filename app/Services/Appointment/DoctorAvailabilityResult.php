<?php

namespace App\Services\Appointment;

final class DoctorAvailabilityResult
{
    private function __construct(
        public readonly bool $available,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {
    }

    public static function available(): self
    {
        return new self(true, null, null);
    }

    public static function unavailable(string $reasonCode, string $message): self
    {
        return new self(false, $reasonCode, $message);
    }
}
