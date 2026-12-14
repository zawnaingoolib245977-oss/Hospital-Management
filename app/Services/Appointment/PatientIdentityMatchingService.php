<?php

namespace App\Services\Appointment;

use App\Contracts\PatientIdentityMatchingInterface;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Services\Common;
use App\Support\PatientContactNormalizer;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Guest patient identity matching.
 *
 * Matching is based only on exact, normalised phone/email values. Names are
 * never used as a match key. A match never links a patient: evaluation only
 * records match_status and a candidate list. matched_patient_id is written
 * exclusively by verifyIdentity(), after it has proved guest session/token
 * binding, OTP ownership and an explicit patient selection. Only match_status
 * "verified" may be treated as a confirmed patient link.
 */
class PatientIdentityMatchingService extends Common
{
    public function __construct(private PatientIdentityMatchingInterface $matching)
    {
        parent::__construct($matching);
    }

    /**
     * Evaluate and persist the current matching state for a pending booking.
     * This never sets matched_patient_id; candidates are returned to the caller.
     */
    public function evaluatePending(int $pendingId): PatientIdentityMatchResult
    {
        return $this->matching->transaction(function () use ($pendingId): PatientIdentityMatchResult {
            $pending = $this->matching->lockPendingById($pendingId);

            if ($pending === null) {
                return PatientIdentityMatchResult::failure(
                    'pending_not_found',
                    'The pending booking does not exist.',
                    GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                );
            }

            $currentStatus = $this->statusOf($pending);

            if (
                $currentStatus === GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED
                && $pending->matched_patient_id !== null
            ) {
                return PatientIdentityMatchResult::verified(
                    (int) $pending->matched_patient_id,
                    $pending,
                    'already_verified',
                );
            }

            [$normalizedPhone, $normalizedEmail] = $this->submittedContacts($pending);
            $classification = $this->classify($normalizedPhone, $normalizedEmail);
            $pending = $this->storeClassification($pending, $classification);

            return PatientIdentityMatchResult::evaluated(
                $classification['status'],
                $classification['candidate_ids'],
                pending: $pending,
            );
        });
    }

    /**
     * Accept an explicit identity verification for a pending booking.
     *
     * Requirements enforced before verification:
     * - public token and guest session binding;
     * - pending is active (not expired or consumed);
     * - OTP contact ownership was verified;
     * - exactly one unambiguous candidate exists;
     * - the caller explicitly selected that candidate.
     *
     * Ambiguous candidates and conflicting contacts are never auto-verified.
     */
    public function verifyIdentity(
        int $pendingId,
        string $publicToken,
        string $sessionBindingHash,
        ?int $selectedPatientId = null,
    ): PatientIdentityMatchResult {
        return $this->matching->transaction(function () use (
            $pendingId,
            $publicToken,
            $sessionBindingHash,
            $selectedPatientId
        ): PatientIdentityMatchResult {
            $pending = $this->matching->lockPendingById($pendingId);

            if ($pending === null) {
                return PatientIdentityMatchResult::failure(
                    'pending_not_found',
                    'The pending booking does not exist.',
                    GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                );
            }

            $currentStatus = $this->statusOf($pending);

            if (! $this->isBound($pending, $publicToken, $sessionBindingHash)) {
                return PatientIdentityMatchResult::failure(
                    'token_session_mismatch',
                    'The pending booking does not belong to this guest session.',
                    $currentStatus,
                    pending: $pending,
                );
            }

            if ($pending->expires_at === null || $pending->expires_at->isPast()) {
                return PatientIdentityMatchResult::failure(
                    'pending_expired',
                    'The pending booking has expired.',
                    $currentStatus,
                    pending: $pending,
                );
            }

            if ($pending->consumed_at !== null || $pending->appointment_id !== null) {
                return PatientIdentityMatchResult::failure(
                    'pending_consumed',
                    'The pending booking is no longer active.',
                    $currentStatus,
                    pending: $pending,
                );
            }

            if ($pending->otp_verified_at === null) {
                return PatientIdentityMatchResult::failure(
                    'otp_not_verified',
                    'The contact details have not been verified by OTP.',
                    $currentStatus,
                    pending: $pending,
                );
            }

            if (
                $currentStatus === GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED
                && $pending->matched_patient_id !== null
            ) {
                $verifiedPatientId = (int) $pending->matched_patient_id;

                if ($selectedPatientId !== null && $selectedPatientId !== $verifiedPatientId) {
                    return PatientIdentityMatchResult::failure(
                        'already_verified',
                        'The pending booking is already verified against another patient.',
                        GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                        [$verifiedPatientId],
                        pending: $pending,
                    );
                }

                return PatientIdentityMatchResult::verified(
                    $verifiedPatientId,
                    $pending,
                    'already_verified',
                );
            }

            [$normalizedPhone, $normalizedEmail] = $this->submittedContacts($pending);
            $classification = $this->classify($normalizedPhone, $normalizedEmail);
            $pending = $this->storeClassification($pending, $classification);

            $status = $classification['status'];
            $candidateIds = $classification['candidate_ids'];

            if ($status === GuestAppointmentPendingBooking::MATCH_STATUS_NONE) {
                return PatientIdentityMatchResult::failure(
                    'no_matching_patient',
                    'No existing patient matches the submitted contact details.',
                    GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                    pending: $pending,
                );
            }

            if (
                $status === GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS
                || $status === GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW
            ) {
                return PatientIdentityMatchResult::failure(
                    'manual_verification_required',
                    'The patient identity cannot be confirmed automatically and requires manual review.',
                    $status,
                    $candidateIds,
                    true,
                    $pending,
                );
            }

            $candidateId = $candidateIds[0] ?? null;

            if ($candidateId === null) {
                return PatientIdentityMatchResult::failure(
                    'no_matching_patient',
                    'No existing patient matches the submitted contact details.',
                    GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                    pending: $pending,
                );
            }

            if ($selectedPatientId === null) {
                return PatientIdentityMatchResult::failure(
                    'patient_confirmation_required',
                    'An explicit patient confirmation is required before linking.',
                    GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
                    $candidateIds,
                    pending: $pending,
                );
            }

            if ($selectedPatientId !== $candidateId) {
                return PatientIdentityMatchResult::failure(
                    'patient_not_candidate',
                    'The selected patient is not the matched candidate for this booking.',
                    GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
                    $candidateIds,
                    pending: $pending,
                );
            }

            $pending->forceFill([
                'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                'matched_patient_id' => $candidateId,
                'manual_verification_required' => false,
            ])->save();

            return PatientIdentityMatchResult::verified(
                $candidateId,
                $this->matching->savePending($pending),
            );
        });
    }

    /**
     * @return array{status: string, candidate_ids: array<int, int>}
     */
    private function classify(?string $normalizedPhone, ?string $normalizedEmail): array
    {
        $candidates = $this->matching->findCandidatePatients($normalizedPhone, $normalizedEmail);

        if ($candidates->isEmpty()) {
            return [
                'status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                'candidate_ids' => [],
            ];
        }

        $candidateIds = [];
        $phoneIds = [];
        $emailIds = [];
        $candidatesById = [];

        foreach ($candidates as $patient) {
            $patientId = (int) $patient->getKey();

            if ($patientId <= 0) {
                continue;
            }

            $candidateIds[$patientId] = $patientId;
            $candidatesById[$patientId] = $patient;

            if (
                $normalizedPhone !== null
                && PatientContactNormalizer::phone($patient->phone) === $normalizedPhone
            ) {
                $phoneIds[$patientId] = $patientId;
            }

            if (
                $normalizedEmail !== null
                && PatientContactNormalizer::email($patient->email) === $normalizedEmail
            ) {
                $emailIds[$patientId] = $patientId;
            }
        }

        $candidateIds = array_values($candidateIds);
        sort($candidateIds);

        if ($candidateIds === []) {
            return [
                'status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                'candidate_ids' => [],
            ];
        }

        if (count($candidateIds) > 1) {
            $crossChannelConflict = $normalizedPhone !== null
                && $normalizedEmail !== null
                && $phoneIds !== []
                && $emailIds !== []
                && array_intersect($phoneIds, $emailIds) === [];

            return [
                'status' => $crossChannelConflict
                    ? GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW
                    : GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS,
                'candidate_ids' => $candidateIds,
            ];
        }

        $status = GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED;

        if ($normalizedPhone !== null && $normalizedEmail !== null) {
            $candidateId = $candidateIds[0];
            $candidate = $candidatesById[$candidateId];
            $phoneMatched = isset($phoneIds[$candidateId]);
            $emailMatched = isset($emailIds[$candidateId]);

            if ($phoneMatched xor $emailMatched) {
                $otherContact = $phoneMatched ? $candidate->email : $candidate->phone;
                $otherNormalized = $phoneMatched
                    ? PatientContactNormalizer::email($otherContact)
                    : PatientContactNormalizer::phone($otherContact);
                $submittedOther = $phoneMatched ? $normalizedEmail : $normalizedPhone;

                if ($otherNormalized !== null && $otherNormalized !== $submittedOther) {
                    $status = GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW;
                }
            }
        }

        return [
            'status' => $status,
            'candidate_ids' => $candidateIds,
        ];
    }

    /**
     * @param  array{status: string, candidate_ids: array<int, int>}  $classification
     */
    private function storeClassification(
        GuestAppointmentPendingBooking $pending,
        array $classification
    ): GuestAppointmentPendingBooking {
        $status = $classification['status'];

        $pending->forceFill([
            'match_status' => $status,
            'manual_verification_required' => in_array($status, [
                GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS,
                GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            ], true),
            'matched_patient_id' => null,
        ])->save();

        return $this->matching->savePending($pending);
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function submittedContacts(GuestAppointmentPendingBooking $pending): array
    {
        return [
            $this->decryptNormalizedPhone($pending->submitted_phone_encrypted),
            $this->decryptNormalizedEmail($pending->submitted_email_encrypted),
        ];
    }

    private function decryptNormalizedPhone(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') {
            return null;
        }

        try {
            return PatientContactNormalizer::phone(Crypt::decryptString($encrypted));
        } catch (Throwable) {
            return null;
        }
    }

    private function decryptNormalizedEmail(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') {
            return null;
        }

        try {
            return PatientContactNormalizer::email(Crypt::decryptString($encrypted));
        } catch (Throwable) {
            return null;
        }
    }

    private function statusOf(GuestAppointmentPendingBooking $pending): string
    {
        $status = (string) $pending->match_status;

        return in_array($status, [
            GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
            GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS,
            GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
        ], true)
            ? $status
            : GuestAppointmentPendingBooking::MATCH_STATUS_NONE;
    }

    private function isBound(
        GuestAppointmentPendingBooking $pending,
        string $publicToken,
        string $sessionBindingHash
    ): bool {
        if ($publicToken === '' || $sessionBindingHash === '') {
            return false;
        }

        return hash_equals(
            (string) $pending->public_token_hash,
            hash('sha256', $publicToken)
        ) && hash_equals(
            (string) $pending->session_binding_hash,
            $sessionBindingHash
        );
    }

    public function linkedMatchedPatient(int $pendingId): ?Patient
    {
        $pending = $this->matching->lockPendingById($pendingId);

        if ($pending === null || $pending->match_status !== GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED) {
            return null;
        }

        [$normalizedPhone, $normalizedEmail] = $this->submittedContacts($pending);
        $classification = $this->classify($normalizedPhone, $normalizedEmail);

        if ($classification['status'] !== GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED
            || count($classification['candidate_ids']) !== 1
        ) {
            return null;
        }

        $patient = $this->matching->findPatientById((int) $classification['candidate_ids'][0]);

        return $patient !== null && $patient->user_id !== null ? $patient : null;
    }

    /**
     * Candidate patients found by exact normalized contact identity match.
     * This is for staff review selection only; it does not link a patient.
     *
     * @return \Illuminate\Support\Collection<int, Patient>
     */
    public function candidatePatientsForPending(GuestAppointmentPendingBooking $pending): \Illuminate\Support\Collection
    {
        [$normalizedPhone, $normalizedEmail] = $this->submittedContacts($pending);
        $classification = $this->classify($normalizedPhone, $normalizedEmail);
        $candidateIds = $classification['candidate_ids'];

        if ($candidateIds === []) {
            return collect();
        }

        $patients = Patient::query()
            ->select(['id', 'patient_code', 'full_name', 'phone', 'email'])
            ->whereIn('id', $candidateIds)
            ->orderBy('id')
            ->get();

        $order = array_flip($candidateIds);

        return $patients->sortBy(static fn (Patient $patient): int => $order[(int) $patient->getKey()] ?? PHP_INT_MAX)->values();
    }
}
