<?php

namespace App\Services\Appointment;

use App\Models\Patient;

final class PatientAccountResolution
{
    public const RESOLVED = 'resolved';

    public const INACTIVE_ACCOUNT = 'inactive_account';

    public const MISSING_PATIENT_ROLE = 'missing_patient_role';

    public const NO_LINKED_PATIENT = 'no_linked_patient';

    public const MULTIPLE_LINKED_PATIENTS = 'multiple_linked_patients';

    private function __construct(
        public readonly bool $resolved,
        public readonly string $reasonCode,
        public readonly string $message,
        public readonly ?Patient $patient = null,
    ) {}

    public static function resolved(Patient $patient): self
    {
        return new self(
            true,
            self::RESOLVED,
            'The patient account was resolved.',
            $patient,
        );
    }

    public static function blocked(string $reasonCode, string $message): self
    {
        return new self(false, $reasonCode, $message);
    }
}
