<?php

namespace Tests\Unit\Policies;

use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Staff;
use App\Models\User;
use App\Policies\ConsultationPolicy;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ConsultationPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private ConsultationPolicy $policy;

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    private Patient $patient;

    private PatientVisit $visit;

    private Consultation $consultation;

    protected function setUp(): void
    {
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

        $department = Department::create([
            'department_code' => 'DEP-POLICY',
            'name' => 'Policy Department',
            'status_option_id' => $activeStatus->id,
        ]);

        [$this->doctorUser, $this->doctor] = $this->makeDoctor(
            $department,
            $activeStatus,
            '1'
        );
        [$this->otherDoctorUser, $this->otherDoctor] = $this->makeDoctor(
            $department,
            $activeStatus,
            '2'
        );

        $this->patient = Patient::create([
            'patient_code' => 'PT-POLICY',
            'full_name' => 'Policy Patient',
        ]);

        $this->visit = $this->makeVisit($this->doctor, $waitingStatus, 1);
        $this->consultation = $this->makeConsultation($this->doctor, $this->visit);

        $this->policy = app(ConsultationPolicy::class);
    }

    public function test_policy_is_registered_for_consultation_model(): void
    {
        $this->assertInstanceOf(
            ConsultationPolicy::class,
            Gate::getPolicyFor(Consultation::class)
        );
    }

    public function test_view_any_requires_view_permission(): void
    {
        $authorized = $this->userWithPermission('consultations.view');
        $unauthorized = User::factory()->create();

        $this->assertTrue($this->policy->viewAny($authorized));
        $this->assertFalse($this->policy->viewAny($unauthorized));
    }

    public function test_authorized_non_doctor_can_view_any_consultation(): void
    {
        $admin = $this->userWithPermission('consultations.view');

        $this->assertTrue($this->policy->view($admin, $this->consultation));
    }

    public function test_doctor_can_view_own_consultation(): void
    {
        $this->grant($this->doctorUser, 'consultations.view');

        $this->assertTrue($this->policy->view($this->doctorUser, $this->consultation));
    }

    public function test_doctor_cannot_view_another_doctors_consultation(): void
    {
        $this->grant($this->otherDoctorUser, 'consultations.view');

        $otherConsultation = $this->makeConsultation(
            $this->otherDoctor,
            $this->makeVisit($this->otherDoctor, $this->waitingStatus(), 2)
        );

        $this->assertTrue($this->policy->view($this->otherDoctorUser, $otherConsultation));
        $this->assertFalse($this->policy->view($this->otherDoctorUser, $this->consultation));
    }

    public function test_doctor_without_view_permission_cannot_view_own_consultation(): void
    {
        $this->assertFalse($this->policy->view($this->doctorUser, $this->consultation));
    }

    public function test_user_without_view_permission_cannot_view_any_consultation(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($this->policy->view($user, $this->consultation));
    }

    public function test_start_allows_doctor_with_create_permission_who_owns_the_visit(): void
    {
        $this->grant($this->doctorUser, 'consultations.create');

        $this->assertTrue($this->policy->start($this->doctorUser, $this->visit));
    }

    public function test_start_denies_doctor_who_does_not_own_the_visit(): void
    {
        $this->grant($this->otherDoctorUser, 'consultations.create');

        $this->assertFalse($this->policy->start($this->otherDoctorUser, $this->visit));
    }

    public function test_start_denies_non_doctor_even_with_create_permission(): void
    {
        $user = $this->userWithPermission('consultations.create');

        $this->assertFalse($this->policy->start($user, $this->visit));
    }

    public function test_start_denies_doctor_without_create_permission(): void
    {
        $this->assertFalse($this->policy->start($this->doctorUser, $this->visit));
    }

    public function test_complete_allows_doctor_with_update_permission_who_owns_the_consultation(): void
    {
        $this->grant($this->doctorUser, 'consultations.update');

        $this->assertTrue($this->policy->complete($this->doctorUser, $this->consultation));
    }

    public function test_complete_denies_doctor_who_does_not_own_the_consultation(): void
    {
        $this->grant($this->otherDoctorUser, 'consultations.update');

        $this->assertFalse($this->policy->complete($this->otherDoctorUser, $this->consultation));
    }

    public function test_complete_denies_non_doctor_even_with_update_permission(): void
    {
        $user = $this->userWithPermission('consultations.update');

        $this->assertFalse($this->policy->complete($user, $this->consultation));
    }

    public function test_complete_denies_doctor_without_update_permission(): void
    {
        $this->assertFalse($this->policy->complete($this->doctorUser, $this->consultation));
    }

    private function userWithPermission(string $permission): User
    {
        $user = User::factory()->create();
        $this->grant($user, $permission);

        return $user;
    }

    private function grant(User $user, string $permission): void
    {
        $user->givePermissionTo(Permission::firstOrCreate([
            'name' => $permission,
            'guard_name' => 'web',
        ]));
    }

    private function waitingStatus(): MasterDataItem
    {
        return MasterDataItem::query()
            ->where('key', VisitStatusResolver::WAITING_KEY)
            ->whereHas('category', fn ($query) => $query
                ->where('key', VisitStatusResolver::CATEGORY_KEY))
            ->firstOrFail();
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
            'employee_code' => 'EMP-POLICY-'.$suffix,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-POLICY-'.$suffix,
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
            'visit_code' => 'VIS-POLICY-'.str()->random(10),
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => $queueNumber,
            'status_option_id' => $status->id,
            'checked_in_at' => now(),
        ]);
    }

    private function makeConsultation(
        DoctorProfile $doctor,
        PatientVisit $visit
    ): Consultation {
        return Consultation::create([
            'consultation_code' => 'CON-'.str()->upper(str()->random(10)),
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
        ]);
    }
}
