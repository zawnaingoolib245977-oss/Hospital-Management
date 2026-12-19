<?php

namespace App\Services\Appointment;

use App\Contracts\PatientIdentityMatchingInterface;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Services\Common;
use App\Support\PatientContactNormalizer;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/** Matches a guest request only after the submitted email has been OTP verified. */
class PatientIdentityMatchingService extends Common
{
    public function __construct(private PatientIdentityMatchingInterface $matching)
    {
        parent::__construct($matching);
    }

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

            $status = $this->statusOf($pending);

            if ($pending->otp_verified_at === null) {
                return PatientIdentityMatchResult::failure(
                    'otp_not_verified',
                    'Verify the email address before continuing.',
                    $status,
                    pending: $pending,
                );
            }

            if ($pending->expires_at === null || $pending->expires_at->isPast()) {
                return PatientIdentityMatchResult::failure('pending_expired', 'The pending booking has expired.', $status, pending: $pending);
            }

            if ($pending->consumed_at !== null || $pending->appointment_id !== null
                || $pending->review_status !== GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING
            ) {
                return PatientIdentityMatchResult::failure('pending_unavailable', 'The pending booking is no longer available.', $status, pending: $pending);
            }

            $email = $this->decryptEmail($pending->submitted_email_encrypted);
            $normalizedEmail = PatientContactNormalizer::email($email);
            $emailHmac = (string) $pending->normalized_email_hmac;

            if ($normalizedEmail === null || $emailHmac === '') {
                return $this->storeManualReview($pending, []);
            }

            // This keyed row serializes separate verified bookings for the same
            // email, including the no-existing-patient case.
            $this->matching->lockEmailMatchKey($emailHmac);

            // Repeated completion must reuse the Patient created for this request.
            if ($pending->created_patient_id !== null) {
                return PatientIdentityMatchResult::evaluated(
                    GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                    [],
                    $pending,
                );
            }

            $candidates = $this->matching->findCandidatePatientsByEmail($normalizedEmail);
            $candidateIds = $candidates->modelKeys();

            if ($candidates->isEmpty()) {
                $demographics = $pending->submittedDemographics();

                // Older pending requests have no submitted demographics. Keep
                // them for staff review rather than creating an incomplete Patient.
                if (! isset($demographics['date_of_birth'], $demographics['gender_option_id'])) {
                    return $this->storeManualReview($pending, []);
                }

                if (
                    $pending->matched_patient_id !== null
                    && $pending->match_status === GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED
                ) {
                    return $this->storeManualReview($pending, [(int) $pending->matched_patient_id]);
                }

                $patient = $this->matching->createGuestPatient([
                    'full_name' => $pending->submitted_full_name,
                    'date_of_birth' => $demographics['date_of_birth'],
                    'gender_option_id' => $demographics['gender_option_id'],
                    'phone' => $this->decryptContact($pending->submitted_phone_encrypted),
                    'email' => $email,
                ]);

                $pending->forceFill([
                    'created_patient_id' => $patient->getKey(),
                    'matched_patient_id' => null,
                    'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                    'manual_verification_required' => false,
                ]);
                $pending = $this->matching->savePending($pending);

                return PatientIdentityMatchResult::evaluated(
                    GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                    [],
                    $pending,
                );
            }

            $conflictingEmail = $candidates->contains(function (Patient $patient): bool {
                $patientEmail = PatientContactNormalizer::email($patient->email);
                $userEmail = PatientContactNormalizer::email($patient->user?->email);

                return $patientEmail !== null && $userEmail !== null && $patientEmail !== $userEmail;
            });

            if ($candidates->count() !== 1 || $conflictingEmail) {
                return $this->storeManualReview($pending, array_map('intval', $candidateIds));
            }

            /** @var Patient $patient */
            $patient = $candidates->first();
            $patientEmail = PatientContactNormalizer::email($patient->email);
            $userEmail = PatientContactNormalizer::email($patient->user?->email);

            if ($patientEmail !== $normalizedEmail && $userEmail !== $normalizedEmail) {
                return $this->storeManualReview($pending, [(int) $patient->getKey()]);
            }

            $pending->forceFill([
                'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                'matched_patient_id' => $patient->getKey(),
                'created_patient_id' => null,
                'manual_verification_required' => false,
            ]);
            $pending = $this->matching->savePending($pending);

            return PatientIdentityMatchResult::verified((int) $patient->getKey(), $pending);
        });
    }

    /** @return \Illuminate\Support\Collection<int, Patient> */
    public function candidatePatientsForPending(GuestAppointmentPendingBooking $pending): \Illuminate\Support\Collection
    {
        $email = PatientContactNormalizer::email($this->decryptEmail($pending->submitted_email_encrypted));

        if ($email === null) {
            return collect();
        }

        return $this->matching->findCandidatePatientsByEmail($email)->values();
    }

    /** @param array<int, int> $candidateIds */
    private function storeManualReview(GuestAppointmentPendingBooking $pending, array $candidateIds): PatientIdentityMatchResult
    {
        $pending->forceFill([
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            'matched_patient_id' => null,
            'created_patient_id' => null,
            'manual_verification_required' => true,
        ]);
        $pending = $this->matching->savePending($pending);

        return PatientIdentityMatchResult::evaluated(
            GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            $candidateIds,
            $pending,
        );
    }

    private function decryptEmail(?string $encrypted): ?string
    {
        return $this->decryptContact($encrypted);
    }

    private function decryptContact(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    private function statusOf(GuestAppointmentPendingBooking $pending): string
    {
        return in_array((string) $pending->match_status, [
            GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
            GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS,
            GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
        ], true) ? (string) $pending->match_status : GuestAppointmentPendingBooking::MATCH_STATUS_NONE;
    }
}
