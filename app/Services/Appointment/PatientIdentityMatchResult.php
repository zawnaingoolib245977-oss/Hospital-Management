<?php

namespace App\Services\Appointment;

use App\Models\GuestAppointmentPendingBooking;

final class PatientIdentityMatchResult
{
    /**
     * @param  array<int, int>  $candidatePatientIds
     */
    private function __construct(
        public readonly bool $success,
        public readonly string $reasonCode,
        public readonly ?string $message,
        public readonly string $status,
        public readonly ?int $matchedPatientId,
        public readonly bool $manualVerificationRequired,
        public readonly array $candidatePatientIds,
        public readonly ?GuestAppointmentPendingBooking $pending = null,
    ) {}

    /**
     * @param  array<int, int>  $candidatePatientIds
     */
    public static function evaluated(
        string $status,
        array $candidatePatientIds = [],
        ?GuestAppointmentPendingBooking $pending = null,
    ): self {
        $manual = in_array($status, [
            GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS,
            GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
        ], true);

        return new self(
            true,
            $status,
            self::messageFor($status),
            $status,
            null,
            $manual,
            $candidatePatientIds,
            $pending,
        );
    }

    public static function verified(
        int $patientId,
        ?GuestAppointmentPendingBooking $pending = null,
        string $reasonCode = 'identity_verified',
    ): self {
        return new self(
            true,
            $reasonCode,
            'The guest identity was verified against an existing patient.',
            GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
            $patientId,
            false,
            [$patientId],
            $pending,
        );
    }

    /**
     * @param  array<int, int>  $candidatePatientIds
     */
    public static function failure(
        string $reasonCode,
        string $message,
        string $status,
        array $candidatePatientIds = [],
        bool $manualVerificationRequired = false,
        ?GuestAppointmentPendingBooking $pending = null,
    ): self {
        return new self(
            false,
            $reasonCode,
            $message,
            $status,
            null,
            $manualVerificationRequired,
            $candidatePatientIds,
            $pending,
        );
    }

    private static function messageFor(string $status): string
    {
        return match ($status) {
            GuestAppointmentPendingBooking::MATCH_STATUS_NONE => 'No existing patient matched the submitted contacts.',
            GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED => 'Exactly one candidate patient matched the submitted contacts.',
            GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS => 'Multiple candidate patients matched the submitted contacts.',
            GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW => 'The submitted contacts conflict and require manual review.',
            GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED => 'The guest identity is verified.',
            default => 'The patient identity match was evaluated.',
        };
    }
}
