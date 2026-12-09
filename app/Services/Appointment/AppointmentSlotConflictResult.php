<?php

namespace App\Services\Appointment;

final class AppointmentSlotConflictResult
{
    private function __construct(
        public readonly bool $hasConflict,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {
    }

    public static function clear(): self
    {
        return new self(false, null, null);
    }

    public static function conflict(string $reasonCode, string $message): self
    {
        return new self(true, $reasonCode, $message);
    }
}
