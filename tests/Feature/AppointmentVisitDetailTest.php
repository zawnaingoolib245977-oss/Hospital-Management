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

class AppointmentVisitDetailTest extends TestCase
{
    use RefreshDatabase;

    private const DOCTOR_ROLE_NAME = 'Visit Detail Doctor';

    private const DOCTOR_SLUG = 'visit-detail-doctor';

    private const RECEPTIONIST_ROLE_NAME = 'Visit Detail Receptionist';

    private const RECEPTIONIST_SLUG = 'visit-detail-receptionist';

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    private User $receptionist;

    private Patient $patient;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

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
            $this->appointmentStatuses[$key] = MasterDataItem::create([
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

        $this->waitingStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::WAITING_KEY,
            'value' => 'Waiting',
            'label' => 'Waiting',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $department = Department::create([
            'department_code' => 'DEP-VISIT-DETAIL',
            'name' => 'Visit Detail Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();
        $this->doctor = $this->makeDoctor(
            $this->doctorUser,
            $department,
            $activeStatus,
            'EMP-VISIT-DETAIL-DOCTOR',
            'LIC-VISIT-DETAIL-DOCTOR',
        );

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctor = $this->makeDoctor(
            $this->otherDoctorUser,
            $department,
            $activeStatus,
            'EMP-VISIT-DETAIL-OTHER',
            'LIC-VISIT-DETAIL-OTHER',
        );

        $doctorRole = Role::firstOrCreate([
            'name' => self::DOCTOR_ROLE_NAME,
            'guard_name' => 'web',
        ]);
        foreach (['appointments.view', 'appointments.update', 'appointments.cancel', 'visits.create'] as $permissionName) {
            $doctorRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->doctorUser->assignRole($doctorRole);
        $this->otherDoctorUser->assignRole($doctorRole);

        $receptionistRole = Role::firstOrCreate([
            'name' => self::RECEPTIONIST_ROLE_NAME,
            'guard_name' => 'web',
        ]);
        $receptionistRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'appointments.view',
            'guard_name' => 'web',
        ]));

        $this->receptionist = User::factory()->create();
        $this->receptionist->assignRole($receptionistRole);

        $this->patient = Patient::create([
            'patient_code' => 'PT-VISIT-DETAIL',
            'full_name' => 'Visit Detail Patient',
        ]);
    }

    public function test_appointment_detail_displays_linked_patient_visit_information(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, 4);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::DOCTOR_SLUG,
                'id' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSeeText('Patient Visit')
            ->assertSeeText('Queue Number')
            ->assertSeeText('Visit Date')
            ->assertSeeText('Visit Status')
            ->assertSeeText('Checked-in Time')
            ->assertSee('>4<', false)
            ->assertSeeText('Waiting')
            ->assertSeeText($visit->visit_date->format('M d, Y'))
            ->assertSeeText($visit->checked_in_at->format('M d, Y g:i A'))
            ->assertViewHas('appointment', function (Appointment $loaded) use ($visit): bool {
                return $loaded->relationLoaded('visit')
                    && $loaded->visit?->is($visit)
                    && $loaded->visit->relationLoaded('patient')
                    && $loaded->visit->relationLoaded('statusOption')
                    && $loaded->visit->relationLoaded('consultation');
            });
    }

    public function test_appointment_without_a_visit_displays_normally(): void
    {
        $appointment = $this->makeAppointment($this->doctor);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::DOCTOR_SLUG,
                'id' => $appointment->id,
            ]))
            ->assertOk()
            ->assertDontSeeText('Patient Visit')
            ->assertSeeText($appointment->appointment_code)
            ->assertViewHas('appointment', function (Appointment $loaded): bool {
                return $loaded->relationLoaded('visit') && $loaded->visit === null;
            });
    }

    public function test_doctor_can_view_their_own_appointment(): void
    {
        $appointment = $this->makeAppointment($this->doctor);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::DOCTOR_SLUG,
                'id' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSeeText($appointment->appointment_code);
    }

    public function test_doctor_cannot_view_another_doctors_appointment_by_direct_url(): void
    {
        $appointment = $this->makeAppointment($this->otherDoctor);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::DOCTOR_SLUG,
                'id' => $appointment->id,
            ]))
            ->assertForbidden();
    }

    public function test_each_doctor_appointment_list_is_scoped_to_the_linked_doctor_profile(): void
    {
        $doctorAAppointment = $this->makeAppointment($this->doctor);
        $doctorBAppointment = $this->makeAppointment($this->otherDoctor);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertSeeText($doctorAAppointment->appointment_code)
            ->assertDontSeeText($doctorBAppointment->appointment_code)
            ->assertViewHas('appointments', fn ($appointments): bool => $appointments->getCollection()->modelKeys() === [$doctorAAppointment->id])
            ->assertViewHas('appointmentSummaryCounts', fn (array $counts): bool => $counts['total_matching'] === 1);

        $this->actingAs($this->otherDoctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertSeeText($doctorBAppointment->appointment_code)
            ->assertDontSeeText($doctorAAppointment->appointment_code)
            ->assertViewHas('appointments', fn ($appointments): bool => $appointments->getCollection()->modelKeys() === [$doctorBAppointment->id]);
    }

    public function test_doctor_cannot_change_another_doctors_appointment(): void
    {
        $appointment = $this->makeAppointment($this->otherDoctor);

        $this->actingAs($this->doctorUser)
            ->patch(route('role.appointments.confirm', [
                'roleSlug' => self::DOCTOR_SLUG,
                'appointment' => $appointment->id,
            ]))
            ->assertForbidden();

        $this->patch(route('role.appointments.cancel', [
            'roleSlug' => self::DOCTOR_SLUG,
            'appointment' => $appointment->id,
        ]), ['cancellation_reason' => 'Patient requested cancellation.'])
            ->assertForbidden();

        $this->patch(route('role.appointments.check-in', [
            'roleSlug' => self::DOCTOR_SLUG,
            'appointment' => $appointment->id,
        ]))
            ->assertForbidden();

        $this->assertSame('confirmed', $appointment->fresh()->statusOption->key);
        $this->assertDatabaseCount('patient_visits', 0);
    }

    public function test_other_authorized_roles_retain_existing_access(): void
    {
        $doctorAppointment = $this->makeAppointment($this->doctor);
        $otherDoctorAppointment = $this->makeAppointment($this->otherDoctor);

        $this->actingAs($this->receptionist)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::RECEPTIONIST_SLUG,
                'id' => $doctorAppointment->id,
            ]))
            ->assertOk()
            ->assertSeeText($doctorAppointment->appointment_code);

        $this->actingAs($this->receptionist)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::RECEPTIONIST_SLUG,
                'id' => $otherDoctorAppointment->id,
            ]))
            ->assertOk()
            ->assertSeeText($otherDoctorAppointment->appointment_code);
    }

    private function makeDoctor(
        User $user,
        Department $department,
        MasterDataItem $activeStatus,
        string $employeeCode,
        string $licenseNumber,
    ): DoctorProfile {
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => $employeeCode,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $licenseNumber,
            'consultation_fee' => 100,
        ]);
    }

    private function makeAppointment(DoctorProfile $doctor): Appointment
    {
        return Appointment::create([
            'appointment_code' => 'APT-VISIT-'.str()->random(8),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['confirmed']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->receptionist->id,
        ]);
    }

    private function makeVisit(Appointment $appointment, DoctorProfile $doctor, int $queueNumber): PatientVisit
    {
        return PatientVisit::create([
            'visit_code' => 'VIS-'.str()->random(10),
            'patient_id' => $this->patient->id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => '2026-12-14',
            'queue_number' => $queueNumber,
            'status_option_id' => $this->waitingStatus->id,
            'checked_in_at' => '2026-12-14 09:05:00',
            'created_by' => $this->receptionist->id,
        ]);
    }
}
