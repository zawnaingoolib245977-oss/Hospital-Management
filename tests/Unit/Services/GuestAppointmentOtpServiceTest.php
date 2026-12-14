<?php

namespace Tests\Unit\Services;

use App\Models\DoctorProfile;
use App\Models\GuestAppointmentOtp;
use App\Models\Staff;
use App\Services\Appointment\GuestAppointmentOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestAppointmentOtpServiceTest extends TestCase
{
    use RefreshDatabase;

    private GuestAppointmentOtpService $service;
    private DoctorProfile $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        Mail::fake();
        $this->service = app(GuestAppointmentOtpService::class);

        $staff = Staff::create([
            'employee_code' => 'DOC-GUEST-OTP',
            'full_name' => 'Guest OTP Doctor',
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-GUEST-OTP',
        ]);
    }

    public function test_otp_is_hashed_stored_with_expiry_and_verifies_once(): void
    {
        $sessionHash = $this->service->sessionBindingHash('unit-session');
        $pendingResult = $this->createPending($sessionHash);

        $this->assertTrue($pendingResult->success);

        $issue = $this->service->issueOtp(
            $pendingResult->pending->id,
            $pendingResult->publicToken,
            $sessionHash
        );

        $this->assertTrue($issue->success);

        $otp = GuestAppointmentOtp::firstOrFail();
        $this->assertTrue(Hash::needsRehash($otp->otp_hash) === false);
        $this->assertNotNull($otp->expires_at);
        $this->assertTrue($otp->expires_at->isFuture());

        $sentOtp = null;
        \Illuminate\Support\Facades\Mail::assertSent(
            \App\Mail\GuestAppointmentOtpMail::class,
            function ($mail) use (&$sentOtp): bool {
                $sentOtp = $mail->otp;
                return true;
            }
        );

        $verified = $this->service->verifyOtp(
            $pendingResult->pending->id,
            $pendingResult->publicToken,
            $sessionHash,
            (string) $sentOtp
        );

        $this->assertTrue($verified->success);
        $this->assertSame('otp_verified', $verified->reasonCode);
        $this->assertNotNull($pendingResult->pending->fresh()->otp_verified_at);

        $again = $this->service->verifyOtp(
            $pendingResult->pending->id,
            $pendingResult->publicToken,
            $sessionHash,
            (string) $sentOtp
        );

        $this->assertFalse($again->success);
        $this->assertSame('already_verified', $again->reasonCode);
    }

    public function test_expired_and_incorrect_attempts_are_handled(): void
    {
        $sessionHash = $this->service->sessionBindingHash('unit-session-expiry');
        $pendingResult = $this->createPending($sessionHash);
        $this->service->issueOtp($pendingResult->pending->id, $pendingResult->publicToken, $sessionHash);

        $otp = GuestAppointmentOtp::firstOrFail();
        $otp->forceFill(['expires_at' => now()->subMinute()])->save();

        $expired = $this->service->verifyOtp(
            $pendingResult->pending->id,
            $pendingResult->publicToken,
            $sessionHash,
            '000000'
        );

        $this->assertFalse($expired->success);
        $this->assertSame('otp_expired', $expired->reasonCode);

        $pendingResult = $this->createPending($sessionHash);
        $this->service->issueOtp($pendingResult->pending->id, $pendingResult->publicToken, $sessionHash);

        for ($attempt = 1; $attempt <= GuestAppointmentOtpService::MAX_ATTEMPTS; $attempt++) {
            $result = $this->service->verifyOtp(
                $pendingResult->pending->id,
                $pendingResult->publicToken,
                $sessionHash,
                '999999'
            );
        }

        $this->assertFalse($result->success);
        $this->assertSame('maximum_attempts', $result->reasonCode);
        $this->assertNotNull(GuestAppointmentOtp::where('pending_booking_id', $pendingResult->pending->id)->firstOrFail()->invalidated_at);
    }

    public function test_token_and_session_binding_mismatch_are_rejected(): void
    {
        $sessionHash = $this->service->sessionBindingHash('unit-session-original');
        $pendingResult = $this->createPending($sessionHash);
        $this->service->issueOtp($pendingResult->pending->id, $pendingResult->publicToken, $sessionHash);

        $wrongSession = $this->service->verifyOtp(
            $pendingResult->pending->id,
            $pendingResult->publicToken,
            $this->service->sessionBindingHash('unit-session-different'),
            '000000'
        );

        $this->assertFalse($wrongSession->success);
        $this->assertSame('token_session_mismatch', $wrongSession->reasonCode);
    }

    private function createPending(string $sessionHash)
    {
        return $this->service->createPending([
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-15',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'reason' => 'Unit OTP test',
            'full_name' => 'Guest Patient',
            'phone' => null,
            'email' => 'guest@example.test',
        ], $sessionHash);
    }
}
