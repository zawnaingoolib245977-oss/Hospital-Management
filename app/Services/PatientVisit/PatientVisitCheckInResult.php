<?php

namespace App\Services\PatientVisit;

use App\Models\PatientVisit;

final class PatientVisitCheckInResult
{
    private function __construct(
        public readonly bool $checkedIn,
        public readonly ?PatientVisit $visit,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {}

    public static function checkedIn(PatientVisit $visit): self
    {
        return new self(true, $visit, null, null);
    }

    public static function failed(string $reasonCode, string $message): self
    {
        return new self(false, null, $reasonCode, $message);
    }
}
