<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();

        $department = Department::create([
            'department_code' => 'DEP-SCHED',
            'name' => 'Schedule Department',
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Zaw Naing Oo',
            'employee_code' => 'EMP-SCHED',
            'department_id' => $department->id,
            'employment_status_option_id' => null,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-SCHED',
            'consultation_fee' => 100,
        ]);
    }

    public function test_hospital_admin_can_access_schedule_pages(): void
    {
        $user = $this->makeHospitalAdmin();

        $this->actingAs($user)
            ->get($this->scheduleRoute('role.doctors.schedules.index'))
            ->assertOk()
            ->assertSee('Schedules for Zaw Naing Oo')
            ->assertSee('No schedules configured');

        $this->actingAs($user)
            ->get($this->scheduleRoute('role.doctors.schedules.create'))
            ->assertOk()
            ->assertSee('Create Schedule');
    }

    public function test_hospital_admin_can_create_schedule(): void
    {
        $user = $this->makeHospitalAdmin();

        $this->actingAs($user)
            ->post($this->scheduleRoute('role.doctors.schedules.store'), $this->schedulePayload())
            ->assertRedirect($this->scheduleRoute('role.doctors.schedules.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('doctor_schedules', [
            'doctor_profile_id' => $this->doctor->id,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'slot_duration_minutes' => 30,
            'is_active' => 1,
        ]);
    }

    public function test_hospital_admin_can_edit_schedule(): void
    {
        $user = $this->makeHospitalAdmin();
        $schedule = $this->makeSchedule();

        $this->actingAs($user)
            ->put(route('role.doctors.schedules.update', [
                'roleSlug' => 'hospital-admin',
                'doctor' => $this->doctor->id,
                'schedule' => $schedule->id,
            ]), [
                'day_of_week' => 2,
                'start_time' => '10:00',
                'end_time' => '13:00',
                'slot_duration_minutes' => 45,
                'is_active' => 1,
            ])
            ->assertRedirect($this->scheduleRoute('role.doctors.schedules.index'))
            ->assertSessionHasNoErrors();

        $schedule->refresh();

        $this->assertSame(2, $schedule->day_of_week);
        $this->assertSame('10:00', $schedule->start_time);
        $this->assertSame('13:00', $schedule->end_time);
        $this->assertSame(45, $schedule->slot_duration_minutes);
        $this->assertTrue((bool) $schedule->is_active);
    }

    public function test_hospital_admin_can_activate_and_deactivate_schedule(): void
    {
        $user = $this->makeHospitalAdmin();
        $schedule = $this->makeSchedule();

        $deactivateUrl = route('role.doctors.schedules.deactivate', [
            'roleSlug' => 'hospital-admin',
            'doctor' => $this->doctor->id,
            'schedule' => $schedule->id,
        ]);

        $this->actingAs($user)->patch($deactivateUrl)->assertRedirect();
        $this->assertFalse((bool) $schedule->refresh()->is_active);

        $reactivateUrl = route('role.doctors.schedules.reactivate', [
            'roleSlug' => 'hospital-admin',
            'doctor' => $this->doctor->id,
            'schedule' => $schedule->id,
        ]);

        $this->actingAs($user)->patch($reactivateUrl)->assertRedirect();
        $this->assertTrue((bool) $schedule->refresh()->is_active);
    }

    public function test_invalid_weekday_time_and_duration_are_rejected(): void
    {
        $user = $this->makeHospitalAdmin();

        $this->actingAs($user)
            ->post($this->scheduleRoute('role.doctors.schedules.store'), [
                'day_of_week' => 7,
                'start_time' => '13:00',
                'end_time' => '12:00',
                'slot_duration_minutes' => 0,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['day_of_week', 'end_time', 'slot_duration_minutes']);

        $this->actingAs($user)
            ->post($this->scheduleRoute('role.doctors.schedules.store'), [
                'day_of_week' => 1,
                'start_time' => 'not-a-time',
                'end_time' => '12:00',
                'slot_duration_minutes' => 30,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['start_time']);
    }

    public function test_overlapping_and_duplicate_schedules_are_rejected(): void
    {
        $user = $this->makeHospitalAdmin();
        $this->makeSchedule(1, '09:00:00', '12:00:00');

        $this->actingAs($user)
            ->post($this->scheduleRoute('role.doctors.schedules.store'), [
                'day_of_week' => 1,
                'start_time' => '11:00',
                'end_time' => '14:00',
                'slot_duration_minutes' => 30,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['start_time']);

        $this->actingAs($user)
            ->post($this->scheduleRoute('role.doctors.schedules.store'), [
                'day_of_week' => 1,
                'start_time' => '09:00',
                'end_time' => '12:00',
                'slot_duration_minutes' => 30,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['start_time']);

        $this->assertDatabaseCount('doctor_schedules', 1);
    }

    public function test_unauthorized_user_cannot_access_schedules(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'Unauthorized Schedule Role',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.doctors.schedules.index', [
                'roleSlug' => 'unauthorized-schedule-role',
                'doctor' => $this->doctor->id,
            ]))
            ->assertForbidden();
    }

    private function makeHospitalAdmin(): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Hospital Admin',
            'guard_name' => 'web',
        ]);

        $permission = Permission::firstOrCreate([
            'name' => 'doctors.manage',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeSchedule(
        int $dayOfWeek = 1,
        string $startTime = '09:00:00',
        string $endTime = '12:00:00',
    ): DoctorSchedule {
        return DoctorSchedule::create([
            'doctor_profile_id' => $this->doctor->id,
            'day_of_week' => $dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    private function schedulePayload(array $overrides = []): array
    {
        return array_merge([
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'slot_duration_minutes' => 30,
            'is_active' => 1,
        ], $overrides);
    }

    private function scheduleRoute(string $name): string
    {
        return route($name, [
            'roleSlug' => 'hospital-admin',
            'doctor' => $this->doctor->id,
        ]);
    }
}
