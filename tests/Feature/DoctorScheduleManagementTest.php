<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleBreak;
use App\Models\DoctorScheduleHistory;
use App\Models\DoctorScheduleOverride;
use App\Models\DoctorScheduleRequest;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\Appointment\DoctorAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DoctorScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;

    private MasterDataItem $confirmedStatus;

    private MasterDataItem $activeStatus;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();

        $generalStatusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->activeStatus = MasterDataItem::create([
            'master_data_category_id' => $generalStatusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $appointmentCategory = MasterDataCategory::create([
            'key' => 'appointment-status',
            'name' => 'Appointment Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->confirmedStatus = MasterDataItem::create([
            'master_data_category_id' => $appointmentCategory->id,
            'key' => 'confirmed',
            'value' => 'Confirmed',
            'label' => 'Confirmed',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        MasterDataItem::create([
            'master_data_category_id' => $appointmentCategory->id,
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $department = Department::create([
            'department_code' => 'DEP-SCHED',
            'name' => 'Schedule Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Zaw Naing Oo',
            'employee_code' => 'EMP-SCHED',
            'department_id' => $department->id,
            'employment_status_option_id' => $this->activeStatus->id,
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
            ->assertDontSee('Schedule History')
            ->assertSee('No schedules configured');

        $this->actingAs($user)
            ->get($this->scheduleRoute('role.doctors.schedules.create'))
            ->assertOk()
            ->assertSee('Create Schedule');
    }

    public function test_schedule_history_link_is_on_requests_page_and_access_remains_protected(): void
    {
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)->get($this->scheduleRoute('role.doctors.schedules.index'))->assertDontSee('Schedule History');

        $historyUrl = route('role.doctor-schedule-history.index', ['roleSlug' => 'hospital-admin']);
        $this->actingAs($admin)
            ->get(route('role.doctor-schedule-requests.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('Schedule History')
            ->assertSee('href="'.$historyUrl.'"', false);

        $requestsUrl = route('role.doctor-schedule-requests.index', ['roleSlug' => 'hospital-admin']);
        $this->actingAs($admin)
            ->get($historyUrl)
            ->assertOk()
            ->assertSee('Back to Schedule Requests')
            ->assertSee('href="'.$requestsUrl.'"', false)
            ->assertDontSee('Schedules for Zaw Naing Oo');

        $unauthorized = User::factory()->create();
        $this->actingAs($unauthorized)->get(route('role.doctor-schedule-requests.index', ['roleSlug' => 'hospital-admin']))->assertForbidden();
        $this->actingAs($unauthorized)->get($historyUrl)->assertForbidden();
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

    public function test_doctor_can_create_multiple_weekday_schedules_with_independent_hours_and_history(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-multiple-weekdays');

        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.store', ['roleSlug' => 'doctor']), [
                'multi_weekday_form' => 1,
                'schedules' => [
                    ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_duration_minutes' => 30],
                    ['day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '17:00', 'slot_duration_minutes' => 20],
                ],
            ])
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('doctor_schedules', ['doctor_profile_id' => $this->doctor->id, 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00']);
        $this->assertDatabaseHas('doctor_schedules', ['doctor_profile_id' => $this->doctor->id, 'day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '17:00']);
        $this->assertSame(2, DoctorScheduleHistory::query()->where('record_type', 'schedule')->where('action', 'created')->where('changed_by_user_id', $doctorUser->id)->count());
    }

    public function test_updating_or_deactivating_one_weekday_keeps_other_weekday_schedule(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-weekday-isolation');
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.store', ['roleSlug' => 'doctor']), [
            'multi_weekday_form' => 1,
            'schedules' => [
                ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_duration_minutes' => 30],
                ['day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '17:00', 'slot_duration_minutes' => 30],
            ],
        ])->assertSessionHasNoErrors();
        $monday = DoctorSchedule::query()->where('doctor_profile_id', $this->doctor->id)->where('day_of_week', 1)->firstOrFail();
        $wednesday = DoctorSchedule::query()->where('doctor_profile_id', $this->doctor->id)->where('day_of_week', 3)->firstOrFail();

        $this->actingAs($doctorUser)->put(route('role.doctor-schedules.update', ['roleSlug' => 'doctor', 'schedule' => $monday->id]), $this->schedulePayload([
            'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '12:00',
        ]))->assertSessionHasNoErrors();
        $this->actingAs($doctorUser)->patch(route('role.doctor-schedules.deactivate', ['roleSlug' => 'doctor', 'schedule' => $monday->id]));

        $this->assertFalse($monday->refresh()->is_active);
        $this->assertTrue($wednesday->refresh()->is_active);
        $this->assertSame('13:00', substr((string) $wednesday->start_time, 0, 5));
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

    public function test_doctor_can_manage_only_own_shared_schedule_and_admin_sees_update(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor');
        $payload = $this->schedulePayload(['day_of_week' => 2, 'start_time' => '13:00', 'end_time' => '15:00']);

        $this->actingAs($doctorUser)
            ->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertOk()
            ->assertSee('My Schedule')
            ->assertSee(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']), false)
            ->assertSee('Unavailable Dates / Leave');

        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.store', ['roleSlug' => 'doctor']), $payload)
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('doctor_schedules', [
            'doctor_profile_id' => $this->doctor->id,
            'day_of_week' => 2,
            'start_time' => '13:00',
        ]);
        $this->assertDatabaseHas('doctor_schedule_histories', [
            'record_type' => 'schedule',
            'action' => 'created',
            'changed_by_user_id' => $doctorUser->id,
        ]);

        $schedule = DoctorSchedule::query()->where('doctor_profile_id', $this->doctor->id)->firstOrFail();
        $this->actingAs($doctorUser)
            ->get(route('role.doctor-schedules.edit', ['roleSlug' => 'doctor', 'schedule' => $schedule->id]))
            ->assertOk()
            ->assertSee('Edit Schedule');
        $this->actingAs($doctorUser)
            ->put(route('role.doctor-schedules.update', ['roleSlug' => 'doctor', 'schedule' => $schedule->id]), $this->schedulePayload([
                'day_of_week' => 2,
                'start_time' => '14:00',
                'end_time' => '16:00',
            ]))
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();
        $this->assertSame('14:00', $schedule->refresh()->start_time);
        $this->assertTrue(DoctorScheduleHistory::query()
            ->where('record_type', 'schedule')
            ->where('record_id', $schedule->id)
            ->where('action', 'updated')
            ->where('changed_by_user_id', $doctorUser->id)
            ->firstOrFail()->changed_at !== null);

        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)
            ->get($this->scheduleRoute('role.doctors.schedules.index'))
            ->assertOk()
            ->assertDontSee('My Schedule')
            ->assertSee('2:00 PM');
    }

    public function test_doctor_cannot_view_or_modify_another_doctors_schedule(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor-own');
        $otherStaff = Staff::create([
            'user_id' => null,
            'full_name' => 'Other Schedule Doctor',
            'employee_code' => 'EMP-SCHED-OTHER',
            'department_id' => $this->doctor->staff->department_id,
        ]);
        $otherDoctor = DoctorProfile::create([
            'staff_id' => $otherStaff->id,
            'license_number' => 'LIC-SCHED-OTHER',
            'consultation_fee' => 100,
        ]);
        $otherSchedule = DoctorSchedule::create([
            'doctor_profile_id' => $otherDoctor->id,
            'day_of_week' => 3,
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);

        $this->actingAs($doctorUser)
            ->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertOk()
            ->assertDontSee('15:00');

        $this->actingAs($doctorUser)
            ->put(route('role.doctor-schedules.update', [
                'roleSlug' => 'doctor',
                'schedule' => $otherSchedule->id,
            ]), $this->schedulePayload())
            ->assertNotFound();
    }

    public function test_doctor_can_create_independent_date_overrides_and_admin_sees_them_and_history(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-override-doctor');
        $dates = [Carbon::now()->addDays(10)->toDateString(), Carbon::now()->addDays(12)->toDateString()];

        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
                'dates' => $dates,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'slot_duration_minutes' => 30,
            ])
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();

        $this->approveScheduleRequests($doctorUser);
        $this->assertSame(2, DoctorScheduleOverride::query()->where('doctor_profile_id', $this->doctor->id)->count());
        $this->assertSame(2, DoctorScheduleHistory::query()->where('record_type', 'schedule_override')->where('action', 'created')->where('changed_by_user_id', $doctorUser->id)->count());
        $overrides = DoctorScheduleOverride::query()->where('doctor_profile_id', $this->doctor->id)->orderBy('date')->get();
        $this->actingAs($doctorUser)
            ->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertOk()->assertSee('Date-Specific Schedule')->assertSee(Carbon::parse($dates[0])->format('M d, Y'));
        $this->actingAs($doctorUser)
            ->put(route('role.doctor-schedules.overrides.update', ['roleSlug' => 'doctor', 'override' => $overrides[0]->id]), [
                'start_time' => '14:00', 'end_time' => '16:00', 'slot_duration_minutes' => 30,
            ])->assertSessionHasNoErrors();
        $this->approveScheduleRequests($doctorUser);
        $this->actingAs($doctorUser)
            ->delete(route('role.doctor-schedules.overrides.destroy', ['roleSlug' => 'doctor', 'override' => $overrides[1]->id]))
            ->assertSessionHasNoErrors();
        $this->approveScheduleRequests($doctorUser);
        $this->assertDatabaseHas('doctor_schedule_histories', ['record_type' => 'schedule_override', 'action' => 'updated', 'changed_by_user_id' => $doctorUser->id]);
        $this->assertDatabaseHas('doctor_schedule_histories', ['record_type' => 'schedule_override', 'action' => 'deleted', 'changed_by_user_id' => $doctorUser->id]);
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)
            ->get($this->scheduleRoute('role.doctors.schedules.index'))
            ->assertOk()->assertSee(Carbon::parse($dates[0])->format('M d, Y'))->assertSee('2:00 PM');
        $this->actingAs($admin)
            ->get(route('role.doctor-schedule-history.index', ['roleSlug' => 'hospital-admin', 'record_type' => 'schedule_override']))
            ->assertOk()->assertSee('Date-Specific Schedule')->assertSee($doctorUser->name)->assertSee('Created')->assertSee('Updated')->assertSee('Deleted');
    }

    public function test_duplicate_date_override_is_rejected_and_doctors_cannot_modify_another_doctors_override(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-override-owner');
        $otherDoctor = $this->makeOtherDoctor('Other Override Doctor', 'EMP-OVERRIDE-OTHER', 'LIC-OVERRIDE-OTHER');
        $date = Carbon::now()->addDays(10)->toDateString();
        $otherOverride = DoctorScheduleOverride::create([
            'doctor_profile_id' => $otherDoctor->id,
            'date' => $date,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 30,
        ]);

        $payload = ['dates' => [$date], 'start_time' => '13:00', 'end_time' => '14:00', 'slot_duration_minutes' => 30];
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), $payload)->assertSessionHasNoErrors();
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), $payload)->assertSessionHasErrors('request');
        $this->actingAs($doctorUser)->put(route('role.doctor-schedules.overrides.update', ['roleSlug' => 'doctor', 'override' => $otherOverride->id]), [
            'start_time' => '10:00', 'end_time' => '11:00', 'slot_duration_minutes' => 30,
        ])->assertNotFound();
    }

    public function test_date_override_is_pending_until_approval_and_conflicts_do_not_change_appointments(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-override-conflict');
        $this->makeConfirmedAppointment($this->doctor, 1, '09:00:00', '09:30:00');
        $appointment = \App\Models\Appointment::query()->where('doctor_profile_id', $this->doctor->id)->firstOrFail();
        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
                'dates' => [$appointment->appointment_date->toDateString()],
                'start_time' => '10:00',
                'end_time' => '12:00',
                'slot_duration_minutes' => 30,
            ])->assertSessionHasNoErrors();
        $request = DoctorScheduleRequest::query()->where('request_type', 'specific_schedule')->firstOrFail();
        $this->assertSame('pending', $request->status);
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasErrors();
        $this->assertSame('pending', $request->refresh()->status);
        $this->actingAs($admin)->get(route('role.doctor-schedule-requests.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()->assertSee('This change would leave confirmed appointments outside the effective schedule');
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status_option_id' => $this->confirmedStatus->id, 'start_time' => '09:00:00']);
        $this->assertDatabaseMissing('doctor_schedule_overrides', ['doctor_profile_id' => $this->doctor->id, 'date' => $appointment->appointment_date->toDateString()]);
    }

    public function test_doctor_cannot_review_request_and_rejection_reason_is_visible_to_owner(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-request-owner');
        $date = Carbon::now()->addDays(10)->toDateString();
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [$date], 'start_time' => '13:00', 'end_time' => '14:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $request = DoctorScheduleRequest::query()->firstOrFail();

        $this->actingAs($doctorUser)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'doctor', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertForbidden();
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'reject', 'rejection_reason' => 'Coverage is unavailable.'])->assertSessionHasNoErrors();

        $request->refresh();
        $this->assertSame('rejected', $request->status);
        $this->assertSame('Coverage is unavailable.', $request->rejection_reason);
        $this->assertSame($admin->id, $request->reviewed_by_user_id);
        $this->actingAs($doctorUser)->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))->assertOk()->assertSee('Coverage is unavailable.');
        $this->assertDatabaseCount('doctor_schedule_overrides', 0);
    }

    public function test_leave_and_specific_schedule_submissions_notify_hospital_admins_only(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-notification-submitter');
        $admin = $this->makeHospitalAdmin();
        $otherAdmin = $this->makeHospitalAdmin();
        $superAdmin = $this->makeHospitalAdmin();
        $superAdmin->givePermissionTo(Permission::firstOrCreate(['name' => 'manage system permissions', 'guard_name' => 'web']));

        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => 'doctor']), [
            'start_datetime' => Carbon::now()->addDays(10)->setTime(9, 0)->format('Y-m-d\\TH:i'),
            'end_datetime' => Carbon::now()->addDays(10)->setTime(10, 0)->format('Y-m-d\\TH:i'),
            'reason' => 'Personal leave',
        ])->assertSessionHasNoErrors();
        $leave = DoctorScheduleRequest::query()->where('request_type', 'leave')->firstOrFail();

        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [Carbon::now()->addDays(12)->toDateString()],
            'start_time' => '13:00', 'end_time' => '14:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $specific = DoctorScheduleRequest::query()->where('request_type', 'specific_schedule')->firstOrFail();

        foreach ([$admin, $otherAdmin] as $recipient) {
            $this->assertSame(2, $recipient->notifications()->count());
            $this->assertSame(1, $recipient->notifications()->where('data->event_key', 'doctor-schedule-request:'.$leave->id.':submitted')->count());
            $this->assertSame(1, $recipient->notifications()->where('data->event_key', 'doctor-schedule-request:'.$specific->id.':submitted')->count());
            $specificNotice = $recipient->notifications()->where('data->event_key', 'doctor-schedule-request:'.$specific->id.':submitted')->firstOrFail();
            $this->assertStringContainsString('request_id='.$specific->id, $specificNotice->data['action_url']);
        }
        $this->assertSame(0, $superAdmin->notifications()->count());
        $this->assertSame(0, $doctorUser->notifications()->count());
        $this->actingAs($admin)->get(route('role.doctor-schedule-requests.index', ['roleSlug' => 'hospital-admin', 'request_id' => $specific->id]))
            ->assertOk()->assertSee('id="schedule-request-'.$specific->id.'"', false)->assertDontSee('id="schedule-request-'.$leave->id.'"', false);
    }

    public function test_approval_and_rejection_notify_only_the_requesting_doctor_with_rejection_reason(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-notification-review');
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [Carbon::now()->addDays(14)->toDateString()], 'start_time' => '13:00', 'end_time' => '14:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $approved = DoctorScheduleRequest::query()->where('request_type', 'specific_schedule')->firstOrFail();

        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $approved->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame(1, $doctorUser->notifications()->where('data->event_key', 'doctor-schedule-request:'.$approved->id.':approved')->count());
        $this->assertSame(1, $admin->notifications()->where('data->event_key', 'doctor-schedule-request:'.$approved->id.':submitted')->count());

        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => 'doctor']), [
            'start_datetime' => Carbon::now()->addDays(20)->setTime(9, 0)->format('Y-m-d\\TH:i'),
            'end_datetime' => Carbon::now()->addDays(20)->setTime(10, 0)->format('Y-m-d\\TH:i'), 'reason' => 'Appointment',
        ])->assertSessionHasNoErrors();
        $rejected = DoctorScheduleRequest::query()->where('request_type', 'leave')->firstOrFail();
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $rejected->id]), ['decision' => 'reject', 'rejection_reason' => 'Coverage is unavailable.'])->assertSessionHasNoErrors();
        $notice = $doctorUser->notifications()->where('data->event_key', 'doctor-schedule-request:'.$rejected->id.':rejected')->firstOrFail();
        $this->assertStringContainsString('Coverage is unavailable.', $notice->data['message']);
        $this->assertSame(0, $admin->notifications()->where('data->event_key', 'doctor-schedule-request:'.$approved->id.':approved')->count());
        $this->actingAs($doctorUser)->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor', 'request_id' => $rejected->id]))
            ->assertOk()->assertSee('id="schedule-request-'.$rejected->id.'"', false)->assertDontSee('id="schedule-request-'.$approved->id.'"', false);
    }

    public function test_rolled_back_schedule_request_does_not_generate_notifications(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-notification-rollback');
        $admin = $this->makeHospitalAdmin();

        try {
            \Illuminate\Support\Facades\DB::transaction(function (): void {
                app(\App\Services\DoctorScheduleApproval::class)->submit($this->doctor, 'leave', 'create', null, [
                    'start_datetime' => Carbon::now()->addDays(30)->setTime(9, 0)->format('Y-m-d\\TH:i'),
                    'end_datetime' => Carbon::now()->addDays(30)->setTime(10, 0)->format('Y-m-d\\TH:i'),
                    'reason' => 'Rolled back',
                ]);
                throw new \RuntimeException('Force rollback');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Force rollback', $exception->getMessage());
        }

        $this->assertSame(0, DoctorScheduleRequest::query()->where('doctor_profile_id', $this->doctor->id)->count());
        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(0, $doctorUser->notifications()->count());
    }

    public function test_hospital_admin_can_approve_specific_schedule_request_through_review_form_route(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-approval-route');
        $date = Carbon::now()->addDays(10)->toDateString();
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [$date], 'start_time' => '13:00', 'end_time' => '15:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $request = DoctorScheduleRequest::query()->firstOrFail();
        $admin = $this->makeHospitalAdmin();

        $this->actingAs($admin)
            ->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('approved', $request->refresh()->status);
        $this->assertDatabaseHas('doctor_schedule_overrides', [
            'doctor_profile_id' => $this->doctor->id,
            'date' => $date.' 00:00:00',
            'start_time' => '13:00',
            'end_time' => '15:00',
        ]);
        $this->assertDatabaseHas('doctor_schedule_histories', [
            'record_type' => 'schedule_override',
            'action' => 'created',
            'changed_by_user_id' => $admin->id,
        ]);
    }

    public function test_approved_specific_schedules_add_availability_only_on_the_requested_dates(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-additive-dates');
        $this->makeSchedule(1, '09:00:00', '12:00:00');
        $firstDate = Carbon::now()->startOfWeek()->addWeek();
        $secondDate = $firstDate->copy()->addWeek();
        $thirdDate = $secondDate->copy()->addWeek();
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [$firstDate->toDateString(), $secondDate->toDateString()],
            'start_time' => '13:00', 'end_time' => '14:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $admin = $this->makeHospitalAdmin();
        foreach (DoctorScheduleRequest::query()->where('status', 'pending')->get() as $request) {
            $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();
        }

        $availability = app(DoctorAvailabilityService::class);
        foreach ([$firstDate, $secondDate] as $date) {
            $this->assertTrue($availability->check($this->doctor, $date, '09:00', '09:30')->available);
            $this->assertTrue($availability->check($this->doctor, $date, '13:00', '13:30')->available);
        }
        $this->assertFalse($availability->check($this->doctor, $thirdDate, '13:00', '13:30')->available);
        $this->assertSame(2, DoctorScheduleOverride::query()->where('doctor_profile_id', $this->doctor->id)->count());
    }

    public function test_same_day_non_overlapping_specific_schedule_requests_are_additive_and_overlaps_are_rejected(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-additive-same-day');
        $this->makeSchedule(1, '09:00:00', '12:00:00');
        $date = Carbon::now()->startOfWeek()->addWeek()->toDateString();
        foreach ([['10:00', '11:00'], ['13:00', '14:00']] as [$start, $end]) {
            $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
                'dates' => [$date], 'start_time' => $start, 'end_time' => $end, 'slot_duration_minutes' => 30,
            ])->assertSessionHasNoErrors();
        }
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [$date], 'start_time' => '10:30', 'end_time' => '11:30', 'slot_duration_minutes' => 30,
        ])->assertSessionHasErrors('dates');

        $admin = $this->makeHospitalAdmin();
        foreach (DoctorScheduleRequest::query()->where('status', 'pending')->get() as $request) {
            $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();
        }
        $availability = app(DoctorAvailabilityService::class);
        $this->assertTrue($availability->check($this->doctor, Carbon::parse($date), '09:00', '09:30')->available);
        $this->assertTrue($availability->check($this->doctor, Carbon::parse($date), '13:00', '13:30')->available);
        $this->assertSame(2, DoctorScheduleOverride::query()->where('doctor_profile_id', $this->doctor->id)->whereDate('date', $date)->count());
    }

    public function test_additive_override_approval_keeps_confirmed_appointment_and_regular_schedule_available(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-additive-appointment');
        $this->makeSchedule(1, '09:00:00', '12:00:00');
        $this->makeConfirmedAppointment($this->doctor, 1, '09:00:00', '09:30:00');
        $appointment = \App\Models\Appointment::query()->where('doctor_profile_id', $this->doctor->id)->firstOrFail();
        $date = $appointment->appointment_date->toDateString();
        $this->actingAs($doctorUser)->post(route('role.doctor-schedules.overrides.store', ['roleSlug' => 'doctor']), [
            'dates' => [$date], 'start_time' => '09:00', 'end_time' => '10:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $request = DoctorScheduleRequest::query()->firstOrFail();
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();

        $availability = app(DoctorAvailabilityService::class);
        $this->assertTrue($availability->check($this->doctor, Carbon::parse($date), '09:00', '09:30')->available);
        $this->assertTrue($availability->check($this->doctor, Carbon::parse($date), '10:30', '11:00')->available);
        $slots = app(\App\Services\Appointment\AppointmentAvailabilityService::class)->availableSlots($this->doctor, Carbon::parse($date));
        $this->assertNotContains(['start_time' => '09:00:00', 'end_time' => '09:30:00'], $slots);
        $this->assertContains(['start_time' => '09:30:00', 'end_time' => '10:00:00'], $slots);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status_option_id' => $this->confirmedStatus->id, 'start_time' => '09:00:00']);
    }

    public function test_approved_override_update_and_delete_keep_other_availability_entries(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-additive-update-delete');
        $this->makeSchedule(1, '09:00:00', '12:00:00');
        $date = Carbon::now()->startOfWeek()->addWeek()->toDateString();
        $first = DoctorScheduleOverride::query()->create(['doctor_profile_id' => $this->doctor->id, 'date' => $date, 'start_time' => '13:00', 'end_time' => '14:00', 'slot_duration_minutes' => 30]);
        $second = DoctorScheduleOverride::query()->create(['doctor_profile_id' => $this->doctor->id, 'date' => $date, 'start_time' => '15:00', 'end_time' => '16:00', 'slot_duration_minutes' => 30]);

        $this->actingAs($doctorUser)->put(route('role.doctor-schedules.overrides.update', ['roleSlug' => 'doctor', 'override' => $first->id]), [
            'start_time' => '14:00', 'end_time' => '15:00', 'slot_duration_minutes' => 30,
        ])->assertSessionHasNoErrors();
        $this->actingAs($doctorUser)->delete(route('role.doctor-schedules.overrides.destroy', ['roleSlug' => 'doctor', 'override' => $second->id]))->assertSessionHasNoErrors();

        $admin = $this->makeHospitalAdmin();
        foreach (DoctorScheduleRequest::query()->where('status', 'pending')->orderBy('id')->get() as $request) {
            $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();
        }

        $availability = app(DoctorAvailabilityService::class);
        $this->assertTrue($availability->check($this->doctor, Carbon::parse($date), '09:00', '09:30')->available);
        $this->assertTrue($availability->check($this->doctor, Carbon::parse($date), '14:00', '14:30')->available);
        $this->assertFalse($availability->check($this->doctor, Carbon::parse($date), '15:00', '15:30')->available);
        $this->assertSame(1, DoctorScheduleOverride::query()->where('doctor_profile_id', $this->doctor->id)->whereDate('date', $date)->count());
    }

    public function test_schedule_change_is_blocked_when_it_would_break_confirmed_appointment(): void
    {
        $admin = $this->makeHospitalAdmin();
        $schedule = $this->makeSchedule(1, '09:00:00', '12:00:00');
        $this->makeConfirmedAppointment($this->doctor, 1, '09:00:00', '09:30:00');

        $this->actingAs($admin)
            ->put(route('role.doctors.schedules.update', [
                'roleSlug' => 'hospital-admin',
                'doctor' => $this->doctor->id,
                'schedule' => $schedule->id,
            ]), $this->schedulePayload(['start_time' => '10:00', 'end_time' => '13:00']))
            ->assertSessionHasErrors('schedule');

        $this->assertSame('09:00:00', $schedule->refresh()->start_time);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_leave_is_pending_and_approved_leave_is_audited(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor-leave');
        $this->makeConfirmedAppointment($this->doctor, 1, '09:00:00', '09:30:00');
        $date = Carbon::now()->startOfWeek()->addWeek()->toDateString();

        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => 'doctor']), [
                'start_datetime' => $date.'T09:00',
                'end_datetime' => $date.'T10:00',
                'reason' => 'Leave',
            ])->assertSessionHasNoErrors();

        $conflictingRequest = DoctorScheduleRequest::query()->where('request_type', 'leave')->latest('id')->firstOrFail();
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $conflictingRequest->id]), ['decision' => 'approve'])->assertSessionHasErrors();
        $this->assertSame('pending', $conflictingRequest->refresh()->status);
        app(\App\Services\DoctorScheduleApproval::class)->review($conflictingRequest, (int) $admin->id, false, 'Conflicts with a confirmed appointment.');

        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => 'doctor']), [
                'start_datetime' => $date.'T11:00',
                'end_datetime' => $date.'T12:00',
                'reason' => 'Leave',
            ])
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();

        $request = DoctorScheduleRequest::query()->where('request_type', 'leave')->latest('id')->firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('doctor_schedule_histories', [
            'record_type' => 'unavailability',
            'action' => 'created',
            'changed_by_user_id' => $admin->id,
        ]);
    }

    public function test_doctor_leave_request_form_uses_standard_post_fields_and_existing_csrf_protection(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-leave-form');

        $this->actingAs($doctorUser)
            ->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('name="start_datetime"', false)
            ->assertSee('type="datetime-local"', false)
            ->assertSee('name="end_datetime"', false)
            ->assertSee('<textarea name="reason"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_active_doctor_leave_blocks_new_availability(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor-availability');
        $this->makeSchedule(1, '09:00:00', '12:00:00');
        $date = Carbon::now()->startOfWeek()->addWeek();
        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => 'doctor']), [
                'start_datetime' => $date->toDateString().'T09:00',
                'end_datetime' => $date->toDateString().'T10:00',
                'reason' => 'Leave',
            ])
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(app(DoctorAvailabilityService::class)->check($this->doctor, $date, '09:00', '09:30')->available);
        $request = DoctorScheduleRequest::query()->where('request_type', 'leave')->firstOrFail();
        $admin = $this->makeHospitalAdmin();
        $this->actingAs($admin)->post(route('role.doctor-schedule-requests.review', ['roleSlug' => 'hospital-admin', 'scheduleRequest' => $request->id]), ['decision' => 'approve'])->assertSessionHasNoErrors();

        $availability = app(DoctorAvailabilityService::class)->check(
            $this->doctor,
            $date,
            '09:00',
            '09:30',
        );

        $this->assertFalse($availability->available);
        $this->assertSame('unavailability', $availability->reasonCode);
    }

    public function test_doctor_can_block_a_recurring_slot_and_conflicts_with_confirmed_appointments_are_rejected(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor-breaks');
        $schedule = $this->makeSchedule(1, '09:00:00', '12:00:00');
        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.breaks.store', [
                'roleSlug' => 'doctor',
                'schedule' => $schedule->id,
            ]), [
                'break_start_time' => '10:00',
                'break_end_time' => '10:30',
                'label' => 'Unavailable slot',
            ])
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertSessionHasNoErrors();

        $date = Carbon::now()->startOfWeek()->addWeek();
        $availability = app(DoctorAvailabilityService::class)->check($this->doctor, $date, '10:00', '10:30');
        $this->assertFalse($availability->available);
        $this->assertSame('break', $availability->reasonCode);
        $nextWeek = $date->copy()->addWeek();
        $recurringAvailability = app(DoctorAvailabilityService::class)->check($this->doctor, $nextWeek, '10:00', '10:30');
        $this->assertFalse($recurringAvailability->available);
        $this->assertSame('break', $recurringAvailability->reasonCode);

        $this->makeConfirmedAppointment($this->doctor, 1, '11:00:00', '11:30:00');
        $conflictResponse = $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.breaks.store', [
                'roleSlug' => 'doctor',
                'schedule' => $schedule->id,
            ]), [
                'break_start_time' => '11:00',
                'break_end_time' => '11:30',
                'label' => 'Conflict',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('message_box', function (string $message): bool {
                return str_contains($message, '11:00 AM to 11:30 AM')
                    && str_ends_with($message, 'Existing appointments were not changed.');
            });
        $this->assertSame(1, DoctorScheduleBreak::query()->where('doctor_schedule_id', $schedule->id)->count());
        $message = $conflictResponse->getSession()->get('message_box');
        $this->withSession(['message_box' => $message])
            ->actingAs($doctorUser)
            ->get(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']))
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('11:00 AM to 11:30 AM');
    }

    public function test_removing_a_break_preserves_another_overlapping_break_on_the_schedule(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor-restore');
        $schedule = $this->makeSchedule(1, '09:00:00', '12:00:00');
        $firstBlock = DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => '10:00:00',
            'break_end_time' => '10:30:00',
            'label' => 'First block',
        ]);
        $remainingBlock = DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => '10:00:00',
            'break_end_time' => '10:30:00',
            'label' => 'Remaining block',
        ]);

        $this->actingAs($doctorUser)
            ->delete(route('role.doctor-schedules.breaks.destroy', [
                'roleSlug' => 'doctor',
                'schedule' => $schedule->id,
                'breakRecord' => $firstBlock->id,
            ]))
            ->assertRedirect(route('role.doctor-schedules.index', ['roleSlug' => 'doctor']));

        $availability = app(DoctorAvailabilityService::class)->check(
            $this->doctor,
            Carbon::now()->startOfWeek()->addWeek(),
            '10:00',
            '10:30',
        );
        $this->assertFalse($availability->available);
        $this->assertSame('break', $availability->reasonCode);
        $this->assertDatabaseHas('doctor_schedule_breaks', ['id' => $remainingBlock->id]);
    }

    public function test_removing_a_break_does_not_override_active_leave(): void
    {
        $doctorUser = $this->makeDoctorUser($this->doctor, 'schedule-doctor-restore-leave');
        $schedule = $this->makeSchedule(1, '09:00:00', '12:00:00');
        $block = DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => '10:00:00',
            'break_end_time' => '10:30:00',
            'label' => 'Blocked slot',
        ]);
        $date = Carbon::now()->startOfWeek()->addWeek();
        $this->actingAs($doctorUser)
            ->post(route('role.doctor-schedules.unavailabilities.store', ['roleSlug' => 'doctor']), [
                'start_datetime' => $date->toDateString().'T10:00',
                'end_datetime' => $date->toDateString().'T10:30',
                'reason' => 'Leave',
            ])->assertSessionHasNoErrors();
        $this->approveScheduleRequests($doctorUser);

        $this->actingAs($doctorUser)
            ->delete(route('role.doctor-schedules.breaks.destroy', [
                'roleSlug' => 'doctor',
                'schedule' => $schedule->id,
                'breakRecord' => $block->id,
            ]));

        $availability = app(DoctorAvailabilityService::class)->check($this->doctor, $date, '10:00', '10:30');
        $this->assertFalse($availability->available);
        $this->assertSame('unavailability', $availability->reasonCode);
        $this->assertDatabaseHas('doctor_unavailabilities', ['doctor_profile_id' => $this->doctor->id, 'is_active' => true]);
    }

    public function test_hospital_admin_can_view_history_for_all_doctors_with_actor_and_value_details(): void
    {
        $admin = $this->makeHospitalAdmin();
        $otherDoctor = $this->makeOtherDoctor('History Doctor Two', 'EMP-HISTORY-TWO', 'LIC-HISTORY-TWO');
        $ownSchedule = $this->makeSchedule();
        $otherSchedule = DoctorSchedule::create([
            'doctor_profile_id' => $otherDoctor->id,
            'day_of_week' => 2,
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);

        $this->makeHistory('schedule', $ownSchedule->id, 'created', null, $ownSchedule->getAttributes(), $admin);
        $this->makeHistory('break', 98765, 'removed', [
            'doctor_schedule_id' => $otherSchedule->id,
            'break_start_time' => '13:30:00',
            'break_end_time' => '14:00:00',
        ], null, $admin);

        $response = $this->actingAs($admin)
            ->get(route('role.doctor-schedule-history.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('Zaw Naing Oo')
            ->assertSee('History Doctor Two')
            ->assertSee($admin->name)
            ->assertSee('Schedule')
            ->assertSee('Break')
            ->assertSee('Created')
            ->assertSee('Deleted')
            ->assertSee('9:00 AM')
            ->assertSee('1:30 PM')
            ->assertSee('No previous record')
            ->assertSee('Record deleted');
        $this->assertHistoryDetailsHideTechnicalFields($response->getContent());
    }

    public function test_history_page_handles_missing_records_and_snapshot_fallbacks(): void
    {
        $admin = $this->makeHospitalAdmin();
        $this->makeHistory('schedule', 98766, 'updated', ['doctor_profile_id' => $this->doctor->id, 'start_time' => '08:00'], ['doctor_profile_id' => $this->doctor->id, 'start_time' => '09:00'], $admin);
        $this->makeHistory('schedule', 98767, 'updated', null, ['start_time' => '09:00'], $admin);
        $this->makeHistory('unavailability', 98768, 'created', null, [
            'doctor_profile_id' => $this->doctor->id,
            'date' => '2026-12-14',
            'start_datetime' => '2026-12-14 09:00:00',
            'is_active' => true,
            'reason' => 'Annual leave',
            'created_at' => '2026-12-14 08:00:00',
        ], $admin);

        $response = $this->actingAs($admin)
            ->get(route('role.doctor-schedule-history.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('Zaw Naing Oo')
            ->assertSee('Unknown Doctor')
            ->assertSee('8:00 AM')
            ->assertSee('9:00 AM')
            ->assertSee('Dec 14, 2026')
            ->assertSee('Status')
            ->assertSee('Active');
        $this->assertHistoryDetailsHideTechnicalFields($response->getContent());
    }

    public function test_updated_history_shows_only_changed_human_readable_fields(): void
    {
        $admin = $this->makeHospitalAdmin();
        $this->makeHistory('schedule', 98769, 'updated', [
            'doctor_profile_id' => $this->doctor->id,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'day_of_week' => 1,
            'slot_duration_minutes' => 30,
            'is_active' => true,
            'id' => 98769,
            'created_at' => '2026-12-14 08:00:00',
        ], [
            'doctor_profile_id' => $this->doctor->id,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'day_of_week' => 1,
            'slot_duration_minutes' => 30,
            'is_active' => true,
            'id' => 98769,
            'updated_at' => '2026-12-14 08:30:00',
        ], $admin);

        $response = $this->actingAs($admin)
            ->get(route('role.doctor-schedule-history.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('Start Time')
            ->assertSee('9:00 AM')
            ->assertSee('10:00 AM')
            ->assertDontSee('End Time');
        $this->assertHistoryDetailsHideTechnicalFields($response->getContent());
    }

    public function test_history_filters_by_doctor_type_and_action_and_paginates(): void
    {
        $admin = $this->makeHospitalAdmin();
        $otherDoctor = $this->makeOtherDoctor('History Filter Doctor', 'EMP-HISTORY-FILTER', 'LIC-HISTORY-FILTER');
        $ownSchedule = $this->makeSchedule();

        foreach (range(1, 27) as $index) {
            $this->makeHistory('schedule', 100000 + $index, 'created', null, [
                'doctor_profile_id' => $this->doctor->id,
                'start_time' => '09:00',
            ], $admin);
        }
        $this->makeHistory('break', 200001, 'removed', ['doctor_schedule_id' => 900001], null, $admin);
        $this->makeHistory('break', 200002, 'removed', ['doctor_schedule_id' => $ownSchedule->id], null, $admin);
        $schedule = DoctorSchedule::create([
            'doctor_profile_id' => $otherDoctor->id,
            'day_of_week' => 2,
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);
        $this->makeHistory('schedule', $schedule->id, 'updated', ['doctor_profile_id' => $otherDoctor->id], ['doctor_profile_id' => $otherDoctor->id], $admin);

        $this->actingAs($admin)
            ->get(route('role.doctor-schedule-history.index', [
                'roleSlug' => 'hospital-admin',
                'doctor_profile_id' => $this->doctor->id,
                'record_type' => 'schedule',
                'action' => 'created',
            ]))
            ->assertOk()
            ->assertViewHas('history', fn ($history): bool => $history->total() === 27 && $history->count() === 25)
            ->assertSee('Next');

        $this->actingAs($admin)
            ->get(route('role.doctor-schedule-history.index', [
                'roleSlug' => 'hospital-admin',
                'doctor_profile_id' => $this->doctor->id,
                'record_type' => 'break',
                'action' => 'deleted',
            ]))
            ->assertOk()
            ->assertViewHas('history', fn ($history): bool => $history->total() === 1)
            ->assertSee('Zaw Naing Oo');
    }

    public function test_schedule_history_is_forbidden_to_unauthorized_roles(): void
    {
        $role = Role::firstOrCreate(['name' => 'History Reader Without Access', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.doctor-schedule-history.index', ['roleSlug' => 'history-reader-without-access']))
            ->assertForbidden();
    }

    private function makeDoctorUser(DoctorProfile $doctor, string $emailPrefix): User
    {
        $role = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $user = User::factory()->create(['email' => $emailPrefix.'@example.test']);
        $user->assignRole($role);
        $doctor->staff()->update(['user_id' => $user->id]);

        return $user;
    }

    private function makeOtherDoctor(string $name, string $employeeCode, string $license): DoctorProfile
    {
        $staff = Staff::create([
            'user_id' => null,
            'full_name' => $name,
            'employee_code' => $employeeCode,
            'department_id' => $this->doctor->staff->department_id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $license,
            'consultation_fee' => 100,
        ]);
    }

    private function makeHistory(string $type, int $recordId, string $action, ?array $before, ?array $after, User $actor): DoctorScheduleHistory
    {
        return DoctorScheduleHistory::query()->create([
            'record_type' => $type,
            'record_id' => $recordId,
            'action' => $action,
            'before_values' => $before,
            'after_values' => $after,
            'changed_by_user_id' => $actor->id,
            'changed_at' => now(),
        ]);
    }

    private function assertHistoryDetailsHideTechnicalFields(string $content): void
    {
        preg_match_all('/<details class="max-w-xl">(.*?)<\/details>/s', $content, $matches);
        $this->assertNotEmpty($matches[1], 'Expected expandable before/after details in the history page.');
        $details = implode("\n", $matches[1]);

        foreach (['doctor_profile_id', 'doctor_schedule_id', 'slot_duration_minutes', 'created_at', 'updated_at', '"id"'] as $field) {
            $this->assertStringNotContainsString($field, $details);
        }
    }

    private function makeConfirmedAppointment(DoctorProfile $doctor, int $dayOfWeek, string $start, string $end): void
    {
        $date = Carbon::now()->startOfWeek()->addWeek()->addDays(($dayOfWeek + 6) % 7)->toDateString();
        $patient = Patient::create([
            'patient_code' => 'PT-SCHED-'.str()->random(8),
            'full_name' => 'Schedule Patient',
        ]);

        \App\Models\Appointment::create([
            'appointment_code' => 'APT-SCHED-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'status_option_id' => $this->confirmedStatus->id,
        ]);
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

    private function approveScheduleRequests(User $requestingDoctor): void
    {
        $admin = $this->makeHospitalAdmin();
        foreach (DoctorScheduleRequest::query()->where('status', 'pending')->where('doctor_profile_id', $this->doctor->id)->orderBy('id')->get() as $request) {
            app(\App\Services\DoctorScheduleApproval::class)->review($request, (int) $admin->getKey(), true);
        }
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
