<?php

namespace App\Services\Appointment;

use App\Models\Appointment;

final class GuestBookingResult
{
    public const INVITATION_CONSUME = 'consume';
    public const INVITATION_RETRY = 'retry';
    public const INVITATION_CACHE_ERROR = 'cache_error';

    private function __construct(
        public readonly bool $success,
        public readonly string $reasonCode,
        public readonly ?string $message,
        public readonly ?Appointment $appointment = null,
        public readonly ?string $matchStatus = null,
        public readonly ?int $pendingId = null,
        public readonly ?string $publicToken = null,
        public readonly ?int $matchedPatientId = null,
        public readonly ?string $invitationOutcome = null,
    ) {}

    public static function success(string $reasonCode, ?Appointment $appointment = null, ?string $matchStatus = null, ?string $message = null, ?int $pendingId = null, ?string $publicToken = null, ?int $matchedPatientId = null, ?string $invitationOutcome = null): self
    {
        return new self(true, $reasonCode, $message, $appointment, $matchStatus, $pendingId, $publicToken, $matchedPatientId, $invitationOutcome);
    }

    public static function actionRequired(string $reasonCode, string $matchStatus, ?string $message = null): self
    {
        return new self(false, $reasonCode, $message, null, $matchStatus);
    }

    public static function failure(string $reasonCode, ?string $message = null, ?string $matchStatus = null, ?string $invitationOutcome = null): self
    {
        return new self(false, $reasonCode, $message, null, $matchStatus, null, null, null, $invitationOutcome);
    }
}
