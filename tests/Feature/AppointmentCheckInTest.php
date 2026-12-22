<?php

namespace Tests\Feature;

use App\Models\Appointment;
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
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentCheckInTest extends TestCase
{
    use RefreshDatabase;

    private const ROLE_SLUG = 'appointment-checkin-receptionist';

    private const ROLE_NAME = 'Appointment Checkin Receptionist';

    private User $actor;

    private Patient $patient;

    private DoctorProfile $doctor;

    /** @var array<string, MasterDataItem> */
    private array $statuses = [];

    private MasterDataItem $waitingStatus;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();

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

        $visitCategory = MasterDataCategory::create([
            'key' => VisitStatusResolver::CATEGORY_KEY,
            'name' => 'Visit Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
            $visitStatus = MasterDataItem::create([
                'master_data_category_id' => $visitCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);

            if ($key === VisitStatusResolver::WAITING_KEY) {
                $this->waitingStatus = $visitStatus;
            }
        }

        $department = Department::create([
            'department_code' => 'DEP-CHECKIN-FEATURE',
            'name' => 'Check-in Feature Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Check-in Feature Doctor',
            'employee_code' => 'EMP-CHECKIN-FEATURE',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-CHECKIN-FEATURE',
            'consultation_fee' => 100,
        ]);

        $this->patient = Patient::create([
            'patient_code' => 'PT-CHECKIN-FEATURE',
            'full_name' => 'Check-in Feature Patient',
        ]);

        $role = Role::firstOrCreate([
            'name' => self::ROLE_NAME,
            'guard_name' => 'web',
        ]);

        foreach (['appointments.view', 'appointments.update', 'visits.create', 'visits.view'] as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        $this->actor = User::factory()->create();
        $this->actor->assignRole($role);
    }

    public function test_authorized_user_can_check_in_a_confirmed_appointment(): void
    {
        $appointment = $this->makeAppointment($this->statuses['confirmed']);

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertRedirect(route('role.patient-visits.index', [
                'roleSlug' => self::ROLE_SLUG,
                'visit_date' => '2026-12-14',
                'doctor_profile_id' => $this->doctor->id,
                'status' => 'waiting',
            ]))
            ->assertSessionHas('success', 'Patient checked in successfully and added to the waiting queue.');

        $appointment->refresh();

        $this->assertNotNull($appointment->checked_in_at);
        $this->assertSame('confirmed', $appointment->statusOption->key);

        $visit = PatientVisit::query()
            ->where('appointment_id', $appointment->id)
            ->firstOrFail();

        $this->assertSame($this->patient->id, (int) $visit->patient_id);
        $this->assertSame($this->doctor->id, (int) $visit->doctor_profile_id);
        $this->assertSame($this->waitingStatus->id, (int) $visit->status_option_id);
        $this->assertSame($this->actor->id, (int) $visit->created_by);
        $this->assertSame(1, $visit->queue_number);
        $this->assertSame('2026-12-14', $visit->visit_date->toDateString());
        $this->assertNotNull($visit->checked_in_at);
        $this->assertDatabaseCount('patient_visits', 1);

        $activeQueue = app(\App\Services\PatientQueues::class)->getPaginatedQueue(
            ['visit_date' => '2026-12-14'],
            $this->actor,
        );
        $this->assertSame([$visit->id], $activeQueue->getCollection()->modelKeys());

        $this->get(route('role.patient-visits.index', [
            'roleSlug' => self::ROLE_SLUG,
            'visit_date' => '2026-12-14',
            'doctor_profile_id' => $this->doctor->id,
            'status' => 'waiting',
        ]))
            ->assertOk()
            ->assertSeeText($this->patient->full_name)
            ->assertSeeText($this->doctor->staff->full_name)
            ->assertSeeText('Waiting');
    }

    public function test_check_in_queue_numbers_still_increment_from_the_existing_doctor_date_sequence(): void
    {
        $firstAppointment = $this->makeAppointment($this->statuses['confirmed']);
        $secondAppointment = $this->makeAppointment($this->statuses['confirmed']);

        foreach ([$firstAppointment, $secondAppointment] as $appointment) {
            $this->actingAs($this->actor)
                ->patch(route('role.appointments.check-in', [
                    'roleSlug' => self::ROLE_SLUG,
                    'appointment' => $appointment->id,
                ]))
                ->assertRedirect();
        }

        $this->assertSame(
            [1, 2],
            PatientVisit::query()
                ->where('doctor_profile_id', $this->doctor->id)
                ->whereDate('visit_date', '2026-12-14')
                ->orderBy('queue_number')
                ->pluck('queue_number')
                ->map(fn ($number) => (int) $number)
                ->all(),
        );
    }

    public function test_user_without_visits_create_permission_cannot_check_in(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'Appointment Viewer Without Visits',
            'guard_name' => 'web',
        ]);

        $permission = Permission::firstOrCreate([
            'name' => 'appointments.view',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $user->assignRole($role);

        $appointment = $this->makeAppointment($this->statuses['confirmed']);

        $this->actingAs($user)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => 'appointment-viewer-without-visits',
                'appointment' => $appointment->id,
            ]))
            ->assertForbidden();

        $appointment->refresh();

        $this->assertNull($appointment->checked_in_at);
        $this->assertDatabaseCount('patient_visits', 0);
    }

    public function test_only_confirmed_appointments_can_be_checked_in(): void
    {
        $appointment = $this->makeAppointment($this->statuses['pending']);

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Only confirmed appointments can be checked in.');

        $appointment->refresh();

        $this->assertNull($appointment->checked_in_at);
        $this->assertDatabaseCount('patient_visits', 0);
    }

    public function test_no_show_appointments_cannot_be_checked_in_or_added_to_the_waiting_queue(): void
    {
        $appointment = $this->makeAppointment($this->statuses['no_show']);

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Only confirmed appointments can be checked in.');

        $this->assertNull($appointment->fresh()->checked_in_at);
        $this->assertDatabaseCount('patient_visits', 0);
    }

    public function test_expired_appointments_cannot_be_checked_in(): void
    {
        $appointment = $this->makeAppointment($this->statuses['expired']);

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Only confirmed appointments can be checked in.');

        $this->assertNull($appointment->fresh()->checked_in_at);
        $this->assertDatabaseCount('patient_visits', 0);
    }

    public function test_checked_in_appointment_cannot_be_marked_no_show(): void
    {
        $appointment = $this->makeAppointment($this->statuses['confirmed']);

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('success');

        $this->patch(route('role.appointments.no-show', [
            'roleSlug' => self::ROLE_SLUG,
            'appointment' => $appointment->id,
        ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'A checked-in appointment cannot be marked as no show.');

        $this->assertSame('confirmed', $appointment->fresh()->statusOption->key);
        $this->assertDatabaseCount('patient_visits', 1);
    }

    public function test_confirmed_appointment_cannot_be_checked_in_twice(): void
    {
        $appointment = $this->makeAppointment($this->statuses['confirmed']);

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertSessionHas('success');

        $this->actingAs($this->actor)
            ->patch(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'A patient visit already exists for this appointment.');

        $this->assertDatabaseCount('patient_visits', 1);
    }

    public function test_check_in_button_only_shows_for_confirmed_appointments_not_checked_in(): void
    {
        $this->actingAs($this->actor);

        $confirmed = $this->makeAppointment($this->statuses['confirmed']);
        $checkInUrl = route('role.appointments.check-in', [
            'roleSlug' => self::ROLE_SLUG,
            'appointment' => $confirmed->id,
        ]);

        $this->get(route('role.appointments.show', [
            'roleSlug' => self::ROLE_SLUG,
            'id' => $confirmed->id,
        ]))
            ->assertOk()
            ->assertSeeText('Check In')
            ->assertSee($checkInUrl, false);

        $this->get(route('role.appointments.index', ['roleSlug' => self::ROLE_SLUG]))
            ->assertOk()
            ->assertSee($checkInUrl, false);

        $confirmed->update(['checked_in_at' => now()]);
        $noShowUrl = route('role.appointments.no-show', [
            'roleSlug' => self::ROLE_SLUG,
            'appointment' => $confirmed->id,
        ]);

        $this->get(route('role.appointments.show', [
            'roleSlug' => self::ROLE_SLUG,
            'id' => $confirmed->id,
        ]))
            ->assertOk()
            ->assertDontSee($checkInUrl, false)
            ->assertDontSee($noShowUrl, false);

        $this->get(route('role.appointments.index', ['roleSlug' => self::ROLE_SLUG]))
            ->assertOk()
            ->assertDontSee($checkInUrl, false)
            ->assertDontSee($noShowUrl, false);

        $pending = $this->makeAppointment($this->statuses['pending']);

        $this->get(route('role.appointments.show', [
            'roleSlug' => self::ROLE_SLUG,
            'id' => $pending->id,
        ]))
            ->assertOk()
            ->assertDontSee(route('role.appointments.check-in', [
                'roleSlug' => self::ROLE_SLUG,
                'appointment' => $pending->id,
            ]), false);
    }

    private function makeAppointment(MasterDataItem $status): Appointment
    {
        return Appointment::create([
            'appointment_code' => 'APT-CHECKIN-'.str()->random(10),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $status->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->actor->id,
        ]);
    }
}
