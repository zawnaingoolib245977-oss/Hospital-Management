<?php

namespace App\Services\Prescription;

use App\Models\Prescription;

final class PrescriptionResult
{
    private function __construct(
        public readonly bool $successful,
        public readonly ?Prescription $prescription,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {}

    public static function created(Prescription $prescription): self
    {
        return new self(true, $prescription, null, null);
    }

    public static function failed(string $reasonCode, string $message): self
    {
        return new self(false, null, $reasonCode, $message);
    }
}
