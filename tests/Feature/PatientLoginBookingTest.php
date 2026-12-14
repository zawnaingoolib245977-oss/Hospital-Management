<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleBreak;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class PatientLoginBookingTest extends TestCase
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
            'department_code' => 'DEP-PATIENT',
            'name' => 'Patient Booking Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Patient Booking Doctor',
            'employee_code' => 'EMP-PATIENT',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-PATIENT',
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

    public function test_patient_can_log_in_and_is_redirected_to_the_public_homepage(): void
    {
        $user = $this->makePatientUser();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticatedAs($user);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('role.patient-bookings.create', ['roleSlug' => 'patient']), false);
    }

    public function test_failed_login_with_wrong_password_is_rejected(): void
    {
        $user = $this->makePatientUser();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = $this->makePatientUser(active: false);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_without_the_patient_role_cannot_open_patient_booking(): void
    {
        $role = Role::create(['name' => 'Nurse', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.patient-bookings.create', ['roleSlug' => 'nurse']))
            ->assertForbidden();
    }

    public function test_patient_without_a_linked_patient_record_is_blocked(): void
    {
        $user = $this->makePatientUser();

        $this->actingAs($user)
            ->get(route('role.patient-bookings.create', ['roleSlug' => 'patient']))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('role.patient-bookings.store', ['roleSlug' => 'patient']), $this->bookingPayload())
            ->assertSessionHasErrors('patient');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_deactivated_patient_session_cannot_book_appointments(): void
    {
        $user = $this->makePatientUser();
        $this->makeLinkedPatient($user);

        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('role.patient-bookings.create', ['roleSlug' => 'patient']))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('role.patient-bookings.store', ['roleSlug' => 'patient']), $this->bookingPayload())
            ->assertSessionHasErrors('patient');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_patient_with_exactly_one_linked_record_can_book_for_themselves(): void
    {
        $user = $this->makePatientUser();
        $patient = $this->makeLinkedPatient($user);

        $this->actingAs($user)
            ->get(route('role.patient-bookings.create', ['roleSlug' => 'patient']))
            ->assertOk()
            ->assertSee('Book Appointment')
            ->assertSee($patient->full_name);

        $this->actingAs($user)
            ->post(route('role.patient-bookings.store', ['roleSlug' => 'patient']), $this->bookingPayload())
            ->assertRedirect(route('role.patient-bookings.create', ['roleSlug' => 'patient']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $appointment = Appointment::query()->firstOrFail();

        $this->assertSame($patient->id, $appointment->patient_id);
        $this->assertSame($this->doctor->id, $appointment->doctor_profile_id);
        $this->assertSame('patient', $appointment->booking_channel);
        $this->assertSame($user->id, (int) $appointment->created_by);
        $this->assertSame($this->appointmentStatuses['pending']->id, $appointment->status_option_id);
    }

    public function test_submitted_foreign_patient_id_cannot_override_the_authenticated_patient(): void
    {
        $user = $this->makePatientUser();
        $ownPatient = $this->makeLinkedPatient($user);
        $otherPatient = $this->makePatient('Another Patient');

        $this->actingAs($user)
            ->post(route('role.patient-bookings.store', ['roleSlug' => 'patient']), $this->bookingPayload([
                'patient_id' => $otherPatient->id,
            ]))
            ->assertRedirect(route('role.patient-bookings.create', ['roleSlug' => 'patient']))
            ->assertSessionHasNoErrors();

        $appointment = Appointment::query()->firstOrFail();

        $this->assertSame($ownPatient->id, $appointment->patient_id);
        $this->assertNotSame($otherPatient->id, $appointment->patient_id);
    }

    public function test_patient_booking_rejects_a_slot_that_belongs_to_another_patient(): void
    {
        $user = $this->makePatientUser();
        $this->makeLinkedPatient($user);
        $otherPatient = $this->makePatient('Occupied Slot Patient');

        Appointment::create([
            'appointment_code' => 'APT-OCCUPIED',
            'patient_id' => $otherPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'guest',
        ]);

        $this->actingAs($user)
            ->post(route('role.patient-bookings.store', ['roleSlug' => 'patient']), $this->bookingPayload())
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_patient_booking_page_excludes_slots_occupied_by_the_authenticated_patient(): void
    {
        $user = $this->makePatientUser();
        $patient = $this->makeLinkedPatient($user);

        Appointment::create([
            'appointment_code' => 'APT-PATIENT-OCCUPIED',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'patient',
        ]);

        $this->actingAs($user)
            ->get(route('role.patient-bookings.create', [
                'roleSlug' => 'patient',
                'department_id' => $this->department->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
            ]))
            ->assertOk()
            ->assertViewHas('availableSlots', function (Collection $slots): bool {
                $values = collect($slots)->pluck('start_time')->all();

                return ! in_array('09:00:00', $values, true)
                    && in_array('09:30:00', $values, true);
            });
    }

    public function test_patient_booking_page_excludes_slots_blocked_in_doctor_schedule(): void
    {
        $user = $this->makePatientUser();
        $this->makeLinkedPatient($user);
        $schedule = DoctorSchedule::query()->where('doctor_profile_id', $this->doctor->id)->firstOrFail();
        DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => '09:00:00',
            'break_end_time' => '09:30:00',
            'label' => 'Doctor unavailable',
        ]);

        $this->actingAs($user)
            ->get(route('role.patient-bookings.create', [
                'roleSlug' => 'patient',
                'department_id' => $this->department->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
            ]))
            ->assertOk()
            ->assertViewHas('availableSlots', function (Collection $slots): bool {
                $values = collect($slots)->pluck('start_time')->all();

                return ! in_array('09:00:00', $values, true)
                    && in_array('09:30:00', $values, true);
            });
    }

    private function makePatientUser(bool $active = true): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Patient',
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create(['is_active' => $active]);
        $user->assignRole($role);

        return $user;
    }

    private function makeLinkedPatient(User $user): Patient
    {
        return Patient::create([
            'user_id' => $user->id,
            'patient_code' => 'PT-'.strtoupper(str()->random(8)),
            'full_name' => 'Linked Patient',
            'phone' => '0911111111',
            'email' => 'linked.patient@example.test',
        ]);
    }

    private function makePatient(string $name): Patient
    {
        return Patient::create([
            'user_id' => null,
            'patient_code' => 'PT-'.strtoupper(str()->random(8)),
            'full_name' => $name,
            'phone' => '0922222222',
            'email' => strtolower(str()->slug($name)).'@example.test',
        ]);
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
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
