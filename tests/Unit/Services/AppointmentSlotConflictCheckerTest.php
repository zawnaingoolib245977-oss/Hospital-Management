<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Services\Appointment\AppointmentSlotConflictChecker;
use App\Services\Appointment\AppointmentSlotConflictResult;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use InvalidArgumentException;
use Tests\TestCase;

class AppointmentSlotConflictCheckerTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-01-05';

    private const START = '10:00';

    private const END = '10:30';

    private AppointmentSlotConflictChecker $checker;

    /** @var array<string, MasterDataItem> */
    private array $statuses = [];

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config(['hospital.timezone' => 'Asia/Yangon']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-01 10:00:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-01-01 10:00:00', 'Asia/Yangon'));

        $this->checker = new AppointmentSlotConflictChecker;

        $category = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status',
            'sort_order' => 9,
            'is_active' => true,
        ]);

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            $this->statuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $category->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();
        parent::tearDown();
    }

    // -----------------------------------------------------------------
    // Doctor conflicts
    // -----------------------------------------------------------------

    public function test_same_doctor_overlapping_appointment_conflicts(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($doctor, $patient, '09:45:00', '10:15:00', 'pending');

        $this->assertConflict(
            $this->check($doctor, null),
            'doctor_conflict'
        );
    }

    public function test_same_doctor_non_overlapping_appointment_does_not_conflict(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($doctor, $patient, '10:30:00', '11:00:00', 'pending');

        $this->assertClear($this->check($doctor, null));
    }

    public function test_pending_appointment_blocks(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', 'pending');

        $this->assertConflict($this->check($doctor, null), 'doctor_conflict');
    }

    public function test_pending_appointment_past_its_24_hour_request_cutoff_does_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $appointment = $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', 'pending');
        $appointment->forceFill(['created_at' => CarbonImmutable::parse('2025-12-31 09:59:59', 'Asia/Yangon')])->save();

        $this->assertClear($this->check($doctor, null));
    }

    public function test_pending_appointment_past_its_scheduled_end_does_not_block_before_24_hours(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-01-05 10:00:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-01-05 10:00:00', 'Asia/Yangon'));

        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $appointment = $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', 'pending');

        $this->assertTrue($appointment->created_at->diffInHours(now()) < 24);
        $this->assertClear($this->check($doctor, null));
    }

    public function test_confirmed_appointment_blocks(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', 'confirmed');

        $this->assertConflict($this->check($doctor, null), 'doctor_conflict');
    }

    public function test_rejected_cancelled_completed_and_no_show_appointments_do_not_block(): void
    {
        foreach (['rejected', 'cancelled', 'completed', 'no_show'] as $statusKey) {
            $doctor = $this->makeDoctor();
            $patient = $this->makePatient();

            $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', $statusKey);

            $this->assertClear($this->check($doctor, $patient->id));
        }
    }

    public function test_legacy_appointment_without_booking_channel_blocks(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $appointment = $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', 'pending', null);

        $this->assertNull($appointment->fresh()->booking_channel);
        $this->assertConflict($this->check($doctor, null), 'doctor_conflict');
    }

    public function test_excluded_appointment_id_is_ignored(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $appointment = $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', 'pending');

        $this->assertClear($this->check($doctor, null, $appointment->id));
    }

    // -----------------------------------------------------------------
    // Patient conflicts
    // -----------------------------------------------------------------

    public function test_patient_overlapping_appointment_with_another_doctor_conflicts(): void
    {
        $doctor = $this->makeDoctor();
        $otherDoctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($otherDoctor, $patient, '10:00:00', '10:30:00', 'confirmed');

        $this->assertConflict(
            $this->check($doctor, $patient->id),
            'patient_conflict'
        );
    }

    public function test_patient_non_overlapping_appointment_with_another_doctor_does_not_conflict(): void
    {
        $doctor = $this->makeDoctor();
        $otherDoctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($otherDoctor, $patient, '08:00:00', '09:00:00', 'confirmed');

        $this->assertClear($this->check($doctor, $patient->id));
    }

    public function test_no_patient_id_skips_patient_conflict_checking(): void
    {
        $doctor = $this->makeDoctor();
        $otherDoctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($otherDoctor, $patient, '10:00:00', '10:30:00', 'confirmed');

        // No doctor conflict and no patient ID supplied, so the request clears.
        $this->assertClear($this->check($doctor, null));
    }

    // -----------------------------------------------------------------
    // Guest pending holds
    // -----------------------------------------------------------------

    public function test_active_guest_pending_hold_blocks(): void
    {
        $doctor = $this->makeDoctor();

        $this->makeGuestHold($doctor, '10:00:00', '10:30:00', CarbonImmutable::now()->addMinutes(10));

        $this->assertConflict($this->check($doctor, null), 'doctor_conflict');
    }

    public function test_excluded_guest_pending_hold_does_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $hold = $this->makeGuestHold($doctor, '10:00:00', '10:30:00', CarbonImmutable::now()->addMinutes(10));

        $this->assertConflict($this->check($doctor, null), 'doctor_conflict');
        $this->assertClear(
            $this->check(
                $doctor,
                null,
                null,
                self::DATE,
                self::START,
                self::END,
                $hold->id
            )
        );
    }

    public function test_expired_guest_hold_does_not_block(): void
    {
        $doctor = $this->makeDoctor();

        $hold = $this->makeGuestHold($doctor, '10:00:00', '10:30:00', CarbonImmutable::now()->addDays(5));
        $hold->forceFill(['created_at' => now()->subHours(24)])->save();

        $this->assertClear($this->check($doctor, null));
    }

    public function test_guest_hold_created_more_than_24_hours_ago_does_not_block(): void
    {
        $doctor = $this->makeDoctor();

        $hold = $this->makeGuestHold($doctor, '10:00:00', '10:30:00', CarbonImmutable::now()->addDays(10));
        $hold->forceFill(['created_at' => now()->subHours(24)->subSecond()])->save();

        $this->assertClear($this->check($doctor, null));
    }

    public function test_unverified_guest_request_blocks_until_its_reservation_expires(): void
    {
        $doctor = $this->makeDoctor();
        $hold = $this->makeGuestHold($doctor, '10:00:00', '10:30:00', CarbonImmutable::now()->addMinutes(10));
        $hold->forceFill(['otp_verified_at' => null])->save();

        $this->assertConflict($this->check($doctor, null), 'doctor_conflict');
    }

    public function test_rejected_guest_request_does_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $hold = $this->makeGuestHold($doctor, '10:00:00', '10:30:00', CarbonImmutable::now()->addMinutes(10));
        $hold->forceFill(['review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED])->save();

        $this->assertClear($this->check($doctor, null));
    }

    public function test_consumed_guest_hold_does_not_block(): void
    {
        $doctor = $this->makeDoctor();

        $this->makeGuestHold(
            $doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now()->addMinutes(10),
            CarbonImmutable::now()
        );

        $this->assertClear($this->check($doctor, null));
    }

    public function test_guest_hold_linked_to_an_appointment_does_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        // Use a non-blocking appointment so only the hold linkage is exercised.
        $appointment = $this->makeAppointment($doctor, $patient, '10:00:00', '10:30:00', 'cancelled');

        $this->makeGuestHold(
            $doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now()->addMinutes(10),
            null,
            $appointment->id
        );

        $this->assertClear($this->check($doctor, null));
    }

    // -----------------------------------------------------------------
    // Half-open boundary behaviour
    // -----------------------------------------------------------------

    public function test_appointment_ending_exactly_at_requested_start_does_not_conflict(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($doctor, $patient, '09:30:00', '10:00:00', 'pending');

        $this->assertClear($this->check($doctor, null));
    }

    public function test_appointment_starting_exactly_at_requested_end_does_not_conflict(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();

        $this->makeAppointment($doctor, $patient, '10:30:00', '11:00:00', 'pending');

        $this->assertClear($this->check($doctor, null));
    }

    // -----------------------------------------------------------------
    // Input validation and result object
    // -----------------------------------------------------------------

    public function test_invalid_time_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, null, null, self::DATE, '25:00', '09:30');
    }

    public function test_start_equal_to_end_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, null, null, self::DATE, '10:00', '10:00');
    }

    public function test_start_after_end_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, null, null, self::DATE, '10:30', '10:00');
    }

    public function test_result_object_factories_expose_stable_values(): void
    {
        $clear = AppointmentSlotConflictResult::clear();

        $this->assertFalse($clear->hasConflict);
        $this->assertNull($clear->reasonCode);
        $this->assertNull($clear->message);

        $conflict = AppointmentSlotConflictResult::conflict('doctor_conflict', 'Busy.');

        $this->assertTrue($conflict->hasConflict);
        $this->assertSame('doctor_conflict', $conflict->reasonCode);
        $this->assertSame('Busy.', $conflict->message);
    }

    // -----------------------------------------------------------------
    // Fixtures
    // -----------------------------------------------------------------

    private function check(
        DoctorProfile $doctor,
        ?int $patientId = null,
        ?int $excludeAppointmentId = null,
        string $date = self::DATE,
        string $start = self::START,
        string $end = self::END,
        ?int $excludeGuestPendingBookingId = null
    ): AppointmentSlotConflictResult {
        return $this->checker->check(
            $doctor,
            CarbonImmutable::parse($date),
            $start,
            $end,
            $patientId,
            $excludeAppointmentId,
            $excludeGuestPendingBookingId
        );
    }

    private function assertConflict(AppointmentSlotConflictResult $result, string $reasonCode): void
    {
        $this->assertTrue($result->hasConflict);
        $this->assertSame($reasonCode, $result->reasonCode);
        $this->assertNotNull($result->message);
    }

    private function assertClear(AppointmentSlotConflictResult $result): void
    {
        $this->assertFalse($result->hasConflict);
        $this->assertNull($result->reasonCode);
        $this->assertNull($result->message);
    }

    private function nextSequence(): int
    {
        return ++$this->sequence;
    }

    private function makeDoctor(): DoctorProfile
    {
        $sequence = $this->nextSequence();

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Doctor '.$sequence,
            'employee_code' => 'EMP-'.$sequence,
            'department_id' => null,
            'employment_status_option_id' => null,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.$sequence,
            'consultation_fee' => 0,
        ]);
    }

    private function makePatient(): Patient
    {
        $sequence = $this->nextSequence();

        return Patient::create([
            'patient_code' => 'PAT-'.$sequence,
            'full_name' => 'Patient '.$sequence,
        ]);
    }

    private function makeAppointment(
        DoctorProfile $doctor,
        Patient $patient,
        string $start,
        string $end,
        string $statusKey,
        ?string $bookingChannel = 'staff',
        string $date = self::DATE
    ): Appointment {
        $sequence = $this->nextSequence();

        return Appointment::create([
            'appointment_code' => 'APT-'.$sequence,
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'status_option_id' => $this->statuses[$statusKey]->id,
            'booking_channel' => $bookingChannel,
        ]);
    }

    private function makeGuestHold(
        DoctorProfile $doctor,
        string $start,
        string $end,
        CarbonInterface $expiresAt,
        ?CarbonInterface $consumedAt = null,
        ?int $appointmentId = null,
        string $date = self::DATE
    ): GuestAppointmentPendingBooking {
        $sequence = $this->nextSequence();

        return GuestAppointmentPendingBooking::create([
            'idempotency_key' => hash('sha256', 'idem-'.$sequence),
            'public_token_hash' => hash('sha256', 'token-'.$sequence),
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'submitted_full_name' => 'Guest '.$sequence,
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'otp_verified_at' => now(),
            'expires_at' => $expiresAt,
            'consumed_at' => $consumedAt,
            'appointment_id' => $appointmentId,
        ]);
    }
}
