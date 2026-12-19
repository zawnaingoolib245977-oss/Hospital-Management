<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\DoctorScheduleBreak;
use App\Models\DoctorUnavailability;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\HospitalHoliday;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Services\Appointment\AppointmentAvailabilityService;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use InvalidArgumentException;
use Tests\TestCase;

class AppointmentAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-01-05';

    private const TUESDAY = '2026-01-06';

    private AppointmentAvailabilityService $service;

    private MasterDataItem $activeStatus;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->activeStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status',
            'sort_order' => 2,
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

        $this->service = new AppointmentAvailabilityService;
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 1, 5, 7, 0, 0, 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 1, 5, 7, 0, 0, 'Asia/Yangon'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();
        parent::tearDown();
    }

    public function test_available_dates_follow_active_weekdays_and_range_boundaries(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');
        $this->makeSchedule($doctor, 2, '09:00:00', '10:00:00');

        $dates = $this->service->availableDates(
            $doctor,
            CarbonImmutable::parse('2026-01-05'),
            CarbonImmutable::parse('2026-01-07'),
        );

        $this->assertSame(['2026-01-05', '2026-01-06'], $dates);
    }

    public function test_available_dates_reject_reversed_range(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->service->availableDates(
            $doctor,
            CarbonImmutable::parse('2026-01-07'),
            CarbonImmutable::parse('2026-01-05'),
        );
    }

    public function test_ineligible_doctor_and_holiday_have_no_dates_or_slots(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');

        $inactiveStatus = MasterDataItem::create([
            'master_data_category_id' => $this->activeStatus->master_data_category_id,
            'key' => 'inactive',
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $doctor->staff->update(['employment_status_option_id' => $inactiveStatus->id]);

        $this->assertSame([], $this->service->availableDates(
            $doctor,
            CarbonImmutable::parse(self::MONDAY),
            CarbonImmutable::parse(self::MONDAY),
        ));
        $this->assertSame([], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));

        $eligibleDoctor = $this->makeDoctor();
        $this->makeSchedule($eligibleDoctor, 1, '09:00:00', '10:00:00');
        HospitalHoliday::create([
            'holiday_date' => self::MONDAY,
            'name' => 'Test Holiday',
            'is_active' => true,
        ]);

        $this->assertSame([], $this->service->availableDates(
            $eligibleDoctor,
            CarbonImmutable::parse(self::MONDAY),
            CarbonImmutable::parse(self::MONDAY),
        ));
    }

    public function test_slots_respect_boundaries_alignment_and_breaks(): void
    {
        $doctor = $this->makeDoctor();
        $schedule = $this->makeSchedule($doctor, 1, '09:00:00', '10:30:00', 30);
        $this->makeBreak($schedule, '09:30:00', '10:00:00');

        $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY));

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
            ['start_time' => '10:00:00', 'end_time' => '10:30:00'],
        ], $slots);
    }

    public function test_available_slots_use_override_on_selected_date_and_weekly_schedule_elsewhere(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00', 30);
        $this->makeSchedule($doctor, 2, '09:00:00', '10:00:00', 30);
        DoctorScheduleOverride::create([
            'doctor_profile_id' => $doctor->id,
            'date' => self::MONDAY,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'slot_duration_minutes' => 30,
        ]);

        $this->assertSame([
            ['start_time' => '13:00:00', 'end_time' => '13:30:00'],
            ['start_time' => '13:30:00', 'end_time' => '14:00:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));
        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
            ['start_time' => '09:30:00', 'end_time' => '10:00:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::TUESDAY)));
    }

    public function test_multiple_weekdays_generate_independent_slots_and_unselected_days_remain_closed(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00', 30);
        $this->makeSchedule($doctor, 2, '13:00:00', '14:00:00', 30);

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
            ['start_time' => '09:30:00', 'end_time' => '10:00:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));
        $this->assertSame([
            ['start_time' => '13:00:00', 'end_time' => '13:30:00'],
            ['start_time' => '13:30:00', 'end_time' => '14:00:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::TUESDAY)));
        $this->assertSame([], $this->service->availableSlots($doctor, CarbonImmutable::parse('2026-01-11')));
    }

    public function test_slots_respect_doctor_unavailability(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00', 30);
        DoctorUnavailability::create([
            'doctor_profile_id' => $doctor->id,
            'start_datetime' => self::MONDAY.' 09:30:00',
            'end_datetime' => self::MONDAY.' 10:00:00',
            'reason' => 'Unavailable',
            'is_active' => true,
        ]);

        $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY));

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
        ], $slots);
    }

    public function test_pending_and_confirmed_appointments_block_slots(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00', 30);

        foreach (['pending', 'confirmed'] as $statusKey) {
            $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', $statusKey);

            $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY));

            $this->assertNotContains(
                ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
                $slots,
            );

            Appointment::query()->delete();
        }
    }

    public function test_overdue_pending_appointment_slot_is_available_before_expiration_scheduler_runs(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeSchedule($doctor, 1, '09:00:00', '09:30:00', 30);
        $appointment = $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', 'pending');
        $appointment->forceFill([
            'created_at' => CarbonImmutable::parse('2026-01-04 06:59:59', 'Asia/Yangon'),
        ])->save();

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));
    }

    public function test_slot_options_include_booked_and_schedule_unavailable_slots_with_status(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $schedule = $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00', 30);
        $this->makeBreak($schedule, '09:30:00', '10:00:00');
        $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', 'confirmed');

        $slots = $this->service->availableSlots(
            $doctor,
            CarbonImmutable::parse(self::MONDAY),
            null,
            null,
            true,
        );

        $this->assertSame([
            [
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'available' => false,
                'status' => 'booked',
                'reason' => 'doctor_conflict',
            ],
            [
                'start_time' => '09:30:00',
                'end_time' => '10:00:00',
                'available' => false,
                'status' => 'unavailable',
                'reason' => 'break',
            ],
        ], $slots);
    }

    public function test_terminal_appointment_statuses_do_not_block_slots(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeSchedule($doctor, 1, '09:00:00', '09:30:00', 30);

        foreach (['cancelled', 'completed', 'no_show'] as $statusKey) {
            $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', $statusKey);
        }

        $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY));

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
        ], $slots);
    }

    public function test_selected_patient_conflict_across_another_doctor_blocks_slot(): void
    {
        $doctor = $this->makeDoctor();
        $otherDoctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeSchedule($doctor, 1, '09:00:00', '09:30:00', 30);
        $this->makeAppointment($otherDoctor, $patient, '09:00:00', '09:30:00', 'confirmed');

        $this->assertSame([], $this->service->availableSlots(
            $doctor,
            CarbonImmutable::parse(self::MONDAY),
            $patient->id,
        ));

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
        ], $this->service->availableSlots(
            $doctor,
            CarbonImmutable::parse(self::MONDAY),
            null,
        ));
    }

    public function test_guest_pending_holds_do_not_block_available_slots(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00', 30);

        $this->makeGuestHold($doctor, '09:00:00', '09:30:00', CarbonImmutable::now()->addHour());

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
            ['start_time' => '09:30:00', 'end_time' => '10:00:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));

        GuestAppointmentPendingBooking::query()->delete();
        $this->makeGuestHold(
            $doctor,
            '09:00:00',
            '09:30:00',
            CarbonImmutable::now()->addHour(),
            CarbonImmutable::parse('2026-01-05 08:00:00'),
        );

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
            ['start_time' => '09:30:00', 'end_time' => '10:00:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));
    }

    public function test_expired_consumed_and_linked_guest_holds_do_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeSchedule($doctor, 1, '09:00:00', '09:30:00', 30);

        $this->makeGuestHold(
            $doctor,
            '09:00:00',
            '09:30:00',
            CarbonImmutable::parse('2026-01-01 12:00:00'),
        );

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));

        GuestAppointmentPendingBooking::query()->delete();
        $appointment = $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', 'cancelled');
        $this->makeGuestHold(
            $doctor,
            '09:00:00',
            '09:30:00',
            CarbonImmutable::now()->addHour(),
            CarbonImmutable::parse('2026-01-05 08:00:00'),
            $appointment->id,
        );

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
        ], $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY)));
    }

    public function test_half_open_slot_boundaries_do_not_conflict(): void
    {
        $doctor = $this->makeDoctor();
        $patient = $this->makePatient();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:30:00', 30);
        $this->makeAppointment($doctor, $patient, '09:00:00', '09:30:00', 'confirmed');

        $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY));

        $this->assertNotContains(['start_time' => '09:00:00', 'end_time' => '09:30:00'], $slots);
        $this->assertContains(['start_time' => '09:30:00', 'end_time' => '10:00:00'], $slots);
    }

    public function test_overlapping_schedules_are_deduplicated_and_sorted(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '11:00:00', 30);
        $this->makeSchedule($doctor, 1, '09:30:00', '10:30:00', 30);

        $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY));

        $this->assertSame([
            ['start_time' => '09:00:00', 'end_time' => '09:30:00'],
            ['start_time' => '09:30:00', 'end_time' => '10:00:00'],
            ['start_time' => '10:00:00', 'end_time' => '10:30:00'],
            ['start_time' => '10:30:00', 'end_time' => '11:00:00'],
        ], $slots);
    }

    public function test_past_slots_are_excluded_and_future_slots_remain_on_today(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 1, 5, 15, 0, 0, 'Asia/Yangon'));

        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '16:30:00', 30);

        $slots = $this->service->availableSlots($doctor, CarbonImmutable::parse(self::MONDAY, 'Asia/Yangon'));

        $this->assertNotContains(['start_time' => '09:00:00', 'end_time' => '09:30:00'], $slots);
        $this->assertNotContains(['start_time' => '15:00:00', 'end_time' => '15:30:00'], $slots);
        $this->assertContains(['start_time' => '15:30:00', 'end_time' => '16:00:00'], $slots);
    }

    public function test_today_is_excluded_when_no_future_slots_remain(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 1, 5, 15, 0, 0, 'Asia/Yangon'));

        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00', 30);

        $dates = $this->service->availableDates(
            $doctor,
            CarbonImmutable::parse(self::MONDAY, 'Asia/Yangon'),
            CarbonImmutable::parse(self::MONDAY, 'Asia/Yangon'),
        );

        $this->assertSame([], $dates);
    }

    private function makeDoctor(): DoctorProfile
    {
        $sequence = ++$this->sequence;

        $department = Department::create([
            'department_code' => 'DEP-'.$sequence,
            'name' => 'Department '.$sequence,
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Doctor '.$sequence,
            'employee_code' => 'EMP-'.$sequence,
            'department_id' => $department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.$sequence,
            'consultation_fee' => 0,
        ]);
    }

    private function makePatient(): Patient
    {
        $sequence = ++$this->sequence;

        return Patient::create([
            'patient_code' => 'PAT-'.$sequence,
            'full_name' => 'Patient '.$sequence,
        ]);
    }

    private function makeSchedule(
        DoctorProfile $doctor,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        int $slotDuration = 30,
    ): DoctorSchedule {
        return DoctorSchedule::create([
            'doctor_profile_id' => $doctor->id,
            'day_of_week' => $dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'slot_duration_minutes' => $slotDuration,
            'is_active' => true,
        ]);
    }

    private function makeBreak(DoctorSchedule $schedule, string $startTime, string $endTime): DoctorScheduleBreak
    {
        return DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => $startTime,
            'break_end_time' => $endTime,
            'label' => 'Break',
        ]);
    }

    private function makeAppointment(
        DoctorProfile $doctor,
        Patient $patient,
        string $start,
        string $end,
        string $statusKey,
    ): Appointment {
        $sequence = ++$this->sequence;

        return Appointment::create([
            'appointment_code' => 'APT-'.$sequence,
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => self::MONDAY,
            'start_time' => $start,
            'end_time' => $end,
            'status_option_id' => $this->appointmentStatuses[$statusKey]->id,
            'booking_channel' => 'staff',
        ]);
    }

    private function makeGuestHold(
        DoctorProfile $doctor,
        string $start,
        string $end,
        CarbonInterface $expiresAt,
        ?CarbonInterface $consumedAt = null,
        ?int $appointmentId = null,
    ): GuestAppointmentPendingBooking {
        $sequence = ++$this->sequence;

        return GuestAppointmentPendingBooking::create([
            'idempotency_key' => hash('sha256', 'idem-'.$sequence),
            'public_token_hash' => hash('sha256', 'token-'.$sequence),
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => self::MONDAY,
            'start_time' => $start,
            'end_time' => $end,
            'submitted_full_name' => 'Guest '.$sequence,
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'expires_at' => $expiresAt,
            'consumed_at' => $consumedAt,
            'appointment_id' => $appointmentId,
        ]);
    }
}
