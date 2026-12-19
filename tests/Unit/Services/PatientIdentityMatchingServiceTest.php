<?php

namespace Tests\Unit\Services;

use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Services\Appointment\GuestAppointmentOtpService;
use App\Services\Appointment\PatientIdentityMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientIdentityMatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PatientIdentityMatchingService $matching;

    private GuestAppointmentOtpService $otpService;

    private DoctorProfile $doctor;

    private MasterDataItem $genderOption;

    private string $sessionHash;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->matching = app(PatientIdentityMatchingService::class);
        $this->otpService = app(GuestAppointmentOtpService::class);
        $this->sessionHash = $this->otpService->sessionBindingHash('identity-test-session');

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

        $staff = Staff::create(['employee_code' => 'DOC-IDENTITY-MATCH', 'full_name' => 'Identity Match Doctor']);
        $this->doctor = DoctorProfile::create(['staff_id' => $staff->id, 'license_number' => 'LIC-IDENTITY-MATCH']);
    }

    public function test_matching_before_email_otp_does_not_read_or_link_patient(): void
    {
        $patient = $this->makePatient(['email' => 'verified-only@example.test']);
        $pending = $this->createPending('verified-only@example.test');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertFalse($result->success);
        $this->assertSame('otp_not_verified', $result->reasonCode);
        $this->assertNull($pending->fresh()->matched_patient_id);
        $this->assertNull($pending->fresh()->created_patient_id);
        $this->assertSame(1, Patient::count());
        $this->assertSame($patient->id, Patient::query()->firstOrFail()->id);
    }

    public function test_unique_patient_email_match_links_only_after_otp(): void
    {
        $patient = $this->makePatient(['email' => 'matched@example.test', 'phone' => '0911111111']);
        $pending = $this->createPending('MATCHED@example.test', '0999999999');
        $this->markOtpVerified($pending);

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertTrue($result->success);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $result->status);
        $this->assertSame($patient->id, $pending->fresh()->matched_patient_id);
        $this->assertNull($pending->fresh()->created_patient_id);
        $this->assertSame(1, Patient::count());
    }

    public function test_unique_related_user_email_can_match_patient_without_patient_email(): void
    {
        $user = User::factory()->create(['email' => 'related-email@example.test']);
        $patient = $this->makePatient(['email' => null, 'user_id' => $user->id]);
        $pending = $this->createPending('related-email@example.test');
        $this->markOtpVerified($pending);

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $result->status);
        $this->assertSame($patient->id, $pending->fresh()->matched_patient_id);
        $this->assertSame(1, Patient::count());
    }

    public function test_no_email_match_creates_guest_patient_once_after_otp(): void
    {
        $pending = $this->createPending('new-guest@example.test', '0912222222');
        $this->markOtpVerified($pending);

        $first = $this->matching->evaluatePending($pending->id);
        $createdPatientId = $pending->fresh()->created_patient_id;
        $second = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_NONE, $first->status);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_NONE, $second->status);
        $this->assertNotNull($createdPatientId);
        $this->assertSame($createdPatientId, $pending->fresh()->created_patient_id);
        $this->assertNull($pending->fresh()->matched_patient_id);
        $this->assertSame(1, Patient::count());
        $this->assertDatabaseHas('patients', [
            'id' => $createdPatientId,
            'email' => 'new-guest@example.test',
            'phone' => '0912222222',
            'user_id' => null,
        ]);
    }

    public function test_multiple_patient_email_matches_require_manual_review(): void
    {
        $this->makePatient(['email' => 'duplicate@example.test']);
        $this->makePatient(['email' => 'duplicate@example.test']);
        $pending = $this->createPending('duplicate@example.test');
        $this->markOtpVerified($pending);

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW, $result->status);
        $this->assertTrue($pending->fresh()->manual_verification_required);
        $this->assertNull($pending->fresh()->matched_patient_id);
        $this->assertNull($pending->fresh()->created_patient_id);
        $this->assertSame(2, Patient::count());
    }

    public function test_patient_and_related_user_email_conflict_requires_manual_review(): void
    {
        $user = User::factory()->create(['email' => 'guest-email@example.test']);
        $this->makePatient(['email' => 'different-email@example.test', 'user_id' => $user->id]);
        $pending = $this->createPending('guest-email@example.test');
        $this->markOtpVerified($pending);

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW, $result->status);
        $this->assertTrue($pending->fresh()->manual_verification_required);
        $this->assertNull($pending->fresh()->matched_patient_id);
        $this->assertNull($pending->fresh()->created_patient_id);
        $this->assertSame(1, Patient::count());
    }

    public function test_phone_only_match_is_ignored_and_does_not_link_existing_patient(): void
    {
        $patient = $this->makePatient(['email' => 'other@example.test', 'phone' => '0913333333']);
        $pending = $this->createPending('phone-not-identity@example.test', '0913333333');
        $this->markOtpVerified($pending);

        $this->matching->evaluatePending($pending->id);

        $this->assertNull($pending->fresh()->matched_patient_id);
        $this->assertNotSame($patient->id, $pending->fresh()->created_patient_id);
        $this->assertSame(2, Patient::count());
    }

    private function createPending(string $email, ?string $phone = null): GuestAppointmentPendingBooking
    {
        $sequence = ++$this->sequence;
        $result = $this->otpService->createPending([
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-15',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'reason' => 'Focused identity matching test',
            'full_name' => 'Guest Identity Patient '.$sequence,
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
            'phone' => $phone,
            'email' => $email,
            'idempotency_key' => str_pad((string) $sequence, 64, '0', STR_PAD_LEFT),
        ], $this->sessionHash);

        $this->assertTrue($result->success);
        $this->assertNotNull($result->pending);

        return $result->pending;
    }

    private function makePatient(array $attributes = []): Patient
    {
        $sequence = ++$this->sequence;

        return Patient::create(array_merge([
            'patient_code' => 'PAT-IDENTITY-'.$sequence,
            'full_name' => 'Existing Identity Patient '.$sequence,
        ], $attributes));
    }

    private function markOtpVerified(GuestAppointmentPendingBooking $pending): void
    {
        $pending->forceFill(['otp_verified_at' => now()])->save();
    }
}
