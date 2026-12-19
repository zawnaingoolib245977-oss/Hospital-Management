<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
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
use App\Support\AdminDashboardAccess;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Tests\TestCase;

class ReceptionistDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private MasterDataItem $activeStatus;

    private DoctorProfile $doctorWithUser;

    private DoctorProfile $doctorWithoutUser;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();

        config(['hospital.timezone' => 'Asia/Yangon']);

        $now = CarbonImmutable::create(2026, 12, 13, 10, 0, 0, 'Asia/Yangon');
        CarbonImmutable::setTestNow($now);
        LaravelCarbon::setTestNow(LaravelCarbon::instance($now));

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
            'department_code' => 'DEP-RECEPT-FEAT',
            'name' => 'Outpatient Clinic',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $doctorUser = User::factory()->create([
            'first_name' => 'Aye',
            'last_name' => 'Min',
        ]);
        $staffWithUser = Staff::create([
            'user_id' => $doctorUser->id,
            'full_name' => 'Aye Min',
            'employee_code' => 'EMP-RECEPT-FEAT-1',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);
        $this->doctorWithUser = DoctorProfile::create([
            'staff_id' => $staffWithUser->id,
            'license_number' => 'LIC-RECEPT-FEAT-1',
            'consultation_fee' => 100,
        ]);

        $staffWithoutUser = Staff::create([
            'user_id' => null,
            'full_name' => 'Visiting Specialist',
            'employee_code' => 'EMP-RECEPT-FEAT-2',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);
        $this->doctorWithoutUser = DoctorProfile::create([
            'staff_id' => $staffWithoutUser->id,
            'license_number' => 'LIC-RECEPT-FEAT-2',
            'consultation_fee' => 120,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();

        parent::tearDown();
    }

    public function test_receptionist_dashboard_renders_all_front_desk_sections_through_base_dashboard(): void
    {
        $receptionist = $this->createUserWithRole('Receptionist', [
            'dashboard.view',
            'patients.view',
            'patients.create',
            'patients.update',
            'appointments.view',
            'appointments.create',
            'appointments.update',
            'appointments.cancel',
            'visits.view',
            'visits.create',
            'visits.update',
        ]);

        $today = '2026-12-13';

        $pendingAppointment = $this->makeAppointment($this->doctorWithUser, $today, 'pending', null, 'Pending Patient');
        $awaitingAppointment = $this->makeAppointment($this->doctorWithoutUser, $today, 'confirmed', null, 'Awaiting Checkin Patient');

        $waitingAppointment = $this->makeAppointment($this->doctorWithUser, $today, 'confirmed', now()->subMinutes(15), 'Waiting Queue Patient');
        $this->makeVisit($waitingAppointment, VisitStatusResolver::WAITING_KEY, 1, now()->subMinutes(15));

        $inConsultAppointment = $this->makeAppointment($this->doctorWithoutUser, $today, 'confirmed', now()->subMinutes(25), 'Consulting Queue Patient');
        $this->makeVisit($inConsultAppointment, VisitStatusResolver::IN_CONSULTATION_KEY, 1, now()->subMinutes(25));

        $this->makeAppointment($this->doctorWithUser, $today, 'completed', now()->subHour(), 'Completed Today Patient');

        $validGuest = $this->makeGuestPendingBooking(['submitted_full_name' => 'Valid Guest Request']);
        $this->makeGuestPendingBooking([
            'submitted_full_name' => 'Hidden Manual Review Guest',
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            'manual_verification_required' => true,
        ]);

        // Root /dashboard redirects to /receptionist/dashboard
        $this->actingAs($receptionist)
            ->get(route('dashboard'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'receptionist']));

        $response = $this->actingAs($receptionist)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']));

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewMissing('doctorDashboard')
            ->assertViewHas('receptionistDashboard');

        $response->assertSeeText('Receptionist Overview')
            ->assertSeeText('Front Desk Quick Actions')
            ->assertSeeText('New Appointment')
            ->assertSeeText('Register Patient')
            ->assertSeeText('Guest Requests')
            ->assertSeeText("Today's Appointments &amp; Check-In Status", false)
            ->assertSeeText("Today's Schedule &amp; Check-In Desk", false)
            ->assertSeeText("Today's Waiting Queue", false)
            ->assertSeeText('Currently In Consultation')
            ->assertSeeText('Pending Guest Bookings')
            ->assertSeeText('Appointment Trend')
            ->assertSeeText('Recently Registered Patients')
            ->assertSeeText('Pending Patient')
            ->assertSeeText('Awaiting Checkin Patient')
            ->assertSeeText('Waiting Queue Patient')
            ->assertSeeText('Consulting Queue Patient')
            ->assertSeeText('Visiting Specialist')
            ->assertSeeText('Valid Guest Request')
            ->assertDontSeeText('Hidden Manual Review Guest')
            ->assertDontSeeText('Start Consultation')
            ->assertDontSeeText('Recent User Registrations')
            ->assertDontSeeText('Medicine Expiry Monitoring');

        $response->assertSee(route('role.appointments.confirm', [
            'roleSlug' => 'receptionist',
            'appointment' => $pendingAppointment->id,
        ]), false);
        $response->assertSee(route('role.appointments.check-in', [
            'roleSlug' => 'receptionist',
            'appointment' => $awaitingAppointment->id,
        ]), false);
        $response->assertSee(route('role.guest-pending-bookings.show', [
            'roleSlug' => 'receptionist',
            'pending' => $validGuest->id,
        ]), false);

        $stats = $response->viewData('stats');
        $this->assertSame([
            "Today's Appointments",
            'Awaiting Check-In',
            'Checked In',
            'Pending Guest Bookings',
            'Waiting Patients',
            'In Consultation',
            'Total Patients',
        ], array_column($stats, 'label'));
        $this->assertSame([5, 1, 3, 1, 1, 1, 5], array_column($stats, 'value'));
    }

    public function test_receptionist_dashboard_hides_sections_and_actions_without_required_permissions(): void
    {
        $today = '2026-12-13';
        $pending = $this->makeAppointment($this->doctorWithUser, $today, 'pending', null, 'Hidden Pending');
        $confirmed = $this->makeAppointment($this->doctorWithUser, $today, 'confirmed', null, 'Hidden Confirmed');
        $checkedIn = $this->makeAppointment($this->doctorWithUser, $today, 'confirmed', now(), 'Hidden CheckedIn');
        $this->makeVisit($checkedIn, VisitStatusResolver::WAITING_KEY, 1);
        $this->makeGuestPendingBooking(['submitted_full_name' => 'Hidden Guest']);

        // 1. Patients view only
        $patientsOnly = $this->createUserWithRole('Receptionist', ['dashboard.view', 'patients.view']);
        $this->actingAs($patientsOnly)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSeeText('Recently Registered Patients')
            ->assertSeeText('Total Patients')
            ->assertDontSeeText("Today's Appointments &amp; Check-In Status", false)
            ->assertDontSeeText("Today's Waiting Queue", false)
            ->assertDontSeeText('Currently In Consultation')
            ->assertDontSeeText('Pending Guest Bookings')
            ->assertDontSeeText('Appointment Trend')
            ->assertDontSeeText('New Appointment')
            ->assertDontSeeText('Register Patient');

        // Reset role permissions to appointments.view only (no update/create/visits/patients)
        $role = Role::query()->where('name', 'Receptionist')->where('guard_name', 'web')->firstOrFail();
        $role->syncPermissions([
            Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'appointments.view', 'guard_name' => 'web']),
        ]);

        $appointmentsResponse = $this->actingAs($patientsOnly)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']));

        $appointmentsResponse->assertOk()
            ->assertSeeText("Today's Appointments &amp; Check-In Status", false)
            ->assertSeeText('Pending Guest Bookings')
            ->assertSeeText('Appointment Trend')
            ->assertDontSeeText("Today's Waiting Queue", false)
            ->assertDontSeeText('Currently In Consultation')
            ->assertDontSeeText('Recently Registered Patients')
            ->assertDontSeeText('New Appointment')
            ->assertDontSeeText('Register Patient')
            ->assertDontSee(route('role.appointments.confirm', [
                'roleSlug' => 'receptionist',
                'appointment' => $pending->id,
            ]), false)
            ->assertDontSee(route('role.appointments.check-in', [
                'roleSlug' => 'receptionist',
                'appointment' => $confirmed->id,
            ]), false);

        // 3. Visits view only (no appointments.view, no patients.view)
        $role->syncPermissions([
            Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'visits.view', 'guard_name' => 'web']),
        ]);

        $this->actingAs($patientsOnly)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSeeText("Today's Waiting Queue", false)
            ->assertSeeText('Currently In Consultation')
            ->assertDontSeeText('Front Desk Quick Actions')
            ->assertDontSeeText("Today's Appointments &amp; Check-In Status", false)
            ->assertDontSeeText('Pending Guest Bookings')
            ->assertDontSeeText('Appointment Trend')
            ->assertDontSeeText('Recently Registered Patients')
            ->assertDontSee(route('role.appointments.show', [
                'roleSlug' => 'receptionist',
                'id' => $checkedIn->id,
            ]), false);

        // 4. Dashboard view only (no module permissions)
        $role->syncPermissions([
            Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']),
        ]);

        $this->actingAs($patientsOnly)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSeeText('No dashboard statistics available')
            ->assertDontSeeText('Front Desk Quick Actions')
            ->assertDontSeeText("Today's Appointments &amp; Check-In Status", false)
            ->assertDontSeeText("Today's Waiting Queue", false)
            ->assertDontSeeText('Recently Registered Patients');
    }

    public function test_no_show_and_expired_appointment_visits_are_excluded_from_receptionist_active_queue(): void
    {
        $receptionist = $this->createUserWithRole('Receptionist', [
            'dashboard.view',
            'appointments.view',
            'visits.view',
        ]);
        $noShowAppointment = $this->makeAppointment(
            $this->doctorWithUser,
            '2026-12-13',
            'no_show',
            now(),
            'No Show Queue Patient',
        );
        $this->makeVisit($noShowAppointment, VisitStatusResolver::WAITING_KEY, 1);
        $expiredAppointment = $this->makeAppointment(
            $this->doctorWithUser,
            '2026-12-13',
            'expired',
            now(),
            'Expired Queue Patient',
        );
        $this->makeVisit($expiredAppointment, VisitStatusResolver::WAITING_KEY, 2);

        $response = $this->actingAs($receptionist)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk();

        $dashboard = $response->viewData('receptionistDashboard');
        $this->assertSame(0, $dashboard['waitingCount']);
        $this->assertCount(0, $dashboard['todayWaitingVisits']);
    }

    public function test_multi_role_user_keeps_receptionist_and_hospital_admin_dashboards_isolated(): void
    {
        $receptionistRole = $this->makeRoleWithPermissions('Receptionist', [
            'dashboard.view',
            'appointments.view',
            'patients.view',
        ]);
        $hospitalAdminRole = $this->makeRoleWithPermissions('Hospital Admin', [
            'dashboard.view',
            'doctors.manage',
            'departments.manage',
            'patients.view',
            'medicines.view',
        ]);

        $user = User::factory()->create();
        $user->assignRole([$hospitalAdminRole, $receptionistRole]);

        // Active role defaults alphabetically -> Hospital Admin first
        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($hospitalAdminRole)]))
            ->assertOk()
            ->assertSeeText('Hospital Overview')
            ->assertSeeText('Total Doctors')
            ->assertSeeText('Medicine Expiry Monitoring')
            ->assertViewMissing('receptionistDashboard')
            ->assertViewMissing('doctorDashboard');

        // Switch to Receptionist role -> Hospital Admin permissions must not leak
        $this->post(route('active-role.update'), ['role_id' => $receptionistRole->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => 'receptionist']));

        $this->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSeeText('Receptionist Overview')
            ->assertSeeText("Today's Appointments &amp; Check-In Status", false)
            ->assertDontSeeText('Total Doctors')
            ->assertDontSeeText('Medicine Expiry Monitoring')
            ->assertDontSeeText("Today's Waiting Queue", false)
            ->assertViewHas('receptionistDashboard');
    }

    public function test_receptionist_empty_states_and_doctor_and_super_admin_branches_remain_intact(): void
    {
        $receptionist = $this->createUserWithRole('Receptionist', [
            'dashboard.view',
            'patients.view',
            'appointments.view',
            'visits.view',
        ]);

        $this->actingAs($receptionist)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSeeText('No appointments scheduled for today')
            ->assertSeeText('No waiting patients')
            ->assertSeeText('No active consultations')
            ->assertSeeText('No pending guest requests')
            ->assertSeeText('No patients registered yet');

        $doctorRole = $this->makeRoleWithPermissions('Doctor', [
            'dashboard.view',
            'appointments.view',
            'consultations.view',
        ]);
        $doctorUser = User::findOrFail($this->doctorWithUser->staff->user_id);
        $doctorUser->assignRole($doctorRole);

        $this->actingAs($doctorUser)
            ->get(route('role.dashboard', ['roleSlug' => 'doctor']))
            ->assertOk()
            ->assertSeeText('Doctor Overview')
            ->assertViewHas('doctorDashboard')
            ->assertViewMissing('receptionistDashboard');

        $superAdmin = $this->createUserWithRole('super-admin', ['manage system permissions']);

        $this->actingAs($superAdmin)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSeeText('System Overview')
            ->assertViewMissing('receptionistDashboard')
            ->assertViewMissing('doctorDashboard');
    }

    private function createUserWithRole(string $roleName, array $permissions): User
    {
        $role = $this->makeRoleWithPermissions($roleName, $permissions);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeRoleWithPermissions(string $roleName, array $permissions): Role
    {
        $role = Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        foreach ($permissions as $permissionName) {
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        return $role;
    }

    private function makeAppointment(
        DoctorProfile $doctor,
        string $appointmentDate,
        string $statusKey,
        mixed $checkedInAt = null,
        string $patientName = 'Dashboard Patient',
    ): Appointment {
        $patient = Patient::create([
            'patient_code' => 'PT-RFEAT-'.str()->random(8),
            'full_name' => $patientName,
        ]);

        return Appointment::create([
            'appointment_code' => 'APT-RFEAT-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $appointmentDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses[$statusKey]->id,
            'checked_in_at' => $checkedInAt,
            'booking_channel' => 'receptionist',
        ]);
    }

    private function makeVisit(
        Appointment $appointment,
        string $visitStatusKey,
        int $queueNumber,
        mixed $checkedInAt = null,
    ): PatientVisit {
        return PatientVisit::create([
            'visit_code' => 'VIS-RFEAT-'.str()->random(10),
            'patient_id' => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $appointment->doctor_profile_id,
            'visit_date' => $appointment->appointment_date->toDateString(),
            'queue_number' => $queueNumber,
            'status_option_id' => $this->visitStatuses[$visitStatusKey]->id,
            'checked_in_at' => $checkedInAt ?? now(),
        ]);
    }

    private function makeGuestPendingBooking(array $overrides = []): GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::create(array_merge([
            'idempotency_key' => bin2hex(random_bytes(32)),
            'public_token_hash' => bin2hex(random_bytes(32)),
            'doctor_profile_id' => $this->doctorWithUser->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'reason' => 'Guest consultation',
            'submitted_full_name' => 'Guest Patient',
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'manual_verification_required' => false,
            'otp_verified_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'review_expires_at' => now()->addDays(30),
        ], $overrides));
    }
}
