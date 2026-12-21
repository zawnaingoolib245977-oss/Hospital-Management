<?php

namespace App\Services\Appointment;

use App\Contracts\GuestAppointmentInterface;
use App\Contracts\DoctorProfileInterface;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class GuestStaffReviewService
{
    public function __construct(
        private GuestAppointmentInterface $guestAppointments,
        private DoctorProfileInterface $doctorProfiles,
        private AppointmentAvailabilityService $availability,
        private AppointmentService $appointmentService,
        private PatientIdentityMatchingService $identityMatching,
    ) {}

    public function queue(array $filters = [], ?User $actor = null, ?string $activeRoleName = null): mixed
    {
        $doctorProfileId = $this->doctorProfileIdForRole($actor, $activeRoleName);
        if ($doctorProfileId !== null) {
            $filters['doctor_profile_id'] = $doctorProfileId;
        }

        return $this->guestAppointments->paginatedPendingRequests($filters);
    }

    public function detail(int $pendingId, ?User $actor = null, ?string $activeRoleName = null): ?array
    {
        $pending = $this->guestAppointments->findPendingById(
            $pendingId,
            $this->doctorProfileIdForRole($actor, $activeRoleName),
        );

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

    public function confirm(int $pendingId, array $data, User $reviewer, ?string $activeRoleName = null): GuestStaffReviewResult
    {
        $doctorProfileId = $this->doctorProfileIdForRole($reviewer, $activeRoleName);

        try {
            $result = $this->guestAppointments->transaction(function () use ($pendingId, $data, $reviewer, $doctorProfileId): GuestStaffReviewResult {
                $pending = $this->guestAppointments->lockPendingById($pendingId, $doctorProfileId);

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

                $doctor = $this->guestAppointments->findDoctor((int) $pending->doctor_profile_id);

                if ($doctor === null) {
                    return GuestStaffReviewResult::failure('doctor_missing', 'The selected doctor no longer exists.', $pending);
                }

                $patient = null;
                $usesOtpCreatedPatient = $pending->created_patient_id !== null;
                $usesOtpMatchedPatient = $pending->matched_patient_id !== null
                    && $pending->match_status === GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED;

                if ($pending->created_patient_id !== null) {
                    $patient = $this->guestAppointments->lockPatientById((int) $pending->created_patient_id);
                } elseif (
                    $pending->matched_patient_id !== null
                    && $pending->match_status === GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED
                ) {
                    $patient = $this->guestAppointments->lockPatientById((int) $pending->matched_patient_id);
                } elseif (($data['patient_mode'] ?? 'existing') === 'existing') {
                    $patient = $this->guestAppointments->lockPatientById((int) $data['patient_id']);

                    if ($patient === null) {
                        return GuestStaffReviewResult::failure('patient_missing', 'The selected patient no longer exists.', $pending);
                    }

                    $candidateIds = $this->identityCandidates($pending)->pluck('id')->map(static fn ($id): int => (int) $id)->all();

                    if ($candidateIds === [] || ! in_array((int) $patient->getKey(), $candidateIds, true)) {
                        return GuestStaffReviewResult::failure(
                            'patient_not_identity_candidate',
                            'The selected patient is not an identity-match candidate for this guest request.',
                            $pending,
                        );
                    }
                } else {
                    $demographics = $pending->submittedDemographics();
                    $dateOfBirth = $data['date_of_birth'] ?? $demographics['date_of_birth'] ?? null;
                    $genderOptionId = $data['gender_option_id'] ?? $demographics['gender_option_id'] ?? null;

                    if (! filled($dateOfBirth) || ! filled($genderOptionId)) {
                        return GuestStaffReviewResult::failure(
                            'patient_demographics_required',
                            'Date of birth and gender are required to create a new Patient.',
                            $pending,
                        );
                    }

                    $patient = $this->guestAppointments->createGuestPatient([
                        'full_name' => $data['full_name'],
                        'date_of_birth' => $dateOfBirth,
                        'gender_option_id' => $genderOptionId,
                        'phone' => $data['phone'] ?? $this->decryptContact($pending->submitted_phone_encrypted),
                        'email' => $data['email'] ?? $this->decryptContact($pending->submitted_email_encrypted),
                        'residential_address_id' => $data['residential_address_id'] ?? null,
                    ]);
                }

                if ($patient === null) {
                    return GuestStaffReviewResult::failure('patient_missing', 'The selected patient no longer exists.', $pending);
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
                    'matched_patient_id' => $usesOtpCreatedPatient
                        ? null
                        : (($usesOtpMatchedPatient || ($data['patient_mode'] ?? 'existing') === 'existing')
                            ? $patient->getKey()
                            : null),
                    'created_patient_id' => $usesOtpCreatedPatient
                        ? $pending->created_patient_id
                        : ($usesOtpMatchedPatient
                            ? null
                            : (($data['patient_mode'] ?? 'existing') === 'new'
                            ? $patient->getKey()
                                : null)),
                ])->save();

                return GuestStaffReviewResult::success(
                    'guest_request_confirmed',
                    $created->appointment,
                    $pending->refresh(),
                    'The guest request was confirmed and the appointment was created.',
                );
            });

            if ($result->success && $result->appointment !== null && $result->pending !== null) {
                try {
                    $notifier = app(AppointmentConfirmationNotifier::class);
                    $notifier->afterCommit(fn () => $notifier->guestRequestConfirmed(
                        $result->appointment,
                        $result->pending,
                    ));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }

            return $result;
        } catch (GuestStaffReviewRollbackException $exception) {
            return $exception->result;
        }
    }

    public function reject(int $pendingId, string $reason, User $reviewer, ?string $activeRoleName = null): GuestStaffReviewResult
    {
        $doctorProfileId = $this->doctorProfileIdForRole($reviewer, $activeRoleName);
        $result = $this->guestAppointments->transaction(function () use ($pendingId, $reason, $reviewer, $doctorProfileId): GuestStaffReviewResult {
            $pending = $this->guestAppointments->lockPendingById($pendingId, $doctorProfileId);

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

        if ($result->success && $result->pending !== null) {
            try {
                $notifier = app(AppointmentRejectionNotifier::class);
                $notifier->afterCommit(fn () => $notifier->guestRequestRejected($result->pending));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $result;
    }

    private function doctorProfileIdForRole(?User $actor, ?string $activeRoleName): ?int
    {
        if ($actor === null || strtolower(trim((string) $activeRoleName)) !== 'doctor') {
            return null;
        }

        return (int) ($this->doctorProfiles->findByUserId((int) $actor->getKey())?->getKey() ?? 0);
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
