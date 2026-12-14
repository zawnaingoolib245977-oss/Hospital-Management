<?php

namespace App\Services\Appointment;

use App\Contracts\GuestAppointmentInterface;
use App\Mail\GuestAppointmentOtpMail;
use App\Models\GuestAppointmentOtp;
use App\Models\GuestAppointmentPendingBooking;
use App\Services\Common;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class GuestAppointmentOtpService extends Common
{
    public const OTP_TTL_SECONDS = 600;

    public const OTP_RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private GuestAppointmentInterface $guestAppointments)
    {
        parent::__construct($guestAppointments);
    }

    public function createPending(array $data, string $sessionBindingHash): GuestAppointmentOtpResult
    {
        $doctor = $this->guestAppointments->findDoctor((int) $data['doctor_profile_id']);

        if ($doctor === null) {
            return GuestAppointmentOtpResult::failure('doctor_missing', 'The selected doctor no longer exists.');
        }

        $rawToken = Str::random(64);
        $email = isset($data['email']) ? strtolower(trim((string) $data['email'])) : '';
        $phone = isset($data['phone']) ? preg_replace('/[^0-9+]/', '', (string) $data['phone']) : '';

        if ($email === '' && $phone === '') {
            return GuestAppointmentOtpResult::failure('delivery_target_required', 'An email address or phone number is required.');
        }

        $idempotencyKey = $this->normalizeIdempotencyKey($data['idempotency_key'] ?? null);
        $existing = $this->guestAppointments->findPendingByIdempotencyKey($idempotencyKey);

        if ($existing !== null) {
            if (hash_equals((string) $existing->session_binding_hash, $sessionBindingHash) === false) {
                return GuestAppointmentOtpResult::failure('token_session_mismatch', 'The pending booking does not belong to this guest session.');
            }

            if (
                (int) $existing->doctor_profile_id !== $doctor->getKey()
                || $existing->appointment_date?->format('Y-m-d') !== (string) $data['appointment_date']
                || (string) $existing->start_time !== (string) $data['start_time']
                || (string) $existing->end_time !== (string) $data['end_time']
            ) {
                return GuestAppointmentOtpResult::failure('idempotency_conflict', 'The idempotency key was reused for different booking details.');
            }

            if ($existing->appointment_id !== null || $existing->consumed_at !== null) {
                return GuestAppointmentOtpResult::success(
                    'pending_already_completed',
                    $existing,
                    null,
                    'This pending booking has already been completed.'
                );
            }

            $existing->forceFill([
                'public_token_hash' => hash('sha256', $rawToken),
                'reason' => $data['reason'] ?? null,
                'submitted_full_name' => trim((string) $data['full_name']),
                'submitted_phone_encrypted' => $phone !== '' ? Crypt::encryptString($phone) : null,
                'submitted_email_encrypted' => $email !== '' ? Crypt::encryptString($email) : null,
                'normalized_phone_hmac' => $phone !== '' ? $this->targetHmac($phone) : null,
                'normalized_email_hmac' => $email !== '' ? $this->targetHmac($email) : null,
                'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                'manual_verification_required' => false,
                'otp_verified_at' => null,
                'expires_at' => now()->addMinutes(15),
                'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
                'review_expires_at' => now()->addDays(30),
                'ip_hash' => isset($data['ip_address']) ? hash('sha256', (string) $data['ip_address']) : null,
            ]);

            $pending = $this->guestAppointments->savePending($existing);

            return GuestAppointmentOtpResult::success(
                'pending_reused',
                $pending,
                $rawToken,
                'Existing pending booking reused.'
            );
        }

        $pending = $this->guestAppointments->createPending([
            'idempotency_key' => $idempotencyKey,
            'public_token_hash' => hash('sha256', $rawToken),
            'doctor_profile_id' => $doctor->getKey(),
            'appointment_date' => $data['appointment_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'reason' => $data['reason'] ?? null,
            'submitted_full_name' => trim((string) $data['full_name']),
            'submitted_phone_encrypted' => $phone !== '' ? Crypt::encryptString($phone) : null,
            'submitted_email_encrypted' => $email !== '' ? Crypt::encryptString($email) : null,
            'normalized_phone_hmac' => $phone !== '' ? $this->targetHmac($phone) : null,
            'normalized_email_hmac' => $email !== '' ? $this->targetHmac($email) : null,
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'manual_verification_required' => false,
            'expires_at' => now()->addMinutes(15),
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'review_expires_at' => now()->addDays(30),
            'ip_hash' => isset($data['ip_address']) ? hash('sha256', (string) $data['ip_address']) : null,
            'session_binding_hash' => $sessionBindingHash,
        ]);

        return GuestAppointmentOtpResult::success(
            'pending_created',
            $pending,
            $rawToken,
            'Pending guest booking created.'
        );
    }

    public function issueOtp(int $pendingId, string $publicToken, string $sessionBindingHash): GuestAppointmentOtpResult
    {
        $binding = $this->findBoundPending($pendingId, $publicToken, $sessionBindingHash);

        if (! $binding->success) {
            return $binding;
        }

        $pending = $binding->pending;

        if ($pending->otp_verified_at !== null) {
            return GuestAppointmentOtpResult::failure('already_verified', 'This pending booking is already OTP verified.');
        }

        if ($pending->normalized_email_hmac === null) {
            return GuestAppointmentOtpResult::failure(
                'sms_delivery_unavailable',
                'SMS delivery infrastructure is not configured in this application.'
            );
        }

        $existing = $this->guestAppointments->findOtpForPending($pending->getKey());

        if ($existing !== null && $existing->resend_available_at?->isFuture()) {
            return GuestAppointmentOtpResult::failure('resend_cooldown', 'Please wait before requesting another OTP.');
        }

        [$otp, $otpModel] = $this->storeNewOtp($pending, false);

        $delivery = $this->deliverOtp($pending, $otpModel, $otp);

        if (! $delivery->success) {
            return $delivery;
        }

        return GuestAppointmentOtpResult::success('otp_sent', $pending);
    }

    public function resendOtp(int $pendingId, string $publicToken, string $sessionBindingHash): GuestAppointmentOtpResult
    {
        $binding = $this->findBoundPending($pendingId, $publicToken, $sessionBindingHash);

        if (! $binding->success) {
            return $binding;
        }

        $pending = $binding->pending;

        if ($pending->otp_verified_at !== null) {
            return GuestAppointmentOtpResult::failure('already_verified', 'This pending booking is already OTP verified.');
        }

        if ($pending->normalized_email_hmac === null) {
            return GuestAppointmentOtpResult::failure(
                'sms_delivery_unavailable',
                'SMS delivery infrastructure is not configured in this application.'
            );
        }

        $existing = $this->guestAppointments->findOtpForPending($pending->getKey());

        if ($existing !== null && $existing->resend_available_at?->isFuture()) {
            return GuestAppointmentOtpResult::failure('resend_cooldown', 'Please wait before requesting another OTP.');
        }

        [$otp, $otpModel] = $this->storeNewOtp($pending, true);
        $delivery = $this->deliverOtp($pending, $otpModel, $otp);

        return $delivery->success
            ? GuestAppointmentOtpResult::success('otp_resent', $pending)
            : $delivery;
    }

    public function verifyOtp(int $pendingId, string $publicToken, string $sessionBindingHash, string $submittedOtp): GuestAppointmentOtpResult
    {
        return $this->guestAppointments->transaction(function () use (
            $pendingId,
            $publicToken,
            $sessionBindingHash,
            $submittedOtp
        ): GuestAppointmentOtpResult {
            $pending = GuestAppointmentPendingBooking::query()
                ->whereKey($pendingId)
                ->lockForUpdate()
                ->first();

            if (! $this->isBound($pending, $publicToken, $sessionBindingHash)) {
                return GuestAppointmentOtpResult::failure('token_session_mismatch', 'The pending booking does not belong to this guest session.');
            }

            if ($pending->otp_verified_at !== null) {
                return GuestAppointmentOtpResult::failure('already_verified', 'This pending booking is already OTP verified.');
            }

            if ($pending->expires_at === null || $pending->expires_at->isPast()) {
                return GuestAppointmentOtpResult::failure('pending_expired', 'The pending booking has expired.');
            }

            $otp = GuestAppointmentOtp::query()
                ->where('pending_booking_id', $pendingId)
                ->lockForUpdate()
                ->first();

            if ($otp === null) {
                return GuestAppointmentOtpResult::failure('otp_not_found', 'No active OTP was issued.');
            }

            if ($otp->invalidated_at !== null) {
                return GuestAppointmentOtpResult::failure('otp_invalidated', 'The OTP has been invalidated.');
            }

            if ($otp->verified_at !== null) {
                return GuestAppointmentOtpResult::failure('already_verified', 'This OTP has already been verified.');
            }

            if ($otp->expires_at === null || $otp->expires_at->isPast()) {
                $otp->forceFill(['invalidated_at' => now()])->save();

                return GuestAppointmentOtpResult::failure('otp_expired', 'The OTP has expired.');
            }

            if ($otp->attempt_count >= self::MAX_ATTEMPTS) {
                $otp->forceFill(['invalidated_at' => now()])->save();

                return GuestAppointmentOtpResult::failure('maximum_attempts', 'The maximum OTP attempts have been reached.');
            }

            if (! Hash::check($submittedOtp, $otp->otp_hash)) {
                $attemptCount = $otp->attempt_count + 1;
                $otp->forceFill([
                    'attempt_count' => $attemptCount,
                    'invalidated_at' => $attemptCount >= self::MAX_ATTEMPTS ? now() : null,
                ])->save();

                return GuestAppointmentOtpResult::failure(
                    $attemptCount >= self::MAX_ATTEMPTS ? 'maximum_attempts' : 'incorrect_otp',
                    $attemptCount >= self::MAX_ATTEMPTS
                        ? 'The maximum OTP attempts have been reached.'
                        : 'The OTP is incorrect.'
                );
            }

            $verifiedAt = now();
            $otp->forceFill(['verified_at' => $verifiedAt, 'invalidated_at' => null])->save();
            $pending->forceFill([
                'otp_verified_at' => $verifiedAt,
                'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
                'review_expires_at' => $pending->review_expires_at ?? now()->addDays(30),
            ])->save();

            return GuestAppointmentOtpResult::success('otp_verified', $pending->refresh());
        });
    }

    public function invalidateOtp(int $pendingId, string $publicToken, string $sessionBindingHash): GuestAppointmentOtpResult
    {
        $binding = $this->findBoundPending($pendingId, $publicToken, $sessionBindingHash);

        if (! $binding->success) {
            return $binding;
        }

        $pending = $binding->pending;

        $this->guestAppointments->transaction(function () use ($pending): void {
            $otp = $this->guestAppointments->findOtpForPending($pending->getKey());

            if ($otp !== null && $otp->invalidated_at === null) {
                $this->guestAppointments->invalidateOtp($otp);
            }

            $pending->forceFill(['otp_verified_at' => null])->save();
        });

        return GuestAppointmentOtpResult::success('otp_invalidated', $pending->refresh());
    }

    public function publicTokenHash(string $publicToken): string
    {
        return hash('sha256', $publicToken);
    }

    public function sessionBindingHash(string $sessionId): string
    {
        return hash('sha256', (string) config('app.key').'|guest-session|'.$sessionId);
    }

    private function storeNewOtp(GuestAppointmentPendingBooking $pending, bool $invalidateExisting): array
    {
        $otpPlain = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        return $this->guestAppointments->transaction(function () use ($pending, $invalidateExisting, $otpPlain): array {
            $existing = $this->guestAppointments->findOtpForPending($pending->getKey());

            if ($existing !== null && $invalidateExisting) {
                $this->guestAppointments->invalidateOtp($existing);
            }

            $otp = $existing ?? new GuestAppointmentOtp;

            $otp->forceFill([
                'pending_booking_id' => $pending->getKey(),
                'delivery_channel' => $this->deliveryChannel($pending),
                'delivery_target_encrypted' => $this->deliveryTargetEncrypted($pending),
                'delivery_target_hmac' => $this->deliveryTargetHmac($pending),
                'otp_hash' => Hash::make($otpPlain),
                'expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS),
                'resend_available_at' => now()->addSeconds(self::OTP_RESEND_COOLDOWN_SECONDS),
                'sent_at' => now(),
                'attempt_count' => 0,
                'verified_at' => null,
                'invalidated_at' => null,
            ]);

            $saved = $otp->getKey() === null
                ? GuestAppointmentOtp::create($otp->getAttributes())
                : $this->guestAppointments->saveOtp($otp);

            return [$otpPlain, $saved];
        });
    }

    private function deliverOtp(GuestAppointmentPendingBooking $pending, GuestAppointmentOtp $otp, string $otpPlain): GuestAppointmentOtpResult
    {
        if ($otp->delivery_channel === GuestAppointmentOtp::DELIVERY_CHANNEL_PHONE) {
            return GuestAppointmentOtpResult::failure(
                'sms_delivery_unavailable',
                'SMS delivery infrastructure is not configured in this application.'
            );
        }

        try {
            $email = Crypt::decryptString($otp->delivery_target_encrypted);
            Mail::to($email)->send(new GuestAppointmentOtpMail($otpPlain));

            return GuestAppointmentOtpResult::success('otp_sent', $pending);
        } catch (Throwable) {
            return GuestAppointmentOtpResult::failure(
                'delivery_failed',
                'The OTP could not be delivered.'
            );
        }
    }

    private function findBoundPending(int $pendingId, string $publicToken, string $sessionBindingHash): GuestAppointmentOtpResult
    {
        $pending = $this->guestAppointments->findPendingById($pendingId);

        if (! $this->isBound($pending, $publicToken, $sessionBindingHash)) {
            return GuestAppointmentOtpResult::failure('token_session_mismatch', 'The pending booking does not belong to this guest session.');
        }

        if ($pending->expires_at === null || $pending->expires_at->isPast()) {
            return GuestAppointmentOtpResult::failure('pending_expired', 'The pending booking has expired.');
        }

        if ($pending->consumed_at !== null || $pending->appointment_id !== null) {
            return GuestAppointmentOtpResult::failure('pending_consumed', 'The pending booking is no longer active.');
        }

        return GuestAppointmentOtpResult::success('pending_active', $pending);
    }

    private function isBound(?GuestAppointmentPendingBooking $pending, string $publicToken, string $sessionBindingHash): bool
    {
        if ($pending === null || $publicToken === '') {
            return false;
        }

        return hash_equals($pending->public_token_hash, $this->publicTokenHash($publicToken))
            && hash_equals((string) $pending->session_binding_hash, $sessionBindingHash);
    }

    private function deliveryChannel(GuestAppointmentPendingBooking $pending): string
    {
        return $pending->normalized_email_hmac !== null
            ? GuestAppointmentOtp::DELIVERY_CHANNEL_EMAIL
            : GuestAppointmentOtp::DELIVERY_CHANNEL_PHONE;
    }

    private function deliveryTargetEncrypted(GuestAppointmentPendingBooking $pending): string
    {
        return $pending->normalized_email_hmac !== null
            ? (string) $pending->submitted_email_encrypted
            : (string) $pending->submitted_phone_encrypted;
    }

    private function deliveryTargetHmac(GuestAppointmentPendingBooking $pending): string
    {
        return $pending->normalized_email_hmac !== null
            ? (string) $pending->normalized_email_hmac
            : (string) $pending->normalized_phone_hmac;
    }

    private function targetHmac(string $target): string
    {
        return hash_hmac('sha256', $target, (string) config('app.key'));
    }

    private function normalizeIdempotencyKey(?string $key): string
    {
        $key = strtolower(trim((string) $key));

        return strlen($key) === 64 && ctype_xdigit($key)
            ? $key
            : hash('sha256', Str::uuid()->toString());
    }
}
