<?php

namespace Tests\Unit\Services;

use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\DoctorScheduleBreak;
use App\Models\DoctorUnavailability;
use App\Models\HospitalHoliday;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Staff;
use App\Models\User;
use App\Services\Appointment\DoctorAvailabilityResult;
use App\Services\Appointment\DoctorAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DoctorAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-01-05';

    private const SUNDAY = '2026-01-04';

    private const TUESDAY = '2026-01-06';

    private DoctorAvailabilityService $service;

    private MasterDataCategory $statusCategory;

    private MasterDataItem $activeStatus;

    private MasterDataItem $inactiveStatus;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DoctorAvailabilityService;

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

        $this->inactiveStatus = MasterDataItem::create([
            'master_data_category_id' => $this->statusCategory->id,
            'key' => 'inactive',
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);
    }

    // -----------------------------------------------------------------
    // Doctor eligibility
    // -----------------------------------------------------------------

    public function test_eligible_doctor_without_linked_user_is_available(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->assertResultAvailable($this->check($doctor));
    }

    public function test_eligible_doctor_with_active_linked_user_is_available(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment($this->activeStatus->id)->id,
                $this->activeStatus->id,
                $this->makeUser(true)->id
            )
        );
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->assertResultAvailable($this->check($doctor));
    }

    public function test_missing_staff_returns_staff_missing(): void
    {
        $doctor = $this->makeDoctor();
        $doctor->setRelation('staff', null);

        $this->assertResultUnavailable($this->check($doctor), 'staff_missing');
    }

    public function test_missing_employment_status_returns_staff_status_missing(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff($this->makeDepartment($this->activeStatus->id)->id, null)
        );

        $this->assertResultUnavailable($this->check($doctor), 'staff_status_missing');
    }

    public function test_inactive_employment_status_key_returns_staff_inactive(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment($this->activeStatus->id)->id,
                $this->inactiveStatus->id
            )
        );

        $this->assertResultUnavailable($this->check($doctor), 'staff_inactive');
    }

    public function test_employment_status_item_flagged_inactive_returns_staff_inactive(): void
    {
        $this->activeStatus->update(['is_active' => false]);

        $doctor = $this->makeDoctor();

        $this->assertResultUnavailable($this->check($doctor), 'staff_inactive');
    }

    public function test_employment_status_from_wrong_category_returns_staff_inactive(): void
    {
        $wrongStatus = $this->makeStatusInAnotherCategory('active');

        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment($this->activeStatus->id)->id,
                $wrongStatus->id
            )
        );

        $this->assertResultUnavailable($this->check($doctor), 'staff_inactive');
    }

    public function test_missing_department_returns_department_missing(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff(null, $this->activeStatus->id)
        );

        $this->assertResultUnavailable($this->check($doctor), 'department_missing');
    }

    public function test_missing_department_status_returns_department_inactive(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment(null)->id,
                $this->activeStatus->id
            )
        );

        $this->assertResultUnavailable($this->check($doctor), 'department_inactive');
    }

    public function test_inactive_department_status_key_returns_department_inactive(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment($this->inactiveStatus->id)->id,
                $this->activeStatus->id
            )
        );

        $this->assertResultUnavailable($this->check($doctor), 'department_inactive');
    }

    public function test_department_status_item_flagged_inactive_returns_department_inactive(): void
    {
        // Employment and department statuses must both use the "status" category
        // with key "active"; the unique(category, key) index prevents persisting a
        // second active item. Simulate an active employment status in memory so
        // only the department status item's is_active flag is exercised.
        $this->activeStatus->update(['is_active' => false]);

        $department = $this->makeDepartment($this->activeStatus->id);
        $staff = $this->makeStaff($department->id, $this->activeStatus->id);
        $doctor = $this->makeDoctor($staff);

        $this->forceActiveEmploymentStatus($doctor->staff);

        $this->assertResultUnavailable($this->check($doctor), 'department_inactive');
    }

    public function test_department_status_from_wrong_category_returns_department_inactive(): void
    {
        $wrongStatus = $this->makeStatusInAnotherCategory('active');

        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment($wrongStatus->id)->id,
                $this->activeStatus->id
            )
        );

        $this->assertResultUnavailable($this->check($doctor), 'department_inactive');
    }

    public function test_inactive_linked_user_returns_user_inactive(): void
    {
        $doctor = $this->makeDoctor(
            $this->makeStaff(
                $this->makeDepartment($this->activeStatus->id)->id,
                $this->activeStatus->id,
                $this->makeUser(false)->id
            )
        );

        $this->assertResultUnavailable($this->check($doctor), 'user_inactive');
    }

    // -----------------------------------------------------------------
    // Hospital holidays
    // -----------------------------------------------------------------

    public function test_active_holiday_returns_holiday(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');
        $this->makeHoliday(self::MONDAY, true);

        $this->assertResultUnavailable($this->check($doctor), 'holiday');
    }

    public function test_inactive_holiday_does_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');
        $this->makeHoliday(self::MONDAY, false);

        $this->assertResultAvailable($this->check($doctor));
    }

    public function test_holiday_is_checked_before_schedule(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeHoliday(self::MONDAY, true);

        $this->assertResultUnavailable($this->check($doctor), 'holiday');
    }

    // -----------------------------------------------------------------
    // Schedules
    // -----------------------------------------------------------------

    public function test_no_schedule_returns_no_schedule(): void
    {
        $doctor = $this->makeDoctor();

        $this->assertResultUnavailable($this->check($doctor), 'no_schedule');
    }

    public function test_inactive_only_schedule_returns_no_schedule(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00', 30, false);

        $this->assertResultUnavailable($this->check($doctor), 'no_schedule');
    }

    public function test_wrong_weekday_returns_no_schedule(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->assertResultUnavailable(
            $this->check($doctor, '09:00', '09:30', self::SUNDAY),
            'no_schedule'
        );
    }

    public function test_sunday_is_mapped_to_zero(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 0, '09:00:00', '12:00:00');

        $this->assertResultAvailable(
            $this->check($doctor, '09:00', '09:30', self::SUNDAY)
        );
    }

    public function test_outside_schedule_returns_outside_schedule(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->assertResultUnavailable(
            $this->check($doctor, '08:30', '09:00'),
            'outside_schedule'
        );

        $this->assertResultUnavailable(
            $this->check($doctor, '11:45', '12:15'),
            'outside_schedule'
        );
    }

    public function test_exact_schedule_boundaries_are_allowed(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');

        $this->assertResultAvailable($this->check($doctor, '09:00', '09:30'));
        $this->assertResultAvailable($this->check($doctor, '09:30', '10:00'));
    }

    public function test_later_schedule_can_make_the_request_available(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');
        $this->makeSchedule($doctor, 1, '10:00:00', '11:00:00');

        $this->assertResultAvailable($this->check($doctor, '10:00', '10:30'));
    }

    public function test_wrong_duration_returns_slot_misaligned(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->assertResultUnavailable(
            $this->check($doctor, '09:00', '10:00'),
            'slot_misaligned'
        );
    }

    public function test_misaligned_start_returns_slot_misaligned(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->assertResultUnavailable(
            $this->check($doctor, '09:15', '09:45'),
            'slot_misaligned'
        );
    }

    public function test_zero_slot_duration_returns_invalid_slot_duration(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00', 0);

        $this->assertResultUnavailable(
            $this->check($doctor),
            'invalid_slot_duration'
        );
    }

    // -----------------------------------------------------------------
    // Breaks
    // -----------------------------------------------------------------

    public function test_break_overlap_returns_break(): void
    {
        $doctor = $this->makeDoctor();
        $schedule = $this->makeSchedule($doctor, 1, '09:00:00', '11:00:00');
        $this->makeBreak($schedule, '09:30:00', '10:00:00');

        $this->assertResultUnavailable(
            $this->check($doctor, '09:30', '10:00'),
            'break'
        );
    }

    public function test_break_boundaries_are_allowed(): void
    {
        $doctor = $this->makeDoctor();
        $schedule = $this->makeSchedule($doctor, 1, '09:00:00', '11:00:00');
        $this->makeBreak($schedule, '09:30:00', '10:00:00');

        // Ends exactly when the break starts.
        $this->assertResultAvailable($this->check($doctor, '09:00', '09:30'));

        // Starts exactly when the break ends.
        $this->assertResultAvailable($this->check($doctor, '10:00', '10:30'));
    }

    public function test_break_from_another_schedule_does_not_block(): void
    {
        $doctor = $this->makeDoctor();
        $first = $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');
        $this->makeBreak($first, '09:00:00', '09:30:00');
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');

        $this->assertResultAvailable($this->check($doctor, '09:00', '09:30'));
    }

    public function test_weekday_breaks_are_scoped_to_their_own_schedule(): void
    {
        $doctor = $this->makeDoctor();
        $monday = $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');
        $tuesday = $this->makeSchedule($doctor, 2, '13:00:00', '14:00:00');
        $this->makeBreak($monday, '09:30:00', '10:00:00');
        $this->makeBreak($tuesday, '13:30:00', '14:00:00');

        $this->assertResultUnavailable($this->check($doctor, '09:30', '10:00', self::MONDAY), 'break');
        $this->assertResultUnavailable($this->check($doctor, '13:30', '14:00', self::TUESDAY), 'break');
        $this->assertResultUnavailable($this->check($doctor, '09:00', '09:30', self::TUESDAY), 'outside_schedule');
    }

    // -----------------------------------------------------------------
    // Doctor unavailability
    // -----------------------------------------------------------------

    public function test_active_unavailability_returns_unavailability(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');
        $this->makeUnavailability($doctor, self::MONDAY.' 09:00:00', self::MONDAY.' 10:00:00');

        $this->assertResultUnavailable(
            $this->check($doctor),
            'unavailability'
        );
    }

    public function test_date_override_takes_priority_only_on_its_date(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '10:00:00');
        $this->makeSchedule($doctor, 2, '09:00:00', '10:00:00');
        DoctorScheduleOverride::create([
            'doctor_profile_id' => $doctor->id,
            'date' => self::MONDAY,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'slot_duration_minutes' => 30,
        ]);

        $this->assertResultAvailable($this->check($doctor, '13:00', '13:30'));
        $this->assertResultUnavailable($this->check($doctor), 'outside_schedule');
        $this->assertResultAvailable($this->check($doctor, '09:00', '09:30', self::TUESDAY));
    }

    public function test_recurring_break_still_blocks_a_matching_date_override_slot(): void
    {
        $doctor = $this->makeDoctor();
        $schedule = $this->makeSchedule($doctor, 1, '13:00:00', '14:00:00');
        $this->makeBreak($schedule, '13:30:00', '14:00:00');
        DoctorScheduleOverride::create([
            'doctor_profile_id' => $doctor->id,
            'date' => self::MONDAY,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'slot_duration_minutes' => 30,
        ]);

        $this->assertResultAvailable($this->check($doctor, '13:00', '13:30'));
        $this->assertResultUnavailable($this->check($doctor, '13:30', '14:00'), 'break');
    }

    public function test_leave_remains_effective_during_a_date_override(): void
    {
        $doctor = $this->makeDoctor();
        DoctorScheduleOverride::create([
            'doctor_profile_id' => $doctor->id,
            'date' => self::MONDAY,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
            'slot_duration_minutes' => 30,
        ]);
        $this->makeUnavailability($doctor, self::MONDAY.' 13:00:00', self::MONDAY.' 14:00:00');

        $this->assertResultUnavailable($this->check($doctor, '13:00', '13:30'), 'unavailability');
    }

    public function test_inactive_unavailability_is_ignored(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');
        $this->makeUnavailability(
            $doctor,
            self::MONDAY.' 09:00:00',
            self::MONDAY.' 10:00:00',
            false
        );

        $this->assertResultAvailable($this->check($doctor));
    }

    public function test_unavailability_boundaries_are_allowed(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');

        $this->makeUnavailability($doctor, self::MONDAY.' 09:00:00', self::MONDAY.' 09:30:00');
        $this->assertResultAvailable($this->check($doctor, '09:30', '10:00'));

        $this->makeUnavailability($doctor, self::MONDAY.' 10:00:00', self::MONDAY.' 10:30:00');
        $this->assertResultAvailable($this->check($doctor, '09:30', '10:00'));
    }

    public function test_unavailability_on_another_date_is_ignored(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');
        $this->makeUnavailability($doctor, self::TUESDAY.' 09:00:00', self::TUESDAY.' 10:00:00');

        $this->assertResultAvailable($this->check($doctor));
    }

    public function test_malformed_unavailability_is_ignored(): void
    {
        $doctor = $this->makeDoctor();
        $this->makeSchedule($doctor, 1, '09:00:00', '12:00:00');
        $this->makeUnavailability($doctor, self::MONDAY.' 10:00:00', self::MONDAY.' 09:00:00');

        $this->assertResultAvailable($this->check($doctor));
    }

    // -----------------------------------------------------------------
    // Input validation and result object
    // -----------------------------------------------------------------

    public function test_invalid_time_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, '25:00', '09:30');
    }

    public function test_non_time_value_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, 'not-a-time', '09:30');
    }

    public function test_start_equal_to_end_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, '09:00', '09:00');
    }

    public function test_start_after_end_is_rejected(): void
    {
        $doctor = $this->makeDoctor();

        $this->expectException(InvalidArgumentException::class);

        $this->check($doctor, '10:00', '09:00');
    }

    public function test_result_object_factories_expose_stable_values(): void
    {
        $available = DoctorAvailabilityResult::available();

        $this->assertTrue($available->available);
        $this->assertNull($available->reasonCode);
        $this->assertNull($available->message);

        $unavailable = DoctorAvailabilityResult::unavailable('holiday', 'Closed.');

        $this->assertFalse($unavailable->available);
        $this->assertSame('holiday', $unavailable->reasonCode);
        $this->assertSame('Closed.', $unavailable->message);
    }

    // -----------------------------------------------------------------
    // Fixtures
    // -----------------------------------------------------------------

    private function check(
        DoctorProfile $doctor,
        string $startTime = '09:00',
        string $endTime = '09:30',
        string $date = self::MONDAY
    ): DoctorAvailabilityResult {
        return $this->service->check(
            $doctor,
            CarbonImmutable::parse($date),
            $startTime,
            $endTime
        );
    }

    private function assertResultAvailable(DoctorAvailabilityResult $result): void
    {
        $this->assertTrue($result->available);
        $this->assertNull($result->reasonCode);
        $this->assertNull($result->message);
    }

    private function assertResultUnavailable(DoctorAvailabilityResult $result, string $reasonCode): void
    {
        $this->assertFalse($result->available);
        $this->assertSame($reasonCode, $result->reasonCode);
        $this->assertNotNull($result->message);
    }

    private function nextSequence(): int
    {
        return ++$this->sequence;
    }

    private function makeUser(bool $active): User
    {
        $sequence = $this->nextSequence();

        return User::create([
            'first_name' => 'Test',
            'last_name' => 'User'.$sequence,
            'email' => "user{$sequence}@example.test",
            'password' => 'password',
            'is_active' => $active,
        ]);
    }

    private function makeDepartment(?int $statusOptionId): Department
    {
        $sequence = $this->nextSequence();

        return Department::create([
            'department_code' => 'DEP-'.$sequence,
            'name' => 'Department '.$sequence,
            'status_option_id' => $statusOptionId,
        ]);
    }

    private function makeStaff(
        ?int $departmentId,
        ?int $employmentStatusOptionId,
        ?int $userId = null
    ): Staff {
        $sequence = $this->nextSequence();

        return Staff::create([
            'user_id' => $userId,
            'full_name' => 'Doctor '.$sequence,
            'employee_code' => 'EMP-'.$sequence,
            'department_id' => $departmentId,
            'employment_status_option_id' => $employmentStatusOptionId,
        ]);
    }

    private function makeDoctor(?Staff $staff = null): DoctorProfile
    {
        if ($staff === null) {
            $staff = $this->makeStaff(
                $this->makeDepartment($this->activeStatus->id)->id,
                $this->activeStatus->id
            );
        }

        $sequence = $this->nextSequence();

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.$sequence,
            'consultation_fee' => 0,
        ]);
    }

    private function makeSchedule(
        DoctorProfile $doctor,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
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

    private function makeBreak(DoctorSchedule $schedule, string $startTime, string $endTime): DoctorScheduleBreak
    {
        return DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => $startTime,
            'break_end_time' => $endTime,
            'label' => 'Break',
        ]);
    }

    private function makeUnavailability(
        DoctorProfile $doctor,
        string $startDateTime,
        string $endDateTime,
        bool $active = true
    ): DoctorUnavailability {
        return DoctorUnavailability::create([
            'doctor_profile_id' => $doctor->id,
            'start_datetime' => $startDateTime,
            'end_datetime' => $endDateTime,
            'reason' => 'Test unavailability',
            'is_active' => $active,
        ]);
    }

    private function makeHoliday(string $date, bool $active): HospitalHoliday
    {
        return HospitalHoliday::create([
            'holiday_date' => $date,
            'name' => 'Test holiday',
            'is_active' => $active,
        ]);
    }

    private function makeStatusInAnotherCategory(string $key): MasterDataItem
    {
        $category = MasterDataCategory::create([
            'key' => 'appointment-status',
            'name' => 'Appointment Status',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => ucfirst($key),
            'label' => ucfirst($key),
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function forceActiveEmploymentStatus(Staff $staff): void
    {
        $category = new MasterDataCategory(['key' => 'status']);

        $status = new MasterDataItem([
            'key' => 'active',
            'is_active' => true,
        ]);

        $status->setRelation('category', $category);
        $staff->setRelation('employmentStatusOption', $status);
    }
}
