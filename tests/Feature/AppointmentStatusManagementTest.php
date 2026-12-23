<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Tests\TestCase;

class AppointmentStatusManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Appointment $appointment;

    /** @var array<string, MasterDataItem> */
    private array $statuses = [];

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();

        config(['hospital.timezone' => 'Asia/Yangon']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-13 10:00:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-13 10:00:00', 'Asia/Yangon'));

        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $activeStatus = MasterDataItem::create([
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
            $this->statuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $department = Department::create([
            'department_code' => 'DEP-STATUS-FEATURE',
            'name' => 'Status Feature Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Status Feature Doctor',
            'employee_code' => 'EMP-STATUS-FEATURE',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-STATUS-FEATURE',
            'consultation_fee' => 100,
        ]);

        $patient = Patient::create([
            'patient_code' => 'PT-STATUS-FEATURE',
            'full_name' => 'Status Feature Patient',
        ]);

        $role = Role::firstOrCreate([
            'name' => 'Appointment Status Admin',
            'guard_name' => 'web',
        ]);

        foreach (['appointments.view', 'appointments.update', 'appointments.cancel'] as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        $this->actor = User::factory()->create();
        $this->actor->assignRole($role);

        $this->appointment = Appointment::create([
            'appointment_code' => 'APT-STATUS-FEATURE',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->statuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->actor->id,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();
        parent::tearDown();
    }

    public function test_authorized_user_can_confirm_appointment(): void
    {
        $this->actingAs($this->actor)
            ->patch(route('role.appointments.confirm', [
                'roleSlug' => 'appointment-status-admin',
                'appointment' => $this->appointment->id,
            ]))
            ->assertRedirect();

        $this->appointment->refresh();
        $this->assertSame('confirmed', $this->appointment->statusOption->key);
        $this->assertNotNull($this->appointment->confirmed_at);
        $this->assertSame($this->actor->id, (int) $this->appointment->confirmed_by);
        $this->assertDatabaseCount('appointment_status_histories', 1);
    }

    public function test_cancellation_requires_a_reason(): void
    {
        $this->actingAs($this->actor)
            ->patch(route('role.appointments.cancel', [
                'roleSlug' => 'appointment-status-admin',
                'appointment' => $this->appointment->id,
            ]), [])
            ->assertSessionHasErrors(['cancellation_reason']);

        $this->appointment->refresh();
        $this->assertSame('pending', $this->appointment->statusOption->key);
    }

    public function test_unauthorized_user_cannot_change_status(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'No Appointment Status Permission',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->patch(route('role.appointments.confirm', [
                'roleSlug' => 'no-appointment-status-permission',
                'appointment' => $this->appointment->id,
            ]))
            ->assertForbidden();
    }

    public function test_authorized_user_can_view_appointment_details(): void
    {
        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'appointment-status-admin',
                'id' => $this->appointment->id,
            ]))
            ->assertOk()
            ->assertViewIs('appointments.show')
            ->assertSeeText('APT-STATUS-FEATURE')
            ->assertSeeText('Status Feature Patient')
            ->assertSeeText('Status Feature Doctor')
            ->assertSeeText('Status Feature Department');
    }

    public function test_unauthorized_user_cannot_view_appointment_details(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'No Appointment Details Permission',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'no-appointment-details-permission',
                'id' => $this->appointment->id,
            ]))
            ->assertForbidden();
    }

    public function test_appointment_details_load_correct_relationship_data(): void
    {
        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'appointment-status-admin',
                'id' => $this->appointment->id,
            ]))
            ->assertOk()
            ->assertViewHas('appointment', function (Appointment $appointment): bool {
                return $appointment->relationLoaded('patient')
                    && $appointment->relationLoaded('doctorProfile')
                    && $appointment->relationLoaded('statusHistories')
                    && $appointment->patient->patient_code === 'PT-STATUS-FEATURE'
                    && $appointment->doctorProfile->staff->department->name === 'Status Feature Department';
            });
    }

    public function test_status_history_is_returned_in_chronological_order(): void
    {
        AppointmentStatusHistory::create([
            'appointment_id' => $this->appointment->id,
            'from_status_option_id' => null,
            'to_status_option_id' => $this->statuses['pending']->id,
            'changed_by_user_id' => $this->actor->id,
            'changed_at' => '2026-12-09 08:00:00',
            'action' => 'created',
            'reason' => 'Initial booking',
        ]);

        AppointmentStatusHistory::create([
            'appointment_id' => $this->appointment->id,
            'from_status_option_id' => $this->statuses['pending']->id,
            'to_status_option_id' => $this->statuses['confirmed']->id,
            'changed_by_user_id' => $this->actor->id,
            'changed_at' => '2026-12-09 09:00:00',
            'action' => 'confirmed',
            'reason' => null,
        ]);

        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'appointment-status-admin',
                'id' => $this->appointment->id,
            ]))
            ->assertOk()
            ->assertViewHas('appointment', function (Appointment $appointment): bool {
                $histories = $appointment->statusHistories;

                return $histories->count() === 2
                    && $histories->first()->action === 'created'
                    && $histories->last()->action === 'confirmed';
            });
    }

    public function test_missing_appointment_returns_not_found(): void
    {
        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'appointment-status-admin',
                'id' => 999999,
            ]))
            ->assertNotFound();
    }

    public function test_pending_appointment_shows_only_pending_status_actions(): void
    {
        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'appointment-status-admin',
                'id' => $this->appointment->id,
            ]))
            ->assertOk()
            ->assertSeeText('Confirm')
            ->assertSeeText('Reject')
            ->assertSeeText('Cancel')
            ->assertDontSeeText('Complete')
            ->assertDontSeeText('No Show');
    }

    public function test_admin_rejects_pending_appointment_with_required_reason_and_keeps_cancel_separate(): void
    {
        $url = route('role.appointments.reject', [
            'roleSlug' => 'appointment-status-admin',
            'appointment' => $this->appointment->id,
        ]);

        $this->actingAs($this->actor)->patch($url)->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $this->appointment->fresh()->statusOption->key);

        $this->actingAs($this->actor)->patch($url, ['rejection_reason' => 'Doctor unavailable.'])
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'appointment-status-admin']));

        $rejected = $this->appointment->fresh();
        $this->assertSame('rejected', $rejected->statusOption->key);
        $this->assertSame('Doctor unavailable.', $rejected->rejection_reason);
        $this->assertNotNull($rejected->rejected_at);
        $this->assertSame($this->actor->id, (int) $rejected->rejected_by);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $rejected->id,
            'action' => 'rejected',
            'reason' => 'Doctor unavailable.',
        ]);

        $cancelledAppointment = Appointment::create([
            'appointment_code' => 'APT-STATUS-CANCELLED-SEPARATE',
            'patient_id' => $this->appointment->patient_id,
            'doctor_profile_id' => $this->appointment->doctor_profile_id,
            'appointment_date' => '2026-12-14',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status_option_id' => $this->statuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->actor->id,
        ]);
        $this->actingAs($this->actor)->patch(route('role.appointments.cancel', [
            'roleSlug' => 'appointment-status-admin',
            'appointment' => $cancelledAppointment->id,
        ]), ['cancellation_reason' => 'Patient requested cancellation.'])->assertRedirect();
        $cancelledAppointment->refresh();
        $this->assertSame('cancelled', $cancelledAppointment->statusOption->key);
        $this->assertNull($cancelledAppointment->rejected_at);
        $this->assertSame('Patient requested cancellation.', $cancelledAppointment->cancellation_reason);
    }

    public function test_confirmed_future_appointment_shows_completion_and_cancel_but_not_no_show(): void
    {
        $this->statuses['confirmed']->update([
            'value' => 'Approved',
            'label' => 'Approved',
        ]);

        $this->appointment->update([
            'status_option_id' => $this->statuses['confirmed']->id,
            'confirmed_at' => null,
            'confirmed_by' => null,
        ]);

        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', [
                'roleSlug' => 'appointment-status-admin',
                'id' => $this->appointment->id,
            ]))
            ->assertOk()
            ->assertSeeText('Complete')
            ->assertDontSeeText('No Show')
            ->assertSeeText('Cancel')
            ->assertDontSeeText('Confirm')
            ->assertDontSee(route('role.appointments.confirm', [
                'roleSlug' => 'appointment-status-admin',
                'appointment' => $this->appointment->id,
            ], false));
    }

    public function test_no_show_is_hidden_and_rejected_until_todays_full_scheduled_end_datetime_passes(): void
    {
        $this->appointment->update([
            'appointment_date' => '2026-12-13',
            'start_time' => '19:00:00',
            'end_time' => '19:30:00',
            'status_option_id' => $this->statuses['confirmed']->id,
        ]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-13 18:59:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-13 18:59:00', 'Asia/Yangon'));
        $noShowUrl = route('role.appointments.no-show', ['roleSlug' => 'appointment-status-admin', 'appointment' => $this->appointment->id]);

        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', ['roleSlug' => 'appointment-status-admin', 'id' => $this->appointment->id]))
            ->assertOk()->assertDontSee($noShowUrl, false);
        $this->actingAs($this->actor)
            ->get(route('role.appointments.index', ['roleSlug' => 'appointment-status-admin']))
            ->assertOk()->assertDontSee($noShowUrl, false);
        $this->actingAs($this->actor)
            ->patch($noShowUrl)
            ->assertRedirect()
            ->assertSessionHas('error', 'An appointment can be marked as no show only after its scheduled end time has passed.');
        $this->assertSame('confirmed', $this->appointment->fresh()->statusOption->key);
        $this->assertNull($this->appointment->fresh()->no_show_at);
        $this->assertDatabaseCount('appointment_status_histories', 0);

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-13 19:30:01', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-13 19:30:01', 'Asia/Yangon'));
        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', ['roleSlug' => 'appointment-status-admin', 'id' => $this->appointment->id]))
            ->assertOk()->assertSee($noShowUrl, false);
        $this->actingAs($this->actor)
            ->get(route('role.appointments.index', ['roleSlug' => 'appointment-status-admin']))
            ->assertOk()->assertSee($noShowUrl, false);
        $this->actingAs($this->actor)->patch($noShowUrl)->assertSessionHas('success');

        $this->assertSame('no_show', $this->appointment->fresh()->statusOption->key);
        $this->assertNotNull($this->appointment->fresh()->no_show_at);
        $this->assertSame($this->actor->id, $this->appointment->fresh()->no_show_by);
        $this->assertDatabaseHas('appointment_status_histories', ['appointment_id' => $this->appointment->id, 'action' => 'no_show', 'changed_by_user_id' => $this->actor->id]);
    }

    public function test_non_confirmed_appointment_cannot_be_marked_no_show_even_after_its_end_time(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-15 10:00:00', 'Asia/Yangon'));
        $noShowUrl = route('role.appointments.no-show', ['roleSlug' => 'appointment-status-admin', 'appointment' => $this->appointment->id]);

        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', ['roleSlug' => 'appointment-status-admin', 'id' => $this->appointment->id]))
            ->assertOk()->assertDontSee($noShowUrl, false);
        $this->actingAs($this->actor)->patch($noShowUrl)->assertRedirect()->assertSessionHas('error');
        $this->assertSame('pending', $this->appointment->fresh()->statusOption->key);
        $this->assertNull($this->appointment->fresh()->no_show_at);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    public function test_existing_past_confirmed_appointment_shows_mark_as_no_show_in_list_and_details(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-15 10:00:00', 'Asia/Yangon'));
        $this->appointment->update(['status_option_id' => $this->statuses['confirmed']->id]);
        $visitCategory = MasterDataCategory::create([
            'key' => 'visit-status',
            'name' => 'Visit Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);
        $waitingStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => 'waiting',
            'value' => 'Waiting',
            'label' => 'Waiting',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $legacyVisit = PatientVisit::create([
            'visit_code' => 'VIS-LEGACY-NO-CHECKIN',
            'patient_id' => $this->appointment->patient_id,
            'appointment_id' => $this->appointment->id,
            'doctor_profile_id' => $this->appointment->doctor_profile_id,
            'visit_date' => $this->appointment->appointment_date->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $waitingStatus->id,
            'checked_in_at' => null,
        ]);
        $this->assertNull($legacyVisit->checked_in_at);
        $this->assertDatabaseMissing('consultations', ['patient_visit_id' => $legacyVisit->id]);
        $adminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['appointments.view', 'appointments.update'] as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $adminRole->givePermissionTo($permission);
        }
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $roleSlug = 'hospital-admin';
        $noShowUrl = route('role.appointments.no-show', ['roleSlug' => $roleSlug, 'appointment' => $this->appointment->id]);

        $this->actingAs($admin)
            ->get(route('role.appointments.show', ['roleSlug' => $roleSlug, 'id' => $this->appointment->id]))
            ->assertOk()->assertSee('Mark as No Show')->assertSee($noShowUrl, false);
        $this->actingAs($admin)
            ->get(route('role.appointments.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSeeInOrder(['Mark as No Show', 'aria-label="Manage '.$this->appointment->appointment_code.'"'])
            ->assertSee($noShowUrl, false);

        $this->actingAs($admin)->patch($noShowUrl)->assertSessionHas('success');
        $appointment = $this->appointment->fresh();
        $this->assertSame('no_show', $appointment->statusOption->key);
        $this->assertNotNull($appointment->no_show_at);
        $this->assertSame($admin->id, $appointment->no_show_by);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'action' => 'no_show',
            'changed_by_user_id' => $admin->id,
        ]);
    }

    public function test_past_confirmed_appointment_with_consultation_cannot_be_marked_no_show_even_without_appointment_checkin_timestamp(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-15 10:00:00', 'Asia/Yangon'));
        $this->appointment->update(['status_option_id' => $this->statuses['confirmed']->id]);
        $visitCategory = MasterDataCategory::create([
            'key' => 'visit-status',
            'name' => 'Visit Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);
        $waitingStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => 'waiting',
            'value' => 'Waiting',
            'label' => 'Waiting',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $visit = PatientVisit::create([
            'visit_code' => 'VIS-LEGACY-CONSULTED',
            'patient_id' => $this->appointment->patient_id,
            'appointment_id' => $this->appointment->id,
            'doctor_profile_id' => $this->appointment->doctor_profile_id,
            'visit_date' => $this->appointment->appointment_date->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $waitingStatus->id,
            'checked_in_at' => null,
        ]);
        Consultation::create([
            'consultation_code' => 'CON-LEGACY-CONSULTED',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $this->appointment->doctor_profile_id,
            'consulted_at' => '2026-12-14 09:10:00',
        ]);
        $noShowUrl = route('role.appointments.no-show', [
            'roleSlug' => 'appointment-status-admin',
            'appointment' => $this->appointment->id,
        ]);

        $this->actingAs($this->actor)
            ->get(route('role.appointments.show', ['roleSlug' => 'appointment-status-admin', 'id' => $this->appointment->id]))
            ->assertOk()
            ->assertDontSee($noShowUrl, false);
        $this->actingAs($this->actor)
            ->patch($noShowUrl)
            ->assertRedirect()
            ->assertSessionHas('error', 'A checked-in appointment cannot be marked as no show.');
        $this->assertSame('confirmed', $this->appointment->fresh()->statusOption->key);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    public function test_unauthenticated_users_cannot_access_appointment_routes(): void
    {
        $this->get(route('role.appointments.index', ['roleSlug' => 'appointment-status-admin']))
            ->assertRedirect(route('login'));

        $this->get(route('role.appointments.show', [
            'roleSlug' => 'appointment-status-admin',
            'id' => $this->appointment->id,
        ]))->assertRedirect(route('login'));

        $this->patch(route('role.appointments.confirm', [
            'roleSlug' => 'appointment-status-admin',
            'appointment' => $this->appointment->id,
        ]))->assertRedirect(route('login'));
    }

    public function test_user_without_specific_permissions_cannot_bypass_status_endpoints(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'View Only Appointment User',
            'guard_name' => 'web',
        ]);
        $viewPermission = Permission::firstOrCreate([
            'name' => 'appointments.view',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($viewPermission);

        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->patch(route('role.appointments.confirm', [
                'roleSlug' => 'view-only-appointment-user',
                'appointment' => $this->appointment->id,
            ]))->assertForbidden();

        $this->actingAs($user)
            ->patch(route('role.appointments.cancel', [
                'roleSlug' => 'view-only-appointment-user',
                'appointment' => $this->appointment->id,
            ]), ['cancellation_reason' => 'Direct bypass attempt'])
            ->assertForbidden();

        $this->appointment->refresh();
        $this->assertSame('pending', $this->appointment->statusOption->key);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    public function test_hospital_admin_and_receptionist_permissions_control_direct_actions(): void
    {
        foreach (['Hospital Admin', 'Receptionist'] as $roleName) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            foreach (['appointments.view', 'appointments.update', 'appointments.cancel'] as $permissionName) {
                $permission = Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web',
                ]);
                $role->givePermissionTo($permission);
            }

            $user = User::factory()->create();
            $user->assignRole($role);
            $slug = strtolower(str_replace(' ', '-', $roleName));

            $appointment = Appointment::create([
                'appointment_code' => 'APT-ROLE-'.str()->random(8),
                'patient_id' => $this->appointment->patient_id,
                'doctor_profile_id' => $this->appointment->doctor_profile_id,
                'appointment_date' => '2026-12-14',
                'start_time' => '11:00:00',
                'end_time' => '11:30:00',
                'status_option_id' => $this->statuses['pending']->id,
                'booking_channel' => 'receptionist',
            ]);

            $this->actingAs($user)
                ->get(route('role.appointments.show', [
                    'roleSlug' => $slug,
                    'id' => $appointment->id,
                ]))->assertOk();

            $this->actingAs($user)
                ->patch(route('role.appointments.confirm', [
                    'roleSlug' => $slug,
                    'appointment' => $appointment->id,
                ]))->assertRedirect();

            $appointment->refresh();
            $this->assertSame('confirmed', $appointment->statusOption->key);
        }
    }
}
