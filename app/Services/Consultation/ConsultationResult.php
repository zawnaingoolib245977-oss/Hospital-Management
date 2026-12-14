<?php

namespace App\Services\Consultation;

use App\Models\Consultation;
use App\Models\PatientVisit;

final class ConsultationResult
{
    private function __construct(
        public readonly bool $successful,
        public readonly ?Consultation $consultation,
        public readonly ?PatientVisit $visit,
        public readonly ?string $reasonCode,
        public readonly ?string $message,
    ) {}

    public static function started(Consultation $consultation, PatientVisit $visit): self
    {
        return new self(true, $consultation, $visit, null, null);
    }

    public static function completed(Consultation $consultation, PatientVisit $visit): self
    {
        return new self(true, $consultation, $visit, null, null);
    }

    public static function failed(string $reasonCode, string $message): self
    {
        return new self(false, null, null, $reasonCode, $message);
    }
}
