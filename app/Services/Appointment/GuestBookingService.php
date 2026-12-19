<?php

namespace App\Services\Appointment;

use App\Contracts\AppointmentInterface;
use App\Contracts\GuestAppointmentInterface;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Models\User;
use App\Services\Common;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GuestBookingService extends Common
{
    public const LOGIN_INVITATION_SESSION_KEY = 'guest_patient_login_invitation';

    public function __construct(
        private GuestAppointmentInterface $guestAppointments,
        private GuestAppointmentOtpService $otpService,
        private PatientIdentityMatchingService $identityMatching,
        private AppointmentInterface $appointments,
        private AppointmentAvailabilityService $availability,
        private AppointmentService $appointmentService,
        private PatientAccountService $patientAccounts,
    ) {
        parent::__construct($guestAppointments);
    }

    public function submit(array $data, string $sessionBindingHash): GuestBookingResult
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');
        $timezone = is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
        $appointmentDate = CarbonImmutable::createFromFormat('!Y-m-d', (string) $data['appointment_date'], $timezone);

        if ($appointmentDate === false) {
            return GuestBookingResult::failure('invalid_appointment_date', 'The appointment date is invalid.');
        }

        $submission = $this->guestAppointments->transaction(function () use (
            $data,
            $sessionBindingHash,
            $appointmentDate,
        ): GuestAppointmentOtpResult|GuestBookingResult {
            // Use the same doctor-row mutex and lock order as AppointmentService.
            // The slot check and pending insert must commit as one unit so
            // parallel guest requests cannot both pass the check.
            $doctor = DoctorProfile::query()
                ->whereKey((int) $data['doctor_profile_id'])
                ->lockForUpdate()
                ->first();

            if ($doctor === null) {
                return GuestBookingResult::failure('doctor_missing', 'The selected doctor no longer exists.');
            }

            $excludePendingId = $this->matchingIdempotentPendingId($data, $sessionBindingHash);
            $slots = $this->availability->availableSlots(
                $doctor,
                $appointmentDate,
                null,
                $excludePendingId,
            );

            $selectedSlot = collect($slots)->first(fn (array $slot): bool =>
                $slot['start_time'] === (string) $data['start_time']
                && $slot['end_time'] === (string) $data['end_time']
            );

            if (! is_array($selectedSlot)) {
                return GuestBookingResult::failure('selected_slot_unavailable', 'The selected time slot is no longer available. Please select another slot.');
            }

            $pendingData = $data;
            $pendingData['start_time'] = $selectedSlot['start_time'];
            $pendingData['end_time'] = $selectedSlot['end_time'];
            $pendingData['ip_address'] = $data['ip_address'] ?? null;

            return $this->otpService->createPending($pendingData, $sessionBindingHash);
        });

        if ($submission instanceof GuestBookingResult) {
            return $submission;
        }

        $otpResult = $submission;

        if (! $otpResult->success) {
            return GuestBookingResult::failure($otpResult->reasonCode, $otpResult->message);
        }

        if ($otpResult->reasonCode === 'pending_already_completed') {
            return GuestBookingResult::actionRequired(
                'already_completed',
                GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                'This pending booking has already been completed.'
            );
        }

        $delivery = $this->otpService->issueOtp(
            $otpResult->pending->getKey(),
            (string) $otpResult->publicToken,
            $sessionBindingHash,
        );

        if (! $delivery->success) {
            return GuestBookingResult::failure($delivery->reasonCode, $delivery->message);
        }

        return GuestBookingResult::success(
            'otp_sent',
            null,
            null,
            'Pending guest booking created and OTP delivered.',
            (int) $otpResult->pending->getKey(),
            (string) $otpResult->publicToken,
        );
    }

    private function matchingIdempotentPendingId(array $data, string $sessionBindingHash): ?int
    {
        $key = strtolower(trim((string) ($data['idempotency_key'] ?? '')));

        if (strlen($key) !== 64 || ! ctype_xdigit($key)) {
            return null;
        }

        $pending = $this->guestAppointments->findPendingByIdempotencyKey($key);

        if ($pending === null
            || ! hash_equals((string) $pending->session_binding_hash, $sessionBindingHash)
            || (int) $pending->doctor_profile_id !== (int) $data['doctor_profile_id']
            || $pending->appointment_date?->format('Y-m-d') !== (string) $data['appointment_date']
            || (string) $pending->start_time !== (string) $data['start_time']
            || (string) $pending->end_time !== (string) $data['end_time']
        ) {
            return null;
        }

        return (int) $pending->getKey();
    }

    public function complete(
        int $pendingId,
        string $publicToken,
        string $sessionBindingHash,
        string $otp,
    ): GuestBookingResult {
        $pending = $this->guestAppointments->findPendingById($pendingId);

        if (! $this->isBound($pending, $publicToken, $sessionBindingHash)) {
            return GuestBookingResult::failure('token_session_mismatch', 'The pending booking does not belong to this guest session.');
        }

        if ($pending->review_status !== GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING) {
            return GuestBookingResult::failure('pending_already_reviewed', 'This guest request has already been reviewed.');
        }

        if ($pending->review_expires_at === null || $pending->review_expires_at->isPast()) {
            return GuestBookingResult::failure('review_expired', 'The staff review window for this guest request has expired.');
        }

        $otpResult = $this->otpService->verifyOtp(
            $pendingId,
            $publicToken,
            $sessionBindingHash,
            $otp,
        );

        if (! $otpResult->success && $otpResult->reasonCode !== 'already_verified') {
            return GuestBookingResult::failure($otpResult->reasonCode, $otpResult->message);
        }

        $match = $this->identityMatching->evaluatePending($pendingId);

        if (! $match->success) {
            return GuestBookingResult::failure(
                $match->reasonCode,
                $match->message,
                $match->status,
            );
        }

        $submitted = GuestBookingResult::success(
            'request_submitted',
            null,
            $match->status,
            'Your appointment request was submitted and is awaiting hospital review.',
        );

        try {
            $pending = $this->guestAppointments->findPendingById($pendingId);
            if ($pending !== null) {
                app(AppointmentInAppNotifier::class)->guestRequestSubmitted($pending);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $submitted;
    }

    private function isBound(?GuestAppointmentPendingBooking $pending, string $publicToken, string $sessionBindingHash): bool
    {
        if ($pending === null || $publicToken === '') {
            return false;
        }

        return hash_equals($pending->public_token_hash, $this->otpService->publicTokenHash($publicToken))
            && hash_equals((string) $pending->session_binding_hash, $sessionBindingHash);
    }

    public function pageData(array $query): array
    {
        $departmentId = (int) ($query['department_id'] ?? 0);
        $doctorId = (int) ($query['doctor_profile_id'] ?? 0);
        $appointmentDate = trim((string) ($query['appointment_date'] ?? ''));

        $departments = $this->appointments->activeDepartments();
        $doctors = $departmentId > 0
            ? $this->appointments->eligibleDoctors($departmentId)
            : collect();

        $selectedDoctor = $doctorId > 0
            ? $doctors->first(fn ($doctor) => (int) $doctor->getKey() === $doctorId)
            : null;

        $availableDates = collect();
        $availableSlots = collect();

        if ($selectedDoctor) {
            $timezone = config('hospital.timezone', 'Asia/Yangon');
            $timezone = is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
            $today = CarbonImmutable::now($timezone)->startOfDay();

            $availableDates = collect($this->availability->availableDates(
                $selectedDoctor,
                $today,
                $today->addDays(30),
                null,
                true,
            ))->values();

            if ($appointmentDate !== '' && $availableDates->contains($appointmentDate)) {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $appointmentDate, $timezone);

                if ($date !== false) {
                    $availableSlots = collect($this->availability->availableSlots(
                        $selectedDoctor,
                        $date,
                        null,
                        null,
                        true,
                    ))->values();
                }
            }
        }

        return [
            'departments' => $departments,
            'doctors' => $doctors,
            'genders' => $this->appointments->genderOptions(),
            'availableDates' => $availableDates,
            'availableSlots' => $availableSlots,
            'selectedDepartmentId' => $departmentId,
            'selectedDoctorId' => $doctorId,
            'selectedAppointmentDate' => $appointmentDate,
        ];
    }

    public function resumeLogin(
        int $pendingId,
        string $nonce,
        array $invitation,
        User $user,
    ): GuestBookingResult {
        $expectedNonceHash = is_string($invitation['nonce_hash'] ?? null)
            ? (string) $invitation['nonce_hash']
            : '';
        $suppliedNonceHash = is_string($nonce) && $nonce !== ''
            ? hash('sha256', $nonce)
            : '';

        if ((int) ($invitation['pending_id'] ?? 0) !== $pendingId
            || $expectedNonceHash === ''
            || ! hash_equals($expectedNonceHash, $suppliedNonceHash)
            || (int) ($invitation['expires_at'] ?? 0) < now()->timestamp
        ) {
            return GuestBookingResult::failure(
                'login_invitation_invalid',
                'The login invitation is invalid or expired.',
                null,
                GuestBookingResult::INVITATION_CONSUME,
            );
        }

        $matchedPatientId = (int) ($invitation['matched_patient_id'] ?? 0);

        if ($matchedPatientId <= 0) {
            return GuestBookingResult::failure(
                'login_invitation_invalid',
                'The login invitation is invalid or expired.',
                null,
                GuestBookingResult::INVITATION_CONSUME,
            );
        }

        $claimSeconds = max(1, (int) ($invitation['expires_at'] ?? 0) - now()->timestamp);
        $claimKey = 'guest_login_invitation_claim:'.$suppliedNonceHash;
        $owner = Str::random(64);

        try {
            $acquired = Cache::add($claimKey, $owner, $claimSeconds);

            if (! $acquired) {
                try {
                    $existingOwner = Cache::get($claimKey);
                } catch (Throwable $exception) {
                    Log::error('Guest invitation cache status check failed', ['exception' => $exception]);
                    return GuestBookingResult::failure(
                        'invitation_cache_error',
                        'Temporary security infrastructure is unavailable. Please try again.',
                        null,
                        GuestBookingResult::INVITATION_CACHE_ERROR,
                    );
                }

                if ($existingOwner !== null) {
                    return GuestBookingResult::failure(
                        'login_invitation_already_used',
                        'The login invitation is invalid or has already been used.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                Log::error('Guest invitation cache claim failed without an existing owner');
                return GuestBookingResult::failure(
                    'invitation_cache_error',
                    'Temporary security infrastructure is unavailable. Please try again.',
                    null,
                    GuestBookingResult::INVITATION_CACHE_ERROR,
                );
            }
        } catch (Throwable $exception) {
            Log::error('Guest invitation cache claim failed', ['exception' => $exception]);
            return GuestBookingResult::failure(
                'invitation_cache_error',
                'Temporary security infrastructure is unavailable. Please try again.',
                null,
                GuestBookingResult::INVITATION_CACHE_ERROR,
            );
        }

        try {
            return $this->guestAppointments->transaction(function () use (
                $pendingId,
                $matchedPatientId,
                $user,
                $claimKey,
                $owner,
            ): GuestBookingResult {
                $pending = $this->guestAppointments->lockPendingById($pendingId);

                if ($pending === null) {
                    return GuestBookingResult::failure(
                        'pending_not_found',
                        'The pending booking no longer exists.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                if ($pending->otp_verified_at === null
                    || $pending->review_status !== GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING
                    || $pending->consumed_at !== null
                    || $pending->appointment_id !== null
                ) {
                    return GuestBookingResult::failure(
                        'pending_unavailable',
                        'The pending booking is no longer available.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                if ($pending->review_expires_at === null || $pending->review_expires_at->isPast()) {
                    return GuestBookingResult::failure(
                        'review_expired',
                        'The staff review window for this guest request has expired.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                if (! in_array($pending->match_status, [
                    GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
                    GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                ], true)
                    || ((int) ($pending->matched_patient_id ?? 0) > 0
                        && (int) $pending->matched_patient_id !== $matchedPatientId)
                ) {
                    return GuestBookingResult::failure(
                        'identity_not_matched',
                        'The original identity match is no longer valid.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                $resolution = $this->patientAccounts->resolveForBooking($user);

                if (! $resolution->resolved || $resolution->patient === null
                    || (int) $resolution->patient->getKey() !== $matchedPatientId
                ) {
                    return GuestBookingResult::failure(
                        'patient_identity_mismatch',
                        'Your linked Patient record does not match the original guest request.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                $patient = $this->guestAppointments->lockPatientById($matchedPatientId);

                if ($patient === null || (int) $patient->user_id !== (int) $user->getKey()) {
                    return GuestBookingResult::failure(
                        'patient_identity_mismatch',
                        'Your linked Patient record does not match the original guest request.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                $doctor = $this->guestAppointments->findDoctor((int) $pending->doctor_profile_id);

                if ($doctor === null) {
                    return GuestBookingResult::failure(
                        'doctor_missing',
                        'The selected doctor no longer exists.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                $timezone = config('hospital.timezone', 'Asia/Yangon');
                $timezone = is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
                $appointmentDate = CarbonImmutable::createFromFormat(
                    '!Y-m-d',
                    $pending->appointment_date->format('Y-m-d'),
                    $timezone,
                );

                if ($appointmentDate === false) {
                    return GuestBookingResult::failure(
                        'invalid_appointment_date',
                        'The appointment date is invalid.',
                        null,
                        GuestBookingResult::INVITATION_CONSUME,
                    );
                }

                $slots = collect($this->availability->availableSlots(
                    $doctor,
                    $appointmentDate,
                    $matchedPatientId,
                    $pendingId,
                ))->first(fn (array $slot): bool =>
                    $slot['start_time'] === (string) $pending->start_time
                    && $slot['end_time'] === (string) $pending->end_time
                );

                if (! is_array($slots)) {
                    $release = $this->releaseInvitationClaim($claimKey, $owner);

                    if ($release === 'cache_error') {
                        return GuestBookingResult::failure(
                            'invitation_cache_error',
                            'Temporary security infrastructure is unavailable. Please try again.',
                            null,
                            GuestBookingResult::INVITATION_CACHE_ERROR,
                        );
                    }

                    if ($release === 'owner_mismatch') {
                        return GuestBookingResult::failure(
                            'invitation_cache_error',
                            'Temporary security infrastructure is unavailable. Please try again.',
                            null,
                            GuestBookingResult::INVITATION_CACHE_ERROR,
                        );
                    }

                    if ($release !== 'released') {
                        return GuestBookingResult::failure(
                            'invitation_already_claimed',
                            'The login invitation is already being processed.',
                            null,
                            GuestBookingResult::INVITATION_CONSUME,
                        );
                    }

                    return GuestBookingResult::failure(
                        'slot_conflict',
                        'The appointment slot is no longer available. Please select another slot.',
                        GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                        GuestBookingResult::INVITATION_RETRY,
                    );
                }

                $pending->forceFill([
                    'matched_patient_id' => $matchedPatientId,
                    'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                    'manual_verification_required' => false,
                ])->save();

                return GuestBookingResult::success(
                    'patient_booking_resumed',
                    null,
                    GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED,
                    'Your identity was verified. The request remains pending for hospital staff review.',
                    $pendingId,
                    null,
                    $matchedPatientId,
                    GuestBookingResult::INVITATION_CONSUME,
                );
            });
        } catch (Throwable $exception) {
            Log::error('Guest booking resume failed', [
                'exception' => $exception,
                'pending_id' => $pendingId,
                'matched_patient_id' => $matchedPatientId,
                'user_id' => $user->getKey(),
            ]);

            $release = $this->releaseInvitationClaim($claimKey, $owner);

            if ($release === 'cache_error') {
                return GuestBookingResult::failure(
                    'invitation_cache_error',
                    'Temporary security infrastructure is unavailable. Please try again.',
                    null,
                    GuestBookingResult::INVITATION_CACHE_ERROR,
                );
            }

            if ($release === 'owner_mismatch') {
                return GuestBookingResult::failure(
                    'invitation_cache_error',
                    'Temporary security infrastructure is unavailable. Please try again.',
                    null,
                    GuestBookingResult::INVITATION_CACHE_ERROR,
                );
            }

            if ($release !== 'released') {
                return GuestBookingResult::failure(
                    'invitation_already_claimed',
                    'The login invitation is already being processed.',
                    null,
                    GuestBookingResult::INVITATION_CONSUME,
                );
            }

            return GuestBookingResult::failure(
                'guest_booking_failed',
                'Temporary processing failure. Please retry.',
                GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED,
                GuestBookingResult::INVITATION_RETRY,
            );
        }
    }

    private function releaseInvitationClaim(string $claimKey, string $owner): string
    {
        try {
            $lock = Cache::lock($claimKey.':release-lock', 5);

            if (! $lock->get()) {
                Log::error('Guest invitation claim release lock could not be acquired', ['claim_key' => $claimKey]);
                return 'cache_error';
            }

            try {
                $currentOwner = Cache::get($claimKey);

                if (! is_string($currentOwner) || ! hash_equals($currentOwner, $owner)) {
                    Log::warning('Guest invitation claim owner mismatch during release', ['claim_key' => $claimKey]);
                    return 'owner_mismatch';
                }

                if (! Cache::forget($claimKey)) {
                    Log::error('Guest invitation claim could not be forgotten', ['claim_key' => $claimKey]);
                    return 'cache_error';
                }

                $stillPresent = Cache::get($claimKey);

                if ($stillPresent !== null) {
                    Log::error('Guest invitation claim remained after release', ['claim_key' => $claimKey]);
                    return 'cache_error';
                }

                return 'released';
            } finally {
                try {
                    $lock->release();
                } catch (Throwable $exception) {
                    Log::warning('Guest invitation release lock cleanup failed', ['exception' => $exception]);
                }
            }
        } catch (Throwable $exception) {
            Log::error('Guest invitation claim release failed', ['exception' => $exception]);
            return 'cache_error';
        }
    }
}
