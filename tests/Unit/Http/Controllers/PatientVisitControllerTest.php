<?php

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\Web\PatientVisitController;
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
use App\Services\PatientQueues;
use App\Services\VisitStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class PatientVisitControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $receptionistUser;

    private User $doctorUser;

    private User $otherDoctorUser;

    private User $unauthorizedUser;

    private DoctorProfile $doctor;

    private DoctorProfile $otherDoctor;

    private Patient $patient;

    private PatientVisit $ownVisit;

    private PatientVisit $otherVisit;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        config(['hospital.timezone' => 'Asia/Yangon']);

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

        $visitStatuses = [];

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
            $visitStatuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $visitCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $waitingStatus = $visitStatuses[VisitStatusResolver::WAITING_KEY];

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

        $patientRole = Role::create([
            'name' => 'Patient',
            'guard_name' => 'web',
        ]);

        $department = Department::create([
            'department_code' => 'DEP-CTRL',
            'name' => 'Controller Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->receptionistUser = User::factory()->create();
        $this->receptionistUser->assignRole($receptionistRole);

        [$this->doctorUser, $this->doctor] = $this->makeDoctor($department, $activeStatus, '1');
        $this->doctorUser->assignRole($doctorRole);

        [$this->otherDoctorUser, $this->otherDoctor] = $this->makeDoctor($department, $activeStatus, '2');
        $this->otherDoctorUser->assignRole($doctorRole);

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->assignRole($patientRole);

        $this->patient = Patient::create([
            'patient_code' => 'PT-CTRL-1',
            'full_name' => 'Controller Patient',
        ]);

        $this->ownVisit = PatientVisit::create([
            'visit_code' => 'VIS-CTRL-OWN',
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => '2026-12-14',
            'queue_number' => 1,
            'status_option_id' => $waitingStatus->id,
            'checked_in_at' => now(),
        ]);

        $this->otherVisit = PatientVisit::create([
            'visit_code' => 'VIS-CTRL-OTHER',
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $this->otherDoctor->id,
            'visit_date' => '2026-12-14',
            'queue_number' => 1,
            'status_option_id' => $waitingStatus->id,
            'checked_in_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_index_denies_user_without_visits_view_permission(): void
    {
        $patientQueues = Mockery::mock(PatientQueues::class);
        $patientQueues->shouldNotReceive('allByRole');
        $patientQueues->shouldNotReceive('getIndexData');

        $this->actingAs($this->unauthorizedUser);
        $this->bindRequest('/api/receptionist/patient-visits', $this->unauthorizedUser);

        $this->expectException(AuthorizationException::class);

        (new PatientVisitController($patientQueues))->index();
    }

    public function test_index_delegates_to_patient_queues_for_receptionist(): void
    {
        $paginator = new LengthAwarePaginator([$this->ownVisit, $this->otherVisit], 2, 10);
        $indexData = [
            'todayDate' => '2026-12-14',
            'timezone' => 'Asia/Yangon',
            'queueSummary' => ['total' => 2, 'waiting' => 2, 'in_consultation' => 0, 'completed' => 0, 'cancelled' => 0],
            'visitStatuses' => new Collection(),
            'doctors' => new Collection([$this->doctor, $this->otherDoctor]),
            'search' => '',
            'selectedDoctorProfileId' => null,
            'selectedStatus' => '',
            'selectedVisitDate' => '',
            'isDoctorScoped' => false,
            'canViewVisits' => true,
        ];

        $patientQueues = Mockery::mock(PatientQueues::class);
        $patientQueues->shouldReceive('allByRole')
            ->once()
            ->with('Receptionist')
            ->andReturn($paginator);
        $patientQueues->shouldReceive('getIndexData')
            ->once()
            ->andReturn($indexData);

        $this->actingAs($this->receptionistUser);
        $this->bindRequest('/api/receptionist/patient-visits', $this->receptionistUser);

        $response = (new PatientVisitController($patientQueues))->index();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $payload = $response->getData(true);

        $this->assertSame(2, $payload['data']['queueSummary']['total']);
        $this->assertFalse($payload['data']['isDoctorScoped']);
        $this->assertCount(2, $payload['data']['patientqueues']['data']);
    }

    public function test_index_scopes_doctor_through_patient_queues(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 9, 0, 0, 'Asia/Yangon')
        );

        $this->actingAs($this->doctorUser);
        $this->bindRequest('/api/doctor/patient-visits', $this->doctorUser);

        $response = app(PatientVisitController::class)->index();

        $this->assertInstanceOf(JsonResponse::class, $response);
        $payload = $response->getData(true);

        $this->assertTrue($payload['data']['isDoctorScoped']);
        $this->assertSame(1, $payload['data']['queueSummary']['total']);
        $this->assertCount(1, $payload['data']['patientqueues']['data']);
        $this->assertSame($this->ownVisit->id, $payload['data']['patientqueues']['data'][0]['id']);
    }

    public function test_show_denies_user_without_visits_view_permission(): void
    {
        $patientQueues = Mockery::mock(PatientQueues::class);
        $patientQueues->shouldNotReceive('findVisitDetails');

        $this->actingAs($this->unauthorizedUser);
        $this->bindRequest('/api/receptionist/patient-visits/'.$this->ownVisit->id, $this->unauthorizedUser);

        $this->expectException(AuthorizationException::class);

        (new PatientVisitController($patientQueues))->show('receptionist', $this->ownVisit->id);
    }

    public function test_show_returns_404_when_visit_is_missing(): void
    {
        $patientQueues = Mockery::mock(PatientQueues::class);
        $patientQueues->shouldReceive('findVisitDetails')
            ->once()
            ->with(999999, $this->receptionistUser)
            ->andReturnNull();

        $this->actingAs($this->receptionistUser);
        $this->bindRequest('/api/receptionist/patient-visits/999999', $this->receptionistUser);

        $this->expectException(NotFoundHttpException::class);

        (new PatientVisitController($patientQueues))->show('receptionist', 999999);
    }

    public function test_show_allows_receptionist_to_view_any_doctors_visit_details(): void
    {
        $this->actingAs($this->receptionistUser);
        $this->bindRequest('/api/receptionist/patient-visits/'.$this->otherVisit->id, $this->receptionistUser);

        $response = app(PatientVisitController::class)->show('receptionist', $this->otherVisit->id);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $payload = $response->getData(true);
        $this->assertSame($this->otherVisit->id, $payload['data']['id']);
        $this->assertSame('VIS-CTRL-OTHER', $payload['data']['visit_code']);
    }

    public function test_show_allows_doctor_to_view_own_visit_and_blocks_other_doctors_visit(): void
    {
        $this->actingAs($this->doctorUser);
        $this->bindRequest('/api/doctor/patient-visits/'.$this->ownVisit->id, $this->doctorUser);

        $ownResponse = app(PatientVisitController::class)->show('doctor', $this->ownVisit->id);
        $this->assertInstanceOf(JsonResponse::class, $ownResponse);
        $this->assertSame($this->ownVisit->id, $ownResponse->getData(true)['data']['id']);

        // Through real PatientQueues, another doctor's visit is hidden (404).
        $this->bindRequest('/api/doctor/patient-visits/'.$this->otherVisit->id, $this->doctorUser);

        $this->expectException(NotFoundHttpException::class);
        app(PatientVisitController::class)->show('doctor', $this->otherVisit->id);
    }

    public function test_show_policy_blocks_other_doctors_visit_even_if_service_returns_it(): void
    {
        $patientQueues = Mockery::mock(PatientQueues::class);
        $patientQueues->shouldReceive('findVisitDetails')
            ->once()
            ->with($this->otherVisit->id, $this->doctorUser)
            ->andReturn($this->otherVisit);

        $this->actingAs($this->doctorUser);
        $this->bindRequest('/api/doctor/patient-visits/'.$this->otherVisit->id, $this->doctorUser);

        $this->expectException(AuthorizationException::class);

        (new PatientVisitController($patientQueues))->show('doctor', $this->otherVisit->id);
    }

    private function bindRequest(string $uri, User $user): void
    {
        $request = Request::create($uri, 'GET');
        $request->setUserResolver(static fn (): User => $user);
        $this->app->instance('request', $request);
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
            'full_name' => 'Controller Doctor '.$suffix,
            'employee_code' => 'EMP-CTRL-'.$suffix,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-CTRL-'.$suffix,
            'consultation_fee' => 100,
        ]);

        return [$user, $doctor];
    }
}
