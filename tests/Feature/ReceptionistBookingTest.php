<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Tests\TestCase;

class ReceptionistBookingTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-14';

    private MasterDataItem $activeStatus;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    private Department $department;

    private DoctorProfile $doctor;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));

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

        $this->department = Department::create([
            'department_code' => 'DEP-BOOK',
            'name' => 'Booking Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Booking Doctor',
            'employee_code' => 'EMP-BOOK',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-BOOK',
            'consultation_fee' => 100,
        ]);

        DoctorSchedule::create([
            'doctor_profile_id' => $this->doctor->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    public function test_receptionist_can_render_booking_page(): void
    {
        $user = $this->makeReceptionist();

        $this->actingAs($user)
            ->get(route('role.appointments.create', ['roleSlug' => 'receptionist']).'?department_id='.$this->department->id)
            ->assertOk()
            ->assertSee('Create Appointment')
            ->assertSee('Booking Department')
            ->assertSee('Booking Doctor');
    }

    public function test_user_without_appointment_permission_is_forbidden(): void
    {
        $role = $this->makeRole('No Booking');
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.appointments.create', ['roleSlug' => 'no-booking']))
            ->assertForbidden();
    }

    public function test_existing_patient_booking_creates_receptionist_appointment(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Existing Patient');

        $this->actingAs($user)
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
            ]))
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $appointment = Appointment::query()->firstOrFail();

        $this->assertSame($patient->id, $appointment->patient_id);
        $this->assertSame($this->doctor->id, $appointment->doctor_profile_id);
        $this->assertSame('receptionist', $appointment->booking_channel);
        $this->assertSame($user->id, (int) $appointment->created_by);
        $this->assertSame($this->appointmentStatuses['pending']->id, $appointment->status_option_id);

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSee($appointment->appointment_code)
            ->assertSee($patient->full_name);
    }

    public function test_new_patient_booking_creates_patient_without_user_account(): void
    {
        $user = $this->makeReceptionist();
        $beforeUsers = User::count();

        $this->actingAs($user)
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'new',
                'full_name' => 'New Booking Patient',
                'phone' => '0912345678',
                'email' => 'new.booking@example.test',
            ]))
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $patient = Patient::where('email', 'new.booking@example.test')->firstOrFail();

        $this->assertNull($patient->user_id);
        $this->assertSame($beforeUsers, User::count());
        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'booking_channel' => 'receptionist',
        ]);
    }

    public function test_appointment_conflict_rolls_back_new_patient(): void
    {
        $user = $this->makeReceptionist();
        $existingPatient = $this->makePatient('Blocking Patient');

        Appointment::create([
            'appointment_code' => 'APT-BLOCK',
            'patient_id' => $existingPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $user->id,
        ]);

        $beforePatients = Patient::count();
        $beforeAppointments = Appointment::count();

        $this->actingAs($user)
            ->from(route('role.appointments.create', ['roleSlug' => 'receptionist']))
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'new',
                'full_name' => 'Must Roll Back',
                'phone' => '0999999999',
                'email' => 'rollback.booking@example.test',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors(['start_time']);

        $this->assertSame($beforePatients, Patient::count());
        $this->assertSame($beforeAppointments, Appointment::count());
        $this->assertDatabaseMissing('patients', ['email' => 'rollback.booking@example.test']);
    }

    public function test_past_slot_submission_is_rejected(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Past Slot Patient');

        $this->actingAs($user)
            ->from(route('role.appointments.create', ['roleSlug' => 'receptionist']))
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
                'appointment_date' => '2026-12-09',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'start_time' => 'The selected time slot is no longer available.',
            ]);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_appointment_index_lists_saved_appointments_and_links_to_create(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Listed Patient');

        Appointment::create([
            'appointment_code' => 'APT-LIST-001',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSee('Appointment Management')
            ->assertSee('APT-LIST-001')
            ->assertSee('Listed Patient')
            ->assertSee('Create Appointment');
    }

    private function makeReceptionist(): User
    {
        $role = $this->makeRole('Receptionist', [
            'appointments.create',
            'appointments.view',
            'patients.view',
            'patients.create',
        ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeRole(string $name, array $permissions = []): Role
    {
        $role = Role::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        return $role;
    }

    private function makePatient(string $name): Patient
    {
        return Patient::create([
            'user_id' => null,
            'patient_code' => 'PT-'.strtoupper(str()->random(8)),
            'full_name' => $name,
            'phone' => '0900000000',
            'email' => strtolower(str()->slug($name)).'@example.test',
        ]);
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'patient_mode' => 'existing',
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Routine checkup',
        ], $overrides);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();

        parent::tearDown();
    }
}
