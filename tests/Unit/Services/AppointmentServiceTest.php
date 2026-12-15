<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Services\Appointment\AppointmentCreationResult;
use App\Services\Appointment\AppointmentService;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Carbon as LaravelCarbon;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class AppointmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-01-05';

    private AppointmentService $service;

    private MasterDataCategory $statusCategory;

    private MasterDataItem $activeStatus;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    private DoctorProfile $doctor;

    private Patient $patient;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AppointmentService;
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 1, 5, 8, 0, 0, 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 1, 5, 8, 0, 0, 'Asia/Yangon'));

        $this->statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->activeStatus = MasterDataItem::create([
            'master_data_category_id' => $this->statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status',
            'sort_order' => 9,
            'is_active' => true,
        ]);

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            $this->appointmentStatuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $this->doctor = $this->makeDoctor();
        $this->patient = $this->makePatient();
    }

    // -----------------------------------------------------------------
    // Successful creation
    // -----------------------------------------------------------------

    public function test_successful_appointment_creation(): void
    {
        $bookedBy = User::factory()->create();

        $result = $this->createAppointment(
            channel: AppointmentService::CHANNEL_RECEPTIONIST,
            bookedBy: $bookedBy,
            reason: 'Fever'
        );

        $this->assertTrue($result->created);
        $this->assertNull($result->reasonCode);
        $this->assertNotNull($result->appointment);

        $appointment = $result->appointment;

        $this->assertSame($this->doctor->id, $appointment->doctor_profile_id);
        $this->assertSame($this->patient->id, $appointment->patient_id);
        $this->assertSame(self::DATE, $appointment->appointment_date->format('Y-m-d'));
        $this->assertSame('10:00:00', $appointment->start_time);
        $this->assertSame('10:30:00', $appointment->end_time);
        $this->assertSame('Fever', $appointment->reason);
        $this->assertSame(AppointmentService::CHANNEL_RECEPTIONIST, $appointment->booking_channel);
        $this->assertSame($bookedBy->id, (int) $appointment->created_by);
        $this->assertSame($this->appointmentStatuses['pending']->id, $appointment->status_option_id);
    }

    public function test_initial_status_is_pending(): void
    {
        $result = $this->createAppointment();

        $this->assertTrue($result->created);

        $appointment = $result->appointment->fresh();

        $this->assertSame('pending', $appointment->statusOption->key);
        $this->assertSame(
            $this->appointmentStatuses['pending']->id,
            $appointment->status_option_id
        );
    }

    public function test_initial_status_history_is_created_correctly(): void
    {
        $bookedBy = User::factory()->create();

        $result = $this->createAppointment(bookedBy: $bookedBy, reason: 'Checkup');

        $this->assertTrue($result->created);

        $histories = AppointmentStatusHistory::query()
            ->where('appointment_id', $result->appointment->id)
            ->get();

        $this->assertCount(1, $histories);

        $history = $histories->first();

        $this->assertSame(AppointmentService::ACTION_CREATED, $history->action);
        $this->assertNull($history->from_status_option_id);
        $this->assertSame(
            $this->appointmentStatuses['pending']->id,
            $history->to_status_option_id
        );
        $this->assertSame($bookedBy->id, $history->changed_by_user_id);
        $this->assertNotNull($history->changed_at);
    }

    public function test_appointment_and_status_history_are_created_atomically(): void
    {
        $result = $this->createAppointment();

        $this->assertTrue($result->created);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('appointment_status_histories', 1);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $result->appointment->id,
            'action' => AppointmentService::ACTION_CREATED,
        ]);
    }

    public function test_booking_channel_is_stored_for_each_channel(): void
    {
        $slots = [
            [AppointmentService::CHANNEL_GUEST, '09:00', '09:30'],
            [AppointmentService::CHANNEL_PATIENT, '09:30', '10:00'],
            [AppointmentService::CHANNEL_RECEPTIONIST, '10:00', '10:30'],
        ];

        foreach ($slots as [$channel, $start, $end]) {
            $result = $this->createAppointment(channel: $channel, start: $start, end: $end);

            $this->assertTrue($result->created, "Channel [{$channel}] should create an appointment.");
            $this->assertSame($channel, $result->appointment->fresh()->booking_channel);
        }
    }

    // -----------------------------------------------------------------
    // Business rejections
    // -----------------------------------------------------------------

    public function test_doctor_availability_failure_prevents_creation(): void
    {
        $doctor = $this->makeDoctor(withSchedule: false);

        $result = $this->createAppointment(doctor: $doctor);

        $this->assertFalse($result->created);
        $this->assertSame('doctor_unavailable', $result->reasonCode);
        $this->assertNull($result->appointment);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_doctor_conflict_prevents_creation(): void
    {
        $otherPatient = $this->makePatient();

        $this->makeAppointment($this->doctor, $otherPatient, 'pending');

        $result = $this->createAppointment();

        $this->assertFalse($result->created);
        $this->assertSame('doctor_conflict', $result->reasonCode);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_patient_conflict_prevents_creation(): void
    {
        $otherDoctor = $this->makeDoctor(withSchedule: false);

        $this->makeAppointment($otherDoctor, $this->patient, 'confirmed');

        $result = $this->createAppointment();

        $this->assertFalse($result->created);
        $this->assertSame('patient_conflict', $result->reasonCode);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_guest_pending_request_does_not_prevent_appointment_creation(): void
    {
        $this->makeGuestHold(
            $this->doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now('Asia/Yangon')->addMinutes(10)
        );

        $result = $this->createAppointment();

        $this->assertTrue($result->created);
        $this->assertNull($result->reasonCode);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_patient_row_is_required_and_validated(): void
    {
        $ghostPatient = new Patient([
            'patient_code' => 'TMP-1',
            'full_name' => 'Ghost Patient',
        ]);

        $result = $this->createAppointment(patient: $ghostPatient);

        $this->assertFalse($result->created);
        $this->assertSame('patient_missing', $result->reasonCode);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_doctor_row_is_required_and_validated(): void
    {
        $ghostDoctor = new DoctorProfile([
            'staff_id' => $this->doctor->staff_id,
            'license_number' => 'TMP-LIC',
            'consultation_fee' => 0,
        ]);

        $result = $this->createAppointment(doctor: $ghostDoctor);

        $this->assertFalse($result->created);
        $this->assertSame('doctor_missing', $result->reasonCode);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_past_appointment_is_rejected_without_creating_records(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 1, 5, 15, 0, 0, 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 1, 5, 15, 0, 0, 'Asia/Yangon'));

        $result = $this->createAppointment(start: '09:00', end: '09:30');

        $this->assertFalse($result->created);
        $this->assertSame('past_appointment_time', $result->reasonCode);
        $this->assertSame('The selected appointment time is in the past.', $result->message);
        $this->assertNull($result->appointment);
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    // -----------------------------------------------------------------
    // Guest pending hold integration
    // -----------------------------------------------------------------

    public function test_guest_pending_booking_is_linked_when_its_appointment_is_created(): void
    {
        $hold = $this->makeGuestHold(
            $this->doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now('Asia/Yangon')->addMinutes(10)
        );

        $result = $this->createAppointment(
            channel: AppointmentService::CHANNEL_GUEST,
            pendingBooking: $hold
        );

        $this->assertTrue($result->created);
        $this->assertNull($result->reasonCode);
        $this->assertDatabaseCount('appointments', 1);

        $hold->refresh();

        $this->assertSame($result->appointment->id, $hold->appointment_id);
        $this->assertNotNull($hold->consumed_at);
    }

    public function test_real_appointment_conflict_blocks_another_guest_pending_request(): void
    {
        $ownHold = $this->makeGuestHold(
            $this->doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now('Asia/Yangon')->addMinutes(10)
        );

        $remainingHold = $this->makeGuestHold(
            $this->doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now('Asia/Yangon')->addMinutes(10)
        );

        $result = $this->createAppointment(
            channel: AppointmentService::CHANNEL_GUEST,
            pendingBooking: $ownHold
        );

        $this->assertTrue($result->created);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseHas('guest_appointment_pending_bookings', [
            'id' => $remainingHold->id,
            'appointment_id' => null,
            'consumed_at' => null,
        ]);

        $secondResult = $this->createAppointment(patient: $this->makePatient());
        $this->assertFalse($secondResult->created);
        $this->assertSame('doctor_conflict', $secondResult->reasonCode);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_pending_booking_for_another_slot_is_rejected(): void
    {
        $hold = $this->makeGuestHold(
            $this->doctor,
            '09:00:00',
            '09:30:00',
            CarbonImmutable::now()->addMinutes(10)
        );

        $this->expectException(InvalidArgumentException::class);

        $this->createAppointment(pendingBooking: $hold);
    }

    public function test_expired_pending_booking_is_rejected(): void
    {
        $hold = $this->makeGuestHold(
            $this->doctor,
            '10:00:00',
            '10:30:00',
            CarbonImmutable::now('Asia/Yangon')->subMinute()
        );

        $this->expectException(InvalidArgumentException::class);

        $this->createAppointment(pendingBooking: $hold);
    }

    // -----------------------------------------------------------------
    // Input validation and rollback
    // -----------------------------------------------------------------

    public function test_invalid_time_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createAppointment(start: '25:00', end: '09:30');
    }

    public function test_start_after_end_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createAppointment(start: '10:30', end: '10:00');
    }

    public function test_unsupported_booking_channel_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createAppointment(channel: 'fax');
    }

    public function test_failure_during_status_history_creation_rolls_back_appointment(): void
    {
        $event = 'eloquent.creating: '.AppointmentStatusHistory::class;

        Event::listen($event, function (): void {
            throw new RuntimeException('Simulated status history failure.');
        });

        try {
            $this->createAppointment();
            $this->fail('Expected the simulated status history failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated status history failure.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    // -----------------------------------------------------------------
    // Fixtures
    // -----------------------------------------------------------------

    private function createAppointment(
        ?DoctorProfile $doctor = null,
        ?Patient $patient = null,
        string $start = '10:00',
        string $end = '10:30',
        string $channel = AppointmentService::CHANNEL_RECEPTIONIST,
        ?string $reason = 'Routine checkup',
        ?User $bookedBy = null,
        ?int $excludeAppointmentId = null,
        ?GuestAppointmentPendingBooking $pendingBooking = null,
        string $date = self::DATE
    ): AppointmentCreationResult {
        return $this->service->create(
            $doctor ?? $this->doctor,
            $patient ?? $this->patient,
            CarbonImmutable::parse($date),
            $start,
            $end,
            $channel,
            $reason,
            $bookedBy,
            $excludeAppointmentId,
            $pendingBooking
        );
    }

    private function nextSequence(): int
    {
        return ++$this->sequence;
    }

    private function makeDoctor(bool $withSchedule = true, ?User $user = null): DoctorProfile
    {
        $sequence = $this->nextSequence();

        $department = Department::create([
            'department_code' => 'DEP-'.$sequence,
            'name' => 'Department '.$sequence,
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => $user?->id,
            'full_name' => 'Doctor '.$sequence,
            'employee_code' => 'EMP-'.$sequence,
            'department_id' => $department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.$sequence,
            'consultation_fee' => 0,
        ]);

        if ($withSchedule) {
            $this->makeSchedule($doctor);
        }

        return $doctor;
    }

    private function makeSchedule(
        DoctorProfile $doctor,
        int $dayOfWeek = 1,
        string $startTime = '09:00:00',
        string $endTime = '12:00:00',
        int $slotDuration = 30,
        bool $active = true
    ): DoctorSchedule {
        return DoctorSchedule::create([
            'doctor_profile_id' => $doctor->id,
            'day_of_week' => $dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'slot_duration_minutes' => $slotDuration,
            'is_active' => $active,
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
        string $statusKey,
        string $start = '10:00:00',
        string $end = '10:30:00',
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
            'status_option_id' => $this->appointmentStatuses[$statusKey]->id,
            'booking_channel' => $bookingChannel,
        ]);
    }

    private function makeGuestHold(
        DoctorProfile $doctor,
        string $start,
        string $end,
        CarbonInterface $expiresAt,
        ?CarbonInterface $consumedAt = null,
        ?int $appointmentId = null
    ): GuestAppointmentPendingBooking {
        $sequence = $this->nextSequence();

        return GuestAppointmentPendingBooking::create([
            'idempotency_key' => hash('sha256', 'idem-'.$sequence),
            'public_token_hash' => hash('sha256', 'token-'.$sequence),
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => $start,
            'end_time' => $end,
            'submitted_full_name' => 'Guest '.$sequence,
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'expires_at' => $expiresAt,
            'consumed_at' => $consumedAt,
            'appointment_id' => $appointmentId,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();

        parent::tearDown();
    }
}
