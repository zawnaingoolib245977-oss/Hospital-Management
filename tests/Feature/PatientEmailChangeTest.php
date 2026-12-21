<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\PatientEmailChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PatientEmailChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Mail::fake();
    }

    public function test_patient_can_verify_email_change_from_profile_without_logging_in_again(): void
    {
        [$user, $patient] = $this->patientAccount('Verify Patient', 'PT-EMAIL-VERIFY');
        $originalEmail = $user->email;
        $newEmail = 'verified-new@example.test';

        $otp = $this->startPendingChange($user, $newEmail);

        $this->assertSame($originalEmail, $user->fresh()->email);

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $otp])
            ->assertRedirect(route('profile.edit', ['tab' => 'profile']))
            ->assertSessionHas('success', 'Your email address has been verified and updated successfully.');

        $this->assertSame($user->id, auth()->id());
        $this->assertSame($newEmail, $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame($newEmail, $patient->fresh()->email);
        $this->assertTrue(Cache::missing(app(PatientEmailChangeService::class)->cacheKey($user)));

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Verify your new email');
    }

    public function test_incorrect_and_expired_otps_are_rejected(): void
    {
        [$user] = $this->patientAccount('Otp Patient', 'PT-EMAIL-OTP');
        $originalEmail = $user->email;
        $newEmail = 'otp-new@example.test';

        $otp = $this->startPendingChange($user, $newEmail);

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $otp === '000000' ? '000001' : '000000'])
            ->assertSessionHasErrors('otp');

        $this->assertSame($originalEmail, $user->fresh()->email);

        $service = app(PatientEmailChangeService::class);
        $key = $service->cacheKey($user);
        $pending = Cache::get($key);
        $pending['expires_at'] = now()->subSecond()->timestamp;
        Cache::put($key, $pending, now()->addMinute());

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $otp])
            ->assertSessionHasErrors('otp');

        $this->assertSame($originalEmail, $user->fresh()->email);
        $this->assertTrue(Cache::missing($key));
    }

    public function test_otp_cannot_be_reused(): void
    {
        [$user] = $this->patientAccount('Reuse Patient', 'PT-EMAIL-REUSE');
        $newEmail = 'reuse-new@example.test';

        $otp = $this->startPendingChange($user, $newEmail);

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $otp])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $otp])
            ->assertSessionHasErrors('otp');

        $this->assertSame($newEmail, $user->fresh()->email);
    }

    public function test_resend_cooldown_and_attempt_limits_work(): void
    {
        [$user] = $this->patientAccount('Resend Patient', 'PT-EMAIL-RESEND');
        $newEmail = 'resend-new@example.test';

        $firstOtp = $this->startPendingChange($user, $newEmail);

        $this->actingAs($user)
            ->post(route('profile.email-change.resend'))
            ->assertSessionHasErrors('otp');

        $this->assertSame(1, Mail::sent(VerificationCodeMail::class)->count());

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($user)
                ->post(route('profile.email-change.verify'), ['otp' => $firstOtp === '000000' ? '000001' : '000000'])
                ->assertSessionHasErrors('otp');
        }

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $firstOtp])
            ->assertSessionHasErrors('otp');

        $service = app(PatientEmailChangeService::class);
        $key = $service->cacheKey($user);
        $pending = Cache::get($key);
        $pending['resend_available_at'] = now()->subSecond()->timestamp;
        Cache::put($key, $pending, now()->addMinute());

        $this->actingAs($user)
            ->post(route('profile.email-change.resend'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Mail::sent(VerificationCodeMail::class)->count());
        $this->assertSame(0, Cache::get($key)['attempts']);

        $mail = Mail::sent(VerificationCodeMail::class)->last();
        $this->assertNotNull($mail);

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $mail->verificationCode])
            ->assertSessionHasNoErrors();

        $this->assertSame($newEmail, $user->fresh()->email);
    }

    public function test_duplicate_email_is_rejected_before_and_during_final_verification(): void
    {
        [$user] = $this->patientAccount('Duplicate Patient', 'PT-EMAIL-DUPLICATE');
        $originalEmail = $user->email;
        User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($user)
            ->patch(route('profile.patient.update'), [
                'full_name' => $user->name,
                'email' => 'taken@example.test',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame($originalEmail, $user->fresh()->email);
        $this->assertSame(0, Mail::sent(VerificationCodeMail::class)->count());

        $newEmail = 'race@example.test';
        $otp = $this->startPendingChange($user, $newEmail);
        User::factory()->create(['email' => $newEmail]);

        $this->actingAs($user)
            ->post(route('profile.email-change.verify'), ['otp' => $otp])
            ->assertSessionHasErrors('email');

        $this->assertSame($originalEmail, $user->fresh()->email);
        $this->assertTrue(Cache::missing(app(PatientEmailChangeService::class)->cacheKey($user)));
    }

    public function test_patient_cannot_verify_another_patients_pending_email(): void
    {
        [$patientA] = $this->patientAccount('Patient A', 'PT-EMAIL-A');
        [$patientB] = $this->patientAccount('Patient B', 'PT-EMAIL-B');
        $emailA = 'patient-a-new@example.test';
        $emailB = 'patient-b-new@example.test';

        $otpA = $this->startPendingChange($patientA, $emailA);
        $otpB = $this->startPendingChange($patientB, $emailB);

        $this->actingAs($patientB)
            ->post(route('profile.email-change.verify'), ['otp' => $otpA])
            ->assertSessionHasErrors('otp');

        $this->assertSame($patientA->email, $patientA->fresh()->email);
        $this->assertSame($patientB->email, $patientB->fresh()->email);
        $this->assertNotSame($otpA, $otpB);
    }

    private function startPendingChange(User $user, string $newEmail): string
    {
        $this->actingAs($user)
            ->patch(route('profile.patient.update'), [
                'full_name' => $user->name,
                'email' => $newEmail,
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'profile']))
            ->assertSessionHasNoErrors();

        $mail = Mail::sent(VerificationCodeMail::class)
            ->first(fn (VerificationCodeMail $mail) => $mail->hasTo($newEmail));

        $this->assertNotNull($mail);

        return $mail->verificationCode;
    }

    private function patientAccount(string $name, string $code): array
    {
        $role = Role::query()->firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'name' => $name,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);
        $patient = Patient::query()->create([
            'user_id' => $user->id,
            'patient_code' => $code,
            'full_name' => $name,
            'email' => $user->email,
        ]);

        return [$user, $patient];
    }
}
