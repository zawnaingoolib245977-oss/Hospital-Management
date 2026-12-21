<?php

namespace App\Services;

use App\Mail\VerificationCodeMail;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PatientEmailChangeService
{
    public const OTP_TTL_SECONDS = 600;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    public function cacheKey(User $user): string
    {
        return 'patient-email-change:'.$user->getKey();
    }

    /**
     * @return array{email: string, expires_at: int}|null
     */
    public function pendingFor(User $user): ?array
    {
        $pending = Cache::get($this->cacheKey($user));

        if (! is_array($pending) || empty($pending['email']) || empty($pending['expires_at'])) {
            return null;
        }

        if ((int) $pending['expires_at'] <= now()->timestamp) {
            Cache::forget($this->cacheKey($user));

            return null;
        }

        return [
            'email' => (string) $pending['email'],
            'expires_at' => (int) $pending['expires_at'],
        ];
    }

    public function start(User $user, string $email): void
    {
        $email = $this->normalizeEmail($email);

        $this->assertEmailAvailable($email, $user);

        $otp = $this->generateCode();
        $expiresAt = now()->addSeconds(self::OTP_TTL_SECONDS);

        Cache::put($this->cacheKey($user), [
            'user_id' => $user->getKey(),
            'current_email' => (string) $user->email,
            'email' => $email,
            'otp_hash' => Hash::make($otp),
            'expires_at' => $expiresAt->timestamp,
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp,
            'sent_at' => now()->timestamp,
            'attempts' => 0,
        ], $expiresAt);

        $this->deliver($email, $otp, $user);
    }

    public function resend(User $user): void
    {
        $key = $this->cacheKey($user);
        $pending = $this->pendingPayload($user);

        if (now()->timestamp < (int) ($pending['resend_available_at'] ?? 0)) {
            throw ValidationException::withMessages([
                'otp' => 'Please wait before requesting another verification code.',
            ]);
        }

        $otp = $this->generateCode();
        $expiresAt = now()->addSeconds(self::OTP_TTL_SECONDS);

        Cache::put($key, array_merge($pending, [
            'otp_hash' => Hash::make($otp),
            'expires_at' => $expiresAt->timestamp,
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)->timestamp,
            'sent_at' => now()->timestamp,
            'attempts' => 0,
        ]), $expiresAt);

        $this->deliver((string) $pending['email'], $otp, $user);
    }

    /**
     * @return array{email: string}
     */
    public function verify(User $user, string $otp): array
    {
        $key = $this->cacheKey($user);
        $pending = $this->pendingPayload($user);

        if ((int) ($pending['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'otp' => 'Too many incorrect attempts. Please request a new verification code.',
            ]);
        }

        if (! Hash::check($otp, (string) $pending['otp_hash'])) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
            $this->remember($key, $pending);

            throw ValidationException::withMessages([
                'otp' => 'The verification code is invalid.',
            ]);
        }

        $email = (string) $pending['email'];

        try {
            DB::transaction(function () use ($user, $pending, $email): void {
                $freshUser = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

                if (! hash_equals((string) $pending['current_email'], (string) $freshUser->email)) {
                    throw ValidationException::withMessages([
                        'otp' => 'The pending email change is no longer valid. Please submit your new email again.',
                    ]);
                }

                $this->assertEmailAvailable($email, $freshUser);

                $freshUser->forceFill([
                    'email' => $email,
                    'email_verified_at' => now(),
                ])->save();

                Patient::where('user_id', $freshUser->getKey())->update(['email' => $email]);
            });
        } catch (ValidationException $exception) {
            Cache::forget($key);

            throw $exception;
        }

        Cache::forget($key);
        $user->forceFill([
            'email' => $email,
            'email_verified_at' => now(),
        ]);

        return ['email' => $email];
    }

    public function cancel(User $user): void
    {
        Cache::forget($this->cacheKey($user));
    }

    private function pendingPayload(User $user): array
    {
        $key = $this->cacheKey($user);
        $pending = Cache::get($key);

        if (! is_array($pending) || empty($pending['email']) || empty($pending['otp_hash']) || empty($pending['expires_at'])) {
            Cache::forget($key);

            throw ValidationException::withMessages([
                'otp' => 'No pending email change was found. Please submit your new email again.',
            ]);
        }

        if ((int) $pending['expires_at'] <= now()->timestamp) {
            Cache::forget($key);

            throw ValidationException::withMessages([
                'otp' => 'The verification code has expired. Please submit your new email again.',
            ]);
        }

        return $pending;
    }

    private function remember(string $key, array $pending): void
    {
        $seconds = max(1, (int) $pending['expires_at'] - now()->timestamp);

        Cache::put($key, $pending, $seconds);
    }

    private function assertEmailAvailable(string $email, User $user): void
    {
        $claimed = User::query()
            ->where('email', $email)
            ->where('id', '!=', $user->getKey())
            ->exists();

        if ($claimed) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already registered to another account.',
            ]);
        }
    }

    private function deliver(string $email, string $otp, User $user): void
    {
        try {
            Mail::to($email)->send(new VerificationCodeMail($otp));
        } catch (\Throwable $exception) {
            Cache::forget($this->cacheKey($user));

            throw ValidationException::withMessages([
                'email' => 'We could not send the verification code. Please try again.',
            ]);
        }
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
