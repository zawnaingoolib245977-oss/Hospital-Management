<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\Patient;
use App\Models\Staff;
use App\Services\Appointment\GuestAppointmentOtpService;
use App\Services\Appointment\PatientIdentityMatchingService;
use App\Support\PatientContactNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientIdentityMatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private PatientIdentityMatchingService $matching;

    private GuestAppointmentOtpService $otpService;

    private DoctorProfile $doctor;

    private string $sessionHash;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->matching = app(PatientIdentityMatchingService::class);
        $this->otpService = app(GuestAppointmentOtpService::class);
        $this->sessionHash = $this->otpService->sessionBindingHash('identity-test-session');

        $staff = Staff::create([
            'employee_code' => 'DOC-IDENTITY-MATCH',
            'full_name' => 'Identity Match Doctor',
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-IDENTITY-MATCH',
        ]);
    }

    public function test_exact_phone_and_email_match_is_matched_without_auto_verifying(): void
    {
        $patient = $this->makePatient([
            'phone' => '+95 912 345 678',
            'email' => 'John.Doe@Example.test',
        ]);

        [$pending] = $this->createPending('+95 912 345 678', 'john.doe@example.test');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertTrue($result->success);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $result->status);
        $this->assertSame([$patient->id], $result->candidatePatientIds);
        $this->assertNull($result->matchedPatientId);
        $this->assertFalse($result->manualVerificationRequired);

        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $pending->match_status);
        $this->assertNull($pending->matched_patient_id);
        $this->assertFalse($pending->manual_verification_required);
        $this->assertNull($pending->otp_verified_at);
    }

    public function test_exact_email_match_without_phone_is_matched(): void
    {
        $patient = $this->makePatient(['email' => 'email-only@example.test']);

        [$pending] = $this->createPending(null, 'email-only@example.test');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $result->status);
        $this->assertSame([$patient->id], $result->candidatePatientIds);
        $this->assertNull($result->matchedPatientId);
    }

    public function test_no_match_returns_none_and_cannot_be_verified(): void
    {
        [$pending, $token] = $this->createPending('09123456789', 'no-match@example.test');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_NONE, $result->status);
        $this->assertSame([], $result->candidatePatientIds);
        $this->assertFalse($result->manualVerificationRequired);

        $this->markOtpVerified($pending);

        $verification = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            999999,
        );

        $this->assertFalse($verification->success);
        $this->assertSame('no_matching_patient', $verification->reasonCode);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_NONE, $pending->refresh()->match_status);
        $this->assertNull($pending->matched_patient_id);
    }

    public function test_multiple_candidates_are_ambiguous_and_require_manual_verification(): void
    {
        $first = $this->makePatient(['phone' => '09111111111', 'email' => 'first@example.test']);
        $second = $this->makePatient(['phone' => '09111111111', 'email' => 'second@example.test']);

        [$pending, $token] = $this->createPending('09111111111', null);

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS, $result->status);
        $this->assertSame([$first->id, $second->id], $result->candidatePatientIds);
        $this->assertTrue($result->manualVerificationRequired);

        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS, $pending->match_status);
        $this->assertTrue($pending->manual_verification_required);
        $this->assertNull($pending->matched_patient_id);

        $this->markOtpVerified($pending);

        $verification = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            $first->id,
        );

        $this->assertFalse($verification->success);
        $this->assertSame('manual_verification_required', $verification->reasonCode);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_AMBIGUOUS, $pending->refresh()->match_status);
        $this->assertNull($pending->matched_patient_id);
    }

    public function test_conflicting_phone_and_email_matches_require_manual_review(): void
    {
        $phonePatient = $this->makePatient([
            'phone' => '09111111111',
            'email' => 'phone@example.test',
        ]);
        $emailPatient = $this->makePatient([
            'phone' => '09222222222',
            'email' => 'email@example.test',
        ]);

        [$pending, $token] = $this->createPending('09111111111', 'email@example.test');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW, $result->status);
        $this->assertSame([$phonePatient->id, $emailPatient->id], $result->candidatePatientIds);
        $this->assertTrue($result->manualVerificationRequired);

        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW, $pending->match_status);
        $this->assertTrue($pending->manual_verification_required);
        $this->assertNull($pending->matched_patient_id);

        $this->markOtpVerified($pending);

        $verification = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            $phonePatient->id,
        );

        $this->assertFalse($verification->success);
        $this->assertSame('manual_verification_required', $verification->reasonCode);
        $this->assertNull($pending->refresh()->matched_patient_id);
    }

    public function test_single_candidate_with_conflicting_other_contact_requires_manual_review(): void
    {
        $patient = $this->makePatient([
            'phone' => '09111111111',
            'email' => 'old-email@example.test',
        ]);

        [$pending] = $this->createPending('09111111111', 'new-email@example.test');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW, $result->status);
        $this->assertSame([$patient->id], $result->candidatePatientIds);
        $this->assertTrue($result->manualVerificationRequired);
        $this->assertNull($pending->refresh()->matched_patient_id);
    }

    public function test_normalization_matches_formatting_and_case_differences(): void
    {
        $patient = $this->makePatient([
            'phone' => '(+95) 912-345-678',
            'email' => '  MiXeD.Case@Example.TEST ',
        ]);

        [$pending] = $this->createPending('+95 912 345 678', 'mixed.case@example.test');

        $this->assertSame('95912345678', PatientContactNormalizer::phone('(+95) 912-345-678'));
        $this->assertSame('mixed.case@example.test', PatientContactNormalizer::email('  MiXeD.Case@Example.TEST '));

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $result->status);
        $this->assertSame([$patient->id], $result->candidatePatientIds);
    }

    public function test_name_only_match_is_never_used(): void
    {
        $this->makePatient([
            'full_name' => 'Same Person Name',
            'phone' => null,
            'email' => null,
        ]);

        [$pending] = $this->createPending('09123456789', null, 'Same Person Name');

        $result = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_NONE, $result->status);
        $this->assertSame([], $result->candidatePatientIds);
    }

    public function test_unverified_otp_cannot_verify_identity(): void
    {
        $patient = $this->makePatient([
            'phone' => '09123456789',
            'email' => 'unverified@example.test',
        ]);

        [$pending, $token] = $this->createPending('09123456789', 'unverified@example.test');

        $this->matching->evaluatePending($pending->id);

        $verification = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            $patient->id,
        );

        $this->assertFalse($verification->success);
        $this->assertSame('otp_not_verified', $verification->reasonCode);

        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $pending->match_status);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->otp_verified_at);
    }

    public function test_verified_otp_still_requires_explicit_patient_confirmation(): void
    {
        $patient = $this->makePatient([
            'phone' => '09123456789',
            'email' => 'confirm@example.test',
        ]);

        [$pending, $token] = $this->createPending('09123456789', 'confirm@example.test');

        $this->matching->evaluatePending($pending->id);
        $this->markOtpVerified($pending);

        $withoutSelection = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
        );

        $this->assertFalse($withoutSelection->success);
        $this->assertSame('patient_confirmation_required', $withoutSelection->reasonCode);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $pending->refresh()->match_status);
        $this->assertNull($pending->matched_patient_id);

        $wrongSelection = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            $patient->id + 1,
        );

        $this->assertFalse($wrongSelection->success);
        $this->assertSame('patient_not_candidate', $wrongSelection->reasonCode);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $pending->refresh()->match_status);
        $this->assertNull($pending->matched_patient_id);

        $verified = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            $patient->id,
        );

        $this->assertTrue($verified->success);
        $this->assertSame('identity_verified', $verified->reasonCode);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $verified->status);
        $this->assertSame($patient->id, $verified->matchedPatientId);

        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $pending->match_status);
        $this->assertSame($patient->id, $pending->matched_patient_id);
        $this->assertFalse($pending->manual_verification_required);
    }

    public function test_token_and_session_binding_mismatch_is_rejected(): void
    {
        $patient = $this->makePatient([
            'phone' => '09123456789',
            'email' => 'binding@example.test',
        ]);

        [$pending, $token] = $this->createPending('09123456789', 'binding@example.test');

        $this->matching->evaluatePending($pending->id);
        $this->markOtpVerified($pending);

        $wrongToken = str_repeat('a', 64);
        if ($wrongToken === $token) {
            $wrongToken = str_repeat('b', 64);
        }

        $wrongTokenResult = $this->matching->verifyIdentity(
            $pending->id,
            $wrongToken,
            $this->sessionHash,
            $patient->id,
        );

        $this->assertFalse($wrongTokenResult->success);
        $this->assertSame('token_session_mismatch', $wrongTokenResult->reasonCode);

        $wrongSessionResult = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            str_repeat('c', 64),
            $patient->id,
        );

        $this->assertFalse($wrongSessionResult->success);
        $this->assertSame('token_session_mismatch', $wrongSessionResult->reasonCode);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_MATCHED, $pending->refresh()->match_status);
        $this->assertNull($pending->matched_patient_id);
    }

    public function test_matching_and_verification_do_not_create_patients_or_appointments(): void
    {
        $patient = $this->makePatient([
            'phone' => '09123456789',
            'email' => 'no-side-effects@example.test',
        ]);

        [$pending, $token] = $this->createPending('09123456789', 'no-side-effects@example.test');

        $patientCount = Patient::count();
        $appointmentCount = Appointment::count();

        $this->matching->evaluatePending($pending->id);
        $this->markOtpVerified($pending);

        $result = $this->matching->verifyIdentity(
            $pending->id,
            $token,
            $this->sessionHash,
            $patient->id,
        );

        $this->assertTrue($result->success);
        $this->assertSame($patientCount, Patient::count());
        $this->assertSame($appointmentCount, Appointment::count());

        $reEvaluation = $this->matching->evaluatePending($pending->id);

        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $reEvaluation->status);
        $this->assertSame($patient->id, $reEvaluation->matchedPatientId);
        $this->assertSame($patient->id, $pending->refresh()->matched_patient_id);
    }

    /**
     * @return array{0: GuestAppointmentPendingBooking, 1: string}
     */
    private function createPending(
        ?string $phone,
        ?string $email,
        string $fullName = 'Guest Identity Patient',
    ): array {
        $result = $this->otpService->createPending([
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-15',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'reason' => 'Focused identity matching test',
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'idempotency_key' => str_pad((string) ++$this->sequence, 64, '0', STR_PAD_LEFT),
        ], $this->sessionHash);

        $this->assertTrue($result->success);
        $this->assertNotNull($result->pending);
        $this->assertNotNull($result->publicToken);

        return [$result->pending, (string) $result->publicToken];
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
