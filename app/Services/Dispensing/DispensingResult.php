<?php

namespace App\Services\Dispensing;

use App\Models\Dispensing;

final class DispensingResult
{
    private function __construct(
        public readonly bool $successful,
        public readonly ?Dispensing $dispensing,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {}

    public static function created(Dispensing $dispensing): self
    {
        return new self(true, $dispensing, null, null);
    }

    public static function failed(string $reasonCode, string $message): self
    {
        return new self(false, null, $reasonCode, $message);
    }
}
