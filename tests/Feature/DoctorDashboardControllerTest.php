<?php

namespace Tests\Feature;

use App\Models\Appointment;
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
use App\Services\PatientVisit\PatientVisitCheckInService;
use App\Services\VisitStatusResolver;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DoctorDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private MasterDataItem $activeStatus;

    private Role $doctorRole;

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 12, 10, 0, 0, 'Asia/Yangon'));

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

        $visitCategory = MasterDataCategory::create([
            'key' => VisitStatusResolver::CATEGORY_KEY,
            'name' => 'Visit Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
            $this->visitStatuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $visitCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $this->department = Department::create([
            'department_code' => 'DEP-DASHBOARD',
            'name' => 'Dashboard Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctorRole = Role::create([
            'name' => 'Doctor',
            'guard_name' => 'web',
        ]);

        foreach ([
            'appointments.view',
            'consultations.view',
            'consultations.create',
            'consultations.update',
        ] as $permissionName) {
            $this->doctorRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->doctorUser = User::factory()->create();
        $this->doctorUser->assignRole($this->doctorRole);
        $this->doctor = $this->makeDoctor(
            $this->doctorUser,
            'EMP-DASHBOARD-OWN',
            'LIC-DASHBOARD-OWN'
        );

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctorUser->assignRole($this->doctorRole);
        $this->otherDoctor = $this->makeDoctor(
            $this->otherDoctorUser,
            'EMP-DASHBOARD-OTHER',
            'LIC-DASHBOARD-OTHER'
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_doctor_dashboard_renders_only_the_authenticated_doctors_workload(): void
    {
        $otherDepartment = Department::create([
            'department_code' => 'DEP-DASHBOARD-OTHER',
            'name' => 'Other Doctor Department',
            'status_option_id' => $this->activeStatus->id,
        ]);
        $this->otherDoctor->staff()->update(['department_id' => $otherDepartment->id]);

        $ownWaiting = $this->makeVisit(
            $this->doctor,
            VisitStatusResolver::WAITING_KEY,
            1,
            'confirmed'
        );

        $ownInConsultation = $this->makeVisit(
            $this->doctor,
            VisitStatusResolver::IN_CONSULTATION_KEY,
            2,
            'confirmed'
        );

        $this->makeVisit(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY,
            3,
            'completed'
        );

        $ownUpcoming = $this->makeAppointment(
            $this->doctor,
            '2026-12-13',
            'confirmed'
        );

        Consultation::create([
            'consultation_code' => 'CON-DASHBOARD-OWN',
            'patient_visit_id' => $ownInConsultation->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->doctorUser->id,
        ]);

        $otherWaiting = $this->makeVisit(
            $this->otherDoctor,
            VisitStatusResolver::WAITING_KEY,
            1,
            'confirmed'
        );

        $otherInConsultation = $this->makeVisit(
            $this->otherDoctor,
            VisitStatusResolver::IN_CONSULTATION_KEY,
            2,
            'confirmed'
        );

        $this->makeAppointment(
            $this->otherDoctor,
            '2026-12-13',
            'confirmed'
        );

        Consultation::create([
            'consultation_code' => 'CON-DASHBOARD-OTHER',
            'patient_visit_id' => $otherInConsultation->id,
            'doctor_profile_id' => $this->otherDoctor->id,
            'consulted_at' => now()->addMinute(),
            'created_by' => $this->otherDoctorUser->id,
        ]);

        $response = $this->actingAs($this->doctorUser)
            ->get($this->dashboardUrl());

        $response->assertOk();
        $response->assertSeeText('Doctor Overview');
        $response->assertSeeText($this->department->name);
        $response->assertDontSeeText('Other Doctor Department');
        $response->assertSeeText("Today's Appointments");
        $response->assertSeeText("Waiting Queue");
        $response->assertSeeText('Upcoming Appointments');
        $response->assertSeeText('Recent Consultations');
        $response->assertSeeText($ownWaiting->patient->full_name);
        $response->assertSeeText($ownWaiting->appointment->appointment_code);
        $response->assertSeeText('CON-DASHBOARD-OWN');
        $response->assertSeeText('Start Consultation');
        $response->assertSee(route('role.consultations.start', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->doctorRole),
            'patientVisit' => $ownWaiting->id,
        ]), false);

        $response->assertViewHas('doctor', fn ($doctor): bool => $doctor->id === $this->doctor->id);
        $response->assertViewHas('doctorDashboard', fn (array $data): bool => $data['doctor']->id === $this->doctor->id);
        $response->assertViewHas('todayWaitingQueue', fn ($queue): bool => $queue->pluck('id')->all() === [$ownWaiting->id]);
        $response->assertViewHas('waitingCount', 1);
        $response->assertViewHas('inConsultationCount', 1);
        $response->assertViewHas('completedTodayCount', 1);
        $response->assertViewHas(
            'todayAppointmentSummary',
            fn (array $summary): bool => $summary['total'] === 3
        );
        $response->assertViewHas('upcomingAppointments', fn ($appointments): bool => $appointments->pluck('id')->all() === [$ownUpcoming->id]);
        $response->assertViewHas('recentConsultations', fn ($consultations): bool => $consultations->pluck('consultation_code')->all() === ['CON-DASHBOARD-OWN']);

        $response->assertViewHas(
            'todayWaitingQueue',
            fn ($queue): bool => ! $queue->pluck('id')->contains($otherWaiting->id)
        );

        $stats = $response->viewData('stats');

        $this->assertSame(
            ['Waiting Patients', 'In Consultation', 'Completed Today', "Today's Appointments"],
            array_column($stats, 'label')
        );
        $this->assertSame([1, 1, 1, 3], array_column($stats, 'value'));
        $this->assertFalse($response->viewData('isSuperAdmin'));
    }

    public function test_doctor_dashboard_shows_the_authenticated_doctors_own_consultation_fee_in_mmk(): void
    {
        $this->doctor->forceFill(['consultation_fee' => '125000.50'])->save();
        $this->otherDoctor->forceFill(['consultation_fee' => '987654.00'])->save();

        $this->actingAs($this->doctorUser)
            ->get($this->dashboardUrl())
            ->assertOk()
            ->assertSeeText('My Consultation Fee')
            ->assertSeeText('125,000.50 MMK')
            ->assertSeeText('Read only')
            ->assertDontSeeText('987,654.00 MMK');
    }

    public function test_public_doctor_listing_shows_department_separately_from_specialization(): void
    {
        $this->doctor->update(['specialization' => 'Family Medicine']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText($this->department->name)
            ->assertSeeText('Family Medicine')
            ->assertSeeText('Department:');
    }

    public function test_doctor_cannot_request_another_doctors_consultation_fee(): void
    {
        $this->doctor->forceFill(['consultation_fee' => '125000.50'])->save();
        $this->otherDoctor->forceFill(['consultation_fee' => '987654.00'])->save();

        $this->actingAs($this->doctorUser)
            ->get($this->dashboardUrl().'?'.http_build_query([
                'doctor_id' => $this->otherDoctor->id,
                'doctor_profile_id' => $this->otherDoctor->id,
            ]))
            ->assertOk()
            ->assertSeeText('125,000.50 MMK')
            ->assertDontSeeText('987,654.00 MMK');

        $this->get(route('role.doctors.show', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->doctorRole),
            'doctor' => $this->otherDoctor->id,
        ]))->assertForbidden();
    }

    public function test_unconfigured_doctor_fee_is_not_rendered_as_zero_mmk(): void
    {
        $this->doctor->forceFill(['consultation_fee' => 0])->save();

        $this->actingAs($this->doctorUser)
            ->get($this->dashboardUrl())
            ->assertOk()
            ->assertSeeText('Not configured')
            ->assertDontSeeText('0.00 MMK');
    }

    public function test_doctor_has_no_consultation_fee_management_permissions(): void
    {
        $this->assertFalse($this->doctorUser->can('doctors.manage'));
        $this->assertFalse($this->doctorUser->can('create', DoctorProfile::class));
        $this->assertFalse($this->doctorUser->can('update', $this->doctor));
        $this->assertFalse($this->doctorUser->can('delete', $this->doctor));

        $this->actingAs($this->doctorUser)
            ->get(route('role.doctors.edit', [
                'roleSlug' => AdminDashboardAccess::slugFor($this->doctorRole),
                'doctor' => $this->doctor->id,
            ]))
            ->assertForbidden();
    }

    public function test_doctor_dashboard_ignores_doctor_identifiers_from_request_parameters(): void
    {
        $otherWaiting = $this->makeVisit(
            $this->otherDoctor,
            VisitStatusResolver::WAITING_KEY,
            1,
            'confirmed'
        );

        $otherUpcoming = $this->makeAppointment(
            $this->otherDoctor,
            '2026-12-13',
            'confirmed'
        );

        $response = $this->actingAs($this->doctorUser)
            ->get($this->dashboardUrl().'?'.http_build_query([
                'doctor_id' => $this->otherDoctor->id,
                'doctor_profile_id' => $this->otherDoctor->id,
                'user_id' => $this->otherDoctorUser->id,
                'id' => $this->otherDoctor->id,
            ]));

        $response->assertOk();

        $response->assertViewHas('doctor', fn ($doctor): bool => $doctor->id === $this->doctor->id);
        $response->assertViewHas('doctorDashboard', fn (array $data): bool => $data['doctor']->id === $this->doctor->id);
        $response->assertViewHas('waitingCount', 0);
        $response->assertViewHas('inConsultationCount', 0);
        $response->assertViewHas('completedTodayCount', 0);
        $response->assertViewHas('todayWaitingQueue', fn ($queue): bool => $queue->isEmpty());
        $response->assertViewHas('upcomingAppointments', fn ($appointments): bool => $appointments->isEmpty());
        $response->assertViewHas('recentConsultations', fn ($consultations): bool => $consultations->isEmpty());

        $this->assertFalse(
            $response->viewData('todayWaitingQueue')->pluck('id')->contains($otherWaiting->id)
        );
        $this->assertFalse(
            $response->viewData('upcomingAppointments')->pluck('id')->contains($otherUpcoming->id)
        );
    }

    public function test_checked_in_waiting_visit_appears_only_on_its_assigned_doctors_dashboard(): void
    {
        $appointment = $this->makeAppointment($this->doctor, '2026-12-12', 'confirmed');
        $receptionist = User::factory()->create();

        $result = app(PatientVisitCheckInService::class)->checkIn($appointment->id, $receptionist);

        $this->assertTrue($result->checkedIn);
        $this->assertNotNull($result->visit);
        $this->assertSame($this->doctor->id, (int) $result->visit->doctor_profile_id);
        $this->assertSame('2026-12-12', $result->visit->visit_date->toDateString());
        $this->assertSame(VisitStatusResolver::WAITING_KEY, $result->visit->statusOption->key);
        $this->assertDatabaseCount('patient_visits', 1);

        $assignedDoctorResponse = $this->actingAs($this->doctorUser)->get($this->dashboardUrl());
        $assignedDoctorResponse->assertOk()
            ->assertSeeText($appointment->patient->full_name)
            ->assertViewHas('todayWaitingQueue', fn ($queue): bool => $queue->modelKeys() === [$result->visit->id]);

        $otherDoctorResponse = $this->actingAs($this->otherDoctorUser)->get($this->dashboardUrl());
        $otherDoctorResponse->assertOk()
            ->assertDontSeeText($appointment->patient->full_name)
            ->assertViewHas('todayWaitingQueue', fn ($queue): bool => $queue->isEmpty());

        $this->assertDatabaseCount('patient_visits', 1);
    }

    public function test_no_show_appointment_visits_are_excluded_from_the_doctors_active_queue(): void
    {
        $noShowVisit = $this->makeVisit(
            $this->doctor,
            VisitStatusResolver::WAITING_KEY,
            1,
            'no_show',
        );

        $response = $this->actingAs($this->doctorUser)
            ->get($this->dashboardUrl());

        $response->assertOk()
            ->assertViewHas('waitingCount', 0)
            ->assertViewHas('todayWaitingQueue', fn ($queue): bool => $queue->isEmpty())
            ->assertViewHas('todayAppointmentSummary', fn (array $summary): bool => $summary['no_show'] === 1);

        $this->assertNotContains($noShowVisit->id, $response->viewData('todayWaitingQueue')->modelKeys());
    }

    public function test_non_doctor_hospital_dashboard_branch_is_preserved(): void
    {
        $patientsView = Permission::create([
            'name' => 'patients.view',
            'guard_name' => 'web',
        ]);

        $hospitalAdminRole = Role::create([
            'name' => 'Hospital Admin',
            'guard_name' => 'web',
        ]);
        $hospitalAdminRole->givePermissionTo($patientsView);

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        Patient::create([
            'patient_code' => 'PT-DASHBOARD-HOSPITAL',
            'full_name' => 'Hospital Dashboard Patient',
        ]);

        $response = $this->actingAs($hospitalAdmin)
            ->get(route('role.dashboard', [
                'roleSlug' => AdminDashboardAccess::slugFor($hospitalAdminRole),
            ]));

        $response->assertOk();
        $response->assertViewMissing('doctorDashboard');
        $response->assertViewHas('activeRole', fn ($role): bool => $role->name === 'Hospital Admin');
        $response->assertViewHas('canViewPatients', true);
        $response->assertViewHas('isSuperAdmin', false);

        $this->assertContains('Total Patients', array_column($response->viewData('stats'), 'label'));
    }

    public function test_super_admin_dashboard_branch_is_preserved(): void
    {
        $manageSystemPermissions = Permission::create([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);

        $superAdminRole = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdminRole->givePermissionTo($manageSystemPermissions);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($superAdminRole);

        $response = $this->actingAs($superAdmin)
            ->get(route('role.dashboard', [
                'roleSlug' => AdminDashboardAccess::slugFor($superAdminRole),
            ]));

        $response->assertOk();
        $response->assertViewMissing('doctorDashboard');
        $response->assertViewHas('isSuperAdmin', true);

        $this->assertSame(
            ['Total Users', 'System Roles', 'System Permissions'],
            array_column($response->viewData('stats'), 'label'
        ));
    }

    private function dashboardUrl(): string
    {
        return route('role.dashboard', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->doctorRole),
        ]);
    }

    private function makeDoctor(
        User $user,
        string $employeeCode,
        string $licenseNumber
    ): DoctorProfile {
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => $employeeCode,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $licenseNumber,
            'consultation_fee' => 100,
        ]);
    }

    private function makeVisit(
        DoctorProfile $doctor,
        string $visitStatusKey,
        int $queueNumber,
        string $appointmentStatusKey
    ): PatientVisit {
        $appointment = $this->makeAppointment($doctor, '2026-12-12', $appointmentStatusKey);

        return PatientVisit::create([
            'visit_code' => 'VIS-DASHBOARD-'.str()->random(10),
            'patient_id' => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => '2026-12-12',
            'queue_number' => $queueNumber,
            'status_option_id' => $this->visitStatuses[$visitStatusKey]->id,
            'checked_in_at' => now(),
            'created_by' => $doctor->staff?->user_id,
        ]);
    }

    private function makeAppointment(
        DoctorProfile $doctor,
        string $appointmentDate,
        string $appointmentStatusKey
    ): Appointment {
        $patient = Patient::create([
            'patient_code' => 'PT-DASHBOARD-'.str()->random(8),
            'full_name' => 'Dashboard Patient '.str()->random(5),
        ]);

        return Appointment::create([
            'appointment_code' => 'APT-DASHBOARD-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $appointmentDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses[$appointmentStatusKey]->id,
            'booking_channel' => 'receptionist',
            'created_by' => $doctor->staff?->user_id,
        ]);
    }
}
