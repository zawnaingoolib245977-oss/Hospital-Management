<?php

namespace App\Services\Appointment;

use App\Contracts\GuestAppointmentInterface;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\User;
use App\Support\PatientContactNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class GuestStaffReviewService
{
    public function __construct(
        private GuestAppointmentInterface $guestAppointments,
        private AppointmentAvailabilityService $availability,
        private AppointmentService $appointmentService,
        private PatientIdentityMatchingService $identityMatching,
    ) {}

    public function queue(array $filters = []): mixed
    {
        return $this->guestAppointments->paginatedPendingRequests($filters);
    }

    public function detail(int $pendingId): ?array
    {
        $pending = $this->guestAppointments->findPendingById($pendingId);

        if ($pending === null) {
            return null;
        }

        $pending->load(['doctorProfile.staff.department', 'matchedPatient', 'createdPatient']);

        $submittedPhone = $this->decryptContact($pending->submitted_phone_encrypted);
        $submittedEmail = $this->decryptContact($pending->submitted_email_encrypted);

        return [
            'pending' => $pending,
            'submitted_phone' => $submittedPhone,
            'submitted_email' => $submittedEmail,
            'identity_candidates' => $this->identityCandidates($pending, $submittedPhone, $submittedEmail),
        ];
    }

    public function confirm(int $pendingId, array $data, User $reviewer): GuestStaffReviewResult
    {
        try {
            return $this->guestAppointments->transaction(function () use ($pendingId, $data, $reviewer): GuestStaffReviewResult {
                $pending = $this->guestAppointments->lockPendingById($pendingId);

                if ($pending === null) {
                    return GuestStaffReviewResult::failure('pending_not_found', 'The guest request does not exist.');
                }

                if ($pending->otp_verified_at === null) {
                    return GuestStaffReviewResult::failure('otp_not_verified', 'The guest request is not OTP verified.', $pending);
                }

                if ($pending->review_status !== GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING) {
                    return GuestStaffReviewResult::failure('pending_already_reviewed', 'This guest request has already been reviewed.', $pending);
                }

                if ($pending->review_expires_at === null || $pending->review_expires_at->isPast()) {
                    return GuestStaffReviewResult::failure('review_expired', 'The staff review window for this guest request has expired.', $pending);
                }

                if ($pending->consumed_at !== null || $pending->appointment_id !== null) {
                    return GuestStaffReviewResult::failure('pending_already_confirmed', 'This guest request has already been confirmed.', $pending);
                }

                if ($pending->match_status === GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW) {
                    return GuestStaffReviewResult::failure('manual_review_required', 'Identity status manual_review cannot be confirmed.', $pending);
                }

                $doctor = $this->guestAppointments->findDoctor((int) $pending->doctor_profile_id);

                if ($doctor === null) {
                    return GuestStaffReviewResult::failure('doctor_missing', 'The selected doctor no longer exists.', $pending);
                }

                $patient = null;

                if (($data['patient_mode'] ?? 'existing') === 'existing') {
                    $patient = $this->guestAppointments->lockPatientById((int) $data['patient_id']);

                    if ($patient === null) {
                        return GuestStaffReviewResult::failure('patient_missing', 'The selected patient no longer exists.', $pending);
                    }

                    $candidateIds = $this->identityCandidates($pending)->pluck('id')->map(static fn ($id): int => (int) $id)->all();

                    // Legacy fallback: matched/verified record may already reference a
                    // specific patient when contact evidence cannot be recomputed.
                    if (
                        $candidateIds === []
                        && $pending->matched_patient_id !== null
                        && in_array((string) $pending->match_status, [
                            GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
                            GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                        ], true)
                    ) {
                        $candidateIds = [(int) $pending->matched_patient_id];
                    }

                    // Server-side identity validation fallback: allow only when the
                    // selected patient exactly matches submitted contact identity.
                    if ($candidateIds === []) {
                        $submittedPhone = PatientContactNormalizer::phone($this->decryptContact($pending->submitted_phone_encrypted));
                        $submittedEmail = PatientContactNormalizer::email($this->decryptContact($pending->submitted_email_encrypted));
                        $patientPhone = PatientContactNormalizer::phone($patient->phone);
                        $patientEmail = PatientContactNormalizer::email($patient->email);

                        $phoneMatches = $submittedPhone !== null && $patientPhone !== null && hash_equals($submittedPhone, $patientPhone);
                        $emailMatches = $submittedEmail !== null && $patientEmail !== null && hash_equals($submittedEmail, $patientEmail);

                        if ($phoneMatches || $emailMatches) {
                            $candidateIds = [(int) $patient->getKey()];
                        }
                    }

                    if ($candidateIds === [] || ! in_array((int) $patient->getKey(), $candidateIds, true)) {
                        return GuestStaffReviewResult::failure(
                            'patient_not_identity_candidate',
                            'The selected patient is not an identity-match candidate for this guest request.',
                            $pending,
                        );
                    }
                } else {
                    $patient = $this->guestAppointments->createGuestPatient([
                        'full_name' => $data['full_name'],
                        'date_of_birth' => $data['date_of_birth'] ?? null,
                        'gender_option_id' => $data['gender_option_id'] ?? null,
                        'phone' => $data['phone'] ?? $this->decryptContact($pending->submitted_phone_encrypted),
                        'email' => $data['email'] ?? $this->decryptContact($pending->submitted_email_encrypted),
                        'residential_address_id' => $data['residential_address_id'] ?? null,
                    ]);
                }

                $timezone = config('hospital.timezone', 'Asia/Yangon');
                $timezone = is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
                $appointmentDate = CarbonImmutable::createFromFormat('!Y-m-d', $pending->appointment_date->format('Y-m-d'), $timezone);

                if ($appointmentDate === false) {
                    return GuestStaffReviewResult::failure('invalid_appointment_date', 'The appointment date is invalid.', $pending);
                }

                $created = $this->appointmentService->create(
                    $doctor,
                    $patient,
                    $appointmentDate,
                    (string) $pending->start_time,
                    (string) $pending->end_time,
                    AppointmentService::CHANNEL_RECEPTIONIST,
                    $pending->reason,
                    $reviewer,
                    null,
                    $pending,
                    'confirmed',
                );

                if (! $created->created || $created->appointment === null) {
                    throw new GuestStaffReviewRollbackException(GuestStaffReviewResult::failure(
                        $created->reasonCode ?? 'guest_booking_failed',
                        $created->message ?? 'The guest request could not be confirmed.',
                        $pending,
                    ));
                }

                $pending->forceFill([
                    'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_APPROVED,
                    'reviewed_at' => now(),
                    'reviewed_by' => $reviewer->getKey(),
                    'rejection_reason' => null,
                    'matched_patient_id' => ($data['patient_mode'] ?? 'existing') === 'existing'
                        ? $patient->getKey()
                        : $pending->matched_patient_id,
                    'created_patient_id' => ($data['patient_mode'] ?? 'existing') === 'new'
                        ? $patient->getKey()
                        : $pending->created_patient_id,
                ])->save();

                return GuestStaffReviewResult::success(
                    'guest_request_confirmed',
                    $created->appointment,
                    $pending->refresh(),
                    'The guest request was confirmed and the appointment was created.',
                );
            });
        } catch (GuestStaffReviewRollbackException $exception) {
            return $exception->result;
        }
    }

    public function reject(int $pendingId, string $reason, User $reviewer): GuestStaffReviewResult
    {
        return $this->guestAppointments->transaction(function () use ($pendingId, $reason, $reviewer): GuestStaffReviewResult {
            $pending = $this->guestAppointments->lockPendingById($pendingId);

            if ($pending === null) {
                return GuestStaffReviewResult::failure('pending_not_found', 'The guest request does not exist.');
            }

            if ($pending->review_status !== GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING) {
                return GuestStaffReviewResult::failure('pending_already_reviewed', 'This guest request has already been reviewed.', $pending);
            }

            if ($pending->consumed_at !== null || $pending->appointment_id !== null) {
                return GuestStaffReviewResult::failure('pending_already_confirmed', 'This guest request has already been confirmed.', $pending);
            }

            if ($pending->review_expires_at !== null && $pending->review_expires_at->isPast()) {
                return GuestStaffReviewResult::failure('review_expired', 'The staff review window for this guest request has expired.', $pending);
            }

            $pending->forceFill([
                'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer->getKey(),
                'rejection_reason' => trim($reason),
            ])->save();

            return GuestStaffReviewResult::success(
                'guest_request_rejected',
                null,
                $pending->refresh(),
                'The guest request was rejected.',
            );
        });
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Patient>
     */
    private function identityCandidates(
        GuestAppointmentPendingBooking $pending,
        ?string $submittedPhone = null,
        ?string $submittedEmail = null
    ): \Illuminate\Support\Collection {
        // Ensure we evaluate using the same pending record context; contacts are
        // already decrypted by caller when available.
        return $this->identityMatching->candidatePatientsForPending($pending);
    }

    private function decryptContact(?string $encrypted): ?string
    {
        if ($encrypted === null || $encrypted === '') {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (\Throwable) {
            return null;
        }
    }
}
