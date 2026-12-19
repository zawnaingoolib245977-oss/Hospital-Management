<?php

namespace Tests\Feature;

use App\Mail\GuestAppointmentOtpMail;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentOtp;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestAppointmentOtpLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;

    private MasterDataItem $genderOption;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        Mail::fake();

        $genderCategory = MasterDataCategory::create([
            'key' => 'gender',
            'name' => 'Gender',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->genderOption = MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $staff = Staff::create([
            'employee_code' => 'DOC-FEATURE-GUEST',
            'full_name' => 'Guest Feature Doctor',
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-FEATURE-GUEST',
        ]);
    }

    public function test_successful_verification_marks_pending_and_is_one_time(): void
    {
        [$pendingId, $token] = $this->createPending();
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.otp.verify'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])->assertOk()
            ->assertJson(['reason_code' => 'otp_verified']);

        $this->assertDatabaseHas('guest_appointment_pending_bookings', [
            'id' => $pendingId,
        ]);
        $this->assertNotNull(GuestAppointmentOtp::where('pending_booking_id', $pendingId)->firstOrFail()->verified_at);

        $this->postJson(route('guest.appointments.otp.verify'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertStatus(422)
            ->assertJson(['reason_code' => 'already_verified']);
    }

    public function test_expiry_and_incorrect_attempts(): void
    {
        [$pendingId, $token] = $this->createPending();
        $otpRecord = GuestAppointmentOtp::where('pending_booking_id', $pendingId)->firstOrFail();
        $otpRecord->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->postJson(route('guest.appointments.otp.verify'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => '000000',
        ])
            ->assertStatus(422)
            ->assertJson(['reason_code' => 'otp_expired']);

        [$pendingId, $token] = $this->createPending('guest-incorrect@example.test');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->postJson(route('guest.appointments.otp.verify'), [
                'pending_booking_id' => $pendingId,
                'public_token' => $token,
                'otp' => '999999',
            ]);
        }

        $response->assertStatus(429)
            ->assertJson(['reason_code' => 'maximum_attempts']);
        $this->assertNotNull(GuestAppointmentOtp::where('pending_booking_id', $pendingId)->firstOrFail()->invalidated_at);
    }

    public function test_resend_cooldown_and_resend_after_cooldown(): void
    {
        [$pendingId, $token] = $this->createPending();

        $this->postJson(route('guest.appointments.otp.resend'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
        ])
            ->assertStatus(429)
            ->assertJson(['reason_code' => 'resend_cooldown']);

        GuestAppointmentOtp::where('pending_booking_id', $pendingId)
            ->update(['resend_available_at' => now()->subMinute()]);

        $this->postJson(route('guest.appointments.otp.resend'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
        ])
            ->assertOk()
            ->assertJson(['reason_code' => 'otp_resent']);

        $otp = GuestAppointmentOtp::where('pending_booking_id', $pendingId)->firstOrFail();
        $this->assertSame(0, $otp->attempt_count);
        $this->assertNull($otp->verified_at);
        $this->assertNull($otp->invalidated_at);
    }

    public function test_token_and_session_binding_mismatch_are_rejected(): void
    {
        [$pendingId, $token] = $this->createPending();
        $otp = $this->capturedOtp();

        $wrongToken = str_repeat('a', 64);
        if ($wrongToken === $token) {
            $wrongToken = str_repeat('b', 64);
        }

        $this->postJson(route('guest.appointments.otp.verify'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $wrongToken,
            'otp' => $otp,
        ])
            ->assertStatus(422)
            ->assertJson(['reason_code' => 'token_session_mismatch']);

        $this->withSession(['guest_otp_session_binding_secret' => str_repeat('z', 64)]);

        $this->postJson(route('guest.appointments.otp.verify'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertStatus(422)
            ->assertJson(['reason_code' => 'token_session_mismatch']);
    }

    public function test_invalidation_prevents_verification(): void
    {
        [$pendingId, $token] = $this->createPending();
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.otp.invalidate'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
        ])
            ->assertOk()
            ->assertJson(['reason_code' => 'otp_invalidated']);

        $this->assertNotNull(GuestAppointmentOtp::where('pending_booking_id', $pendingId)->firstOrFail()->invalidated_at);

        $this->postJson(route('guest.appointments.otp.verify'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertStatus(422)
            ->assertJson(['reason_code' => 'otp_invalidated']);
    }

    public function test_verify_route_is_rate_limited(): void
    {
        [$pendingId, $token] = $this->createPending();

        $last = null;
        for ($attempt = 1; $attempt <= 15; $attempt++) {
            $last = $this->postJson(route('guest.appointments.otp.verify'), [
                'pending_booking_id' => $pendingId,
                'public_token' => $token,
                'otp' => '999999',
            ]);
        }

        $last->assertStatus(429);
    }

    private function createPending(string $email = 'guest-feature@example.test'): array
    {
        $response = $this->postJson(route('guest.appointments.pending.store'), [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-15',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'reason' => 'Focused guest OTP lifecycle test',
            'full_name' => 'Guest Feature Patient',
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
            'phone' => null,
            'email' => $email,
            'idempotency_key' => str_repeat((string) random_int(0, 9), 64),
        ]);

        $response->assertCreated();

        return [
            (int) $response->json('pending_booking_id'),
            (string) $response->json('public_token'),
        ];
    }

    private function capturedOtp(): string
    {
        $otp = null;

        Mail::assertSent(GuestAppointmentOtpMail::class, function (GuestAppointmentOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;
            return true;
        });

        $this->assertNotNull($otp);

        return (string) $otp;
    }
}
