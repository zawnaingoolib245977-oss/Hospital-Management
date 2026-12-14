<?php

namespace Tests\Unit\Policies;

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
use App\Policies\PatientVisitPolicy;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientVisitPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private PatientVisitPolicy $policy;

    private User $receptionistUser;

    private User $doctorUser;

    private User $otherDoctorUser;

    private DoctorProfile $doctor;

    private DoctorProfile $otherDoctor;

    private Patient $patient;

    private PatientVisit $ownVisit;

    private PatientVisit $otherVisit;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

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

        $visitCategory = MasterDataCategory::create([
            'key' => VisitStatusResolver::CATEGORY_KEY,
            'name' => 'Visit Status',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $waitingStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::WAITING_KEY,
            'value' => 'Waiting',
            'label' => 'Waiting',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $visitsView = Permission::create([
            'name' => 'visits.view',
            'guard_name' => 'web',
        ]);

        $receptionistRole = Role::create([
            'name' => 'Receptionist',
            'guard_name' => 'web',
        ]);
        $receptionistRole->givePermissionTo($visitsView);

        $doctorRole = Role::create([
            'name' => 'Doctor',
            'guard_name' => 'web',
        ]);
        $doctorRole->givePermissionTo($visitsView);

        $department = Department::create([
            'department_code' => 'DEP-PV-POL',
            'name' => 'Policy Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->receptionistUser = User::factory()->create();
        $this->receptionistUser->assignRole($receptionistRole);

        [$this->doctorUser, $this->doctor] = $this->makeDoctor($department, $activeStatus, '1');
        $this->doctorUser->assignRole($doctorRole);

        [$this->otherDoctorUser, $this->otherDoctor] = $this->makeDoctor($department, $activeStatus, '2');
        $this->otherDoctorUser->assignRole($doctorRole);

        $this->patient = Patient::create([
            'patient_code' => 'PT-PV-POL',
            'full_name' => 'Policy Patient',
        ]);

        $this->ownVisit = $this->makeVisit($this->doctor, $waitingStatus, 1);
        $this->otherVisit = $this->makeVisit($this->otherDoctor, $waitingStatus, 1);

        $this->policy = app(PatientVisitPolicy::class);
    }

    protected function tearDown(): void
    {
        request()->attributes->remove('activeRole');
        parent::tearDown();
    }

    public function test_policy_is_registered_for_patient_visit_model(): void
    {
        $this->assertInstanceOf(
            PatientVisitPolicy::class,
            Gate::getPolicyFor(PatientVisit::class)
        );
    }

    public function test_view_any_requires_visits_view_permission(): void
    {
        $unauthorized = User::factory()->create();

        $this->assertTrue($this->policy->viewAny($this->receptionistUser));
        $this->assertTrue($this->policy->viewAny($this->doctorUser));
        $this->assertFalse($this->policy->viewAny($unauthorized));
    }

    public function test_receptionist_with_permission_can_view_all_doctors_visits(): void
    {
        $this->assertTrue($this->policy->view($this->receptionistUser, $this->ownVisit));
        $this->assertTrue($this->policy->view($this->receptionistUser, $this->otherVisit));
    }

    public function test_doctor_can_only_view_own_visits(): void
    {
        $this->assertTrue($this->policy->view($this->doctorUser, $this->ownVisit));
        $this->assertFalse($this->policy->view($this->doctorUser, $this->otherVisit));
    }

    public function test_doctor_without_profile_or_permission_is_denied(): void
    {
        $orphanDoctor = User::factory()->create();
        $orphanDoctor->assignRole('Doctor');

        $this->assertFalse($this->policy->view($orphanDoctor, $this->ownVisit));

        $doctorWithoutPermission = User::factory()->create();
        $doctorWithoutPermission->givePermissionTo([]);
        $this->doctorUser->removeRole('Doctor');

        $this->assertFalse($this->policy->view($this->doctorUser, $this->ownVisit));
        $this->assertFalse($this->policy->view($doctorWithoutPermission, $this->ownVisit));
    }

    public function test_active_role_attribute_scopes_multi_role_user(): void
    {
        $this->doctorUser->assignRole('Receptionist');

        $doctorRole = Role::where('name', 'Doctor')->where('guard_name', 'web')->firstOrFail();
        $receptionistRole = Role::where('name', 'Receptionist')->where('guard_name', 'web')->firstOrFail();

        request()->attributes->set('activeRole', $doctorRole);
        $this->assertTrue($this->policy->view($this->doctorUser, $this->ownVisit));
        $this->assertFalse($this->policy->view($this->doctorUser, $this->otherVisit));

        request()->attributes->set('activeRole', $receptionistRole);
        $this->assertTrue($this->policy->view($this->doctorUser, $this->ownVisit));
        $this->assertTrue($this->policy->view($this->doctorUser, $this->otherVisit));
    }

    public function test_read_only_policy_denies_create_update_and_delete(): void
    {
        $this->receptionistUser->givePermissionTo([
            Permission::create(['name' => 'visits.create', 'guard_name' => 'web']),
            Permission::create(['name' => 'visits.update', 'guard_name' => 'web']),
        ]);

        $this->assertFalse($this->policy->create($this->receptionistUser));
        $this->assertFalse($this->policy->update($this->receptionistUser, $this->ownVisit));
        $this->assertFalse($this->policy->delete($this->receptionistUser, $this->ownVisit));
    }

    /**
     * @return array{0: User, 1: DoctorProfile}
     */
    private function makeDoctor(
        Department $department,
        MasterDataItem $activeStatus,
        string $suffix
    ): array {
        $user = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Policy Doctor '.$suffix,
            'employee_code' => 'EMP-PV-POL-'.$suffix,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-PV-POL-'.$suffix,
            'consultation_fee' => 100,
        ]);

        return [$user, $doctor];
    }

    private function makeVisit(
        DoctorProfile $doctor,
        MasterDataItem $status,
        int $queueNumber
    ): PatientVisit {
        return PatientVisit::create([
            'visit_code' => 'VIS-PV-POL-'.str()->random(8),
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => $queueNumber,
            'status_option_id' => $status->id,
            'checked_in_at' => now(),
        ]);
    }
}
