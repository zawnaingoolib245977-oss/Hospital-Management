<?php

namespace Tests\Unit\Services;

use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientVisitInterface;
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
use App\Services\PatientQueues;
use App\Services\VisitStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Mockery;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientQueuesTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private MasterDataItem $activeStatus;

    private MasterDataItem $confirmedAppointmentStatus;

    private DoctorProfile $doctorOne;

    private DoctorProfile $doctorTwo;

    private User $receptionistUser;

    private User $doctorOneUser;

    private User $doctorTwoUser;

    private User $unauthorizedUser;

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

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

        $this->confirmedAppointmentStatus = MasterDataItem::create([
            'master_data_category_id' => $appointmentCategory->id,
            'key' => 'confirmed',
            'value' => 'Confirmed',
            'label' => 'Confirmed',
            'sort_order' => 1,
            'is_active' => true,
        ]);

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

        $visitsViewPermission = Permission::create([
            'name' => 'visits.view',
            'guard_name' => 'web',
        ]);

        $receptionistRole = Role::create([
            'name' => 'Receptionist',
            'guard_name' => 'web',
        ]);
        $receptionistRole->givePermissionTo($visitsViewPermission);

        $doctorRole = Role::create([
            'name' => 'Doctor',
            'guard_name' => 'web',
        ]);
        $doctorRole->givePermissionTo($visitsViewPermission);

        $patientRole = Role::create([
            'name' => 'Patient',
            'guard_name' => 'web',
        ]);

        $this->department = Department::create([
            'department_code' => 'DEP-SVC',
            'name' => 'General Medicine',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->receptionistUser = User::factory()->create([
            'first_name' => 'Front',
            'last_name' => 'Desk',
        ]);
        $this->receptionistUser->assignRole($receptionistRole);

        $this->doctorOneUser = User::factory()->create([
            'first_name' => 'Alice',
            'last_name' => 'Doctor',
        ]);
        $this->doctorOneUser->assignRole($doctorRole);

        $this->doctorTwoUser = User::factory()->create([
            'first_name' => 'Bob',
            'last_name' => 'Doctor',
        ]);
        $this->doctorTwoUser->assignRole($doctorRole);

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->assignRole($patientRole);

        $this->doctorOne = $this->makeDoctor($this->doctorOneUser, 'EMP-SVC-1', 'LIC-SVC-1');
        $this->doctorTwo = $this->makeDoctor($this->doctorTwoUser, 'EMP-SVC-2', 'LIC-SVC-2');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Auth::logout();
        request()->attributes->remove('activeRole');
        request()->query->replace([]);
        parent::tearDown();
    }

    public function test_receptionist_delegates_to_repository_without_doctor_restriction(): void
    {
        $summary = ['total' => 3, 'waiting' => 2, 'in_consultation' => 1, 'completed' => 0, 'cancelled' => 0];
        $paginator = new LengthAwarePaginator([], 0, 10);
        $visit = new PatientVisit(['visit_code' => 'VIS-DELEGATE']);
        $statuses = new Collection([new MasterDataItem(['key' => 'waiting'])]);
        $doctors = new Collection([$this->doctorOne, $this->doctorTwo]);

        $visitRepo = Mockery::mock(PatientVisitInterface::class);
        $visitRepo->shouldReceive('todayQueueCountsByStatus')
            ->once()
            ->with($this->receptionistUser, null)
            ->andReturn($summary);
        $visitRepo->shouldReceive('paginatedQueue')
            ->once()
            ->with(['search' => 'Alice', 'status' => 'waiting'], $this->receptionistUser, 15)
            ->andReturn($paginator);
        $visitRepo->shouldReceive('findQueueVisitDetails')
            ->once()
            ->with(42, $this->receptionistUser)
            ->andReturn($visit);
        $visitRepo->shouldReceive('visitStatusOptions')
            ->once()
            ->andReturn($statuses);
        $visitRepo->shouldReceive('queueDoctorFilterOptions')
            ->once()
            ->with($this->receptionistUser)
            ->andReturn($doctors);

        $doctorRepo = Mockery::mock(DoctorProfileInterface::class);
        $doctorRepo->shouldNotReceive('findByUserId');

        $service = new PatientQueues(
            $visitRepo,
            $doctorRepo,
            app(VisitStatusResolver::class),
        );

        $this->assertSame($summary, $service->getTodayQueueSummary($this->receptionistUser));
        $this->assertSame($paginator, $service->getPaginatedQueue(['search' => 'Alice', 'status' => 'waiting'], $this->receptionistUser, 15));
        $this->assertSame($visit, $service->findVisitDetails(42, $this->receptionistUser));
        $this->assertSame($statuses, $service->getVisitStatusOptions($this->receptionistUser));
        $this->assertSame($doctors, $service->getDoctorFilterOptions($this->receptionistUser));
    }

    public function test_doctor_delegates_with_own_doctor_profile_scope_and_blocks_cross_doctor_access(): void
    {
        $summary = ['total' => 1, 'waiting' => 1, 'in_consultation' => 0, 'completed' => 0, 'cancelled' => 0];
        $paginator = new LengthAwarePaginator([], 0, 10);
        $ownVisit = new PatientVisit(['visit_code' => 'VIS-OWN', 'doctor_profile_id' => $this->doctorOne->id]);
        $otherVisit = new PatientVisit(['visit_code' => 'VIS-OTHER', 'doctor_profile_id' => $this->doctorTwo->id]);
        $doctors = new Collection([$this->doctorOne, $this->doctorTwo]);

        $visitRepo = Mockery::mock(PatientVisitInterface::class);
        $visitRepo->shouldReceive('todayQueueCountsByStatus')
            ->once()
            ->with($this->doctorOneUser, $this->doctorOne->id)
            ->andReturn($summary);
        $visitRepo->shouldReceive('paginatedQueue')
            ->once()
            ->with(['doctor_profile_id' => $this->doctorOne->id], $this->doctorOneUser, 10)
            ->andReturn($paginator);
        $visitRepo->shouldReceive('findQueueVisitDetails')
            ->once()
            ->with(10, $this->doctorOneUser)
            ->andReturn($ownVisit);
        $visitRepo->shouldReceive('findQueueVisitDetails')
            ->once()
            ->with(20, $this->doctorOneUser)
            ->andReturn($otherVisit);
        $visitRepo->shouldReceive('queueDoctorFilterOptions')
            ->once()
            ->with($this->doctorOneUser)
            ->andReturn($doctors);

        $doctorRepo = Mockery::mock(DoctorProfileInterface::class);
        $doctorRepo->shouldReceive('findByUserId')
            ->with($this->doctorOneUser->id)
            ->andReturn($this->doctorOne);

        $service = new PatientQueues(
            $visitRepo,
            $doctorRepo,
            app(VisitStatusResolver::class),
        );

        // Passes own doctor_profile_id scope to repository methods.
        $this->assertSame($summary, $service->getTodayQueueSummary($this->doctorOneUser));
        $this->assertSame($paginator, $service->getPaginatedQueue([], $this->doctorOneUser));

        // Tampering with another doctor's ID is rejected without querying repository.
        $tamperedSummary = $service->getTodayQueueSummary($this->doctorOneUser, $this->doctorTwo->id);
        $this->assertSame(0, $tamperedSummary['total']);

        $tamperedPaginator = $service->getPaginatedQueue(['doctor_profile_id' => $this->doctorTwo->id], $this->doctorOneUser);
        $this->assertSame(0, $tamperedPaginator->total());

        // Defense-in-depth: even if repository returned another doctor's visit, service rejects it.
        $this->assertSame($ownVisit, $service->findVisitDetails(10, $this->doctorOneUser));
        $this->assertNull($service->findVisitDetails(20, $this->doctorOneUser));

        // Doctor filter options are narrowed to the doctor's own profile.
        $filteredDoctors = $service->getDoctorFilterOptions($this->doctorOneUser);
        $this->assertSame([$this->doctorOne->id], $filteredDoctors->pluck('id')->all());
    }

    public function test_permission_denial_and_unauthenticated_actor_skip_repository_calls(): void
    {
        $visitRepo = Mockery::mock(PatientVisitInterface::class);
        $visitRepo->shouldNotReceive('todayQueueCountsByStatus');
        $visitRepo->shouldNotReceive('paginatedQueue');
        $visitRepo->shouldNotReceive('findQueueVisitDetails');
        $visitRepo->shouldNotReceive('visitStatusOptions');
        $visitRepo->shouldNotReceive('queueDoctorFilterOptions');

        $doctorRepo = Mockery::mock(DoctorProfileInterface::class);
        $doctorRepo->shouldNotReceive('findByUserId');

        $service = new PatientQueues(
            $visitRepo,
            $doctorRepo,
            app(VisitStatusResolver::class),
        );

        foreach ([$this->unauthorizedUser, null] as $actor) {
            $this->assertSame([
                'total' => 0,
                'waiting' => 0,
                'in_consultation' => 0,
                'completed' => 0,
                'cancelled' => 0,
            ], $service->getTodayQueueSummary($actor));
            $this->assertSame(0, $service->getPaginatedQueue([], $actor)->total());
            $this->assertNull($service->findVisitDetails(1, $actor));
            $this->assertTrue($service->getVisitStatusOptions($actor)->isEmpty());
            $this->assertTrue($service->getDoctorFilterOptions($actor)->isEmpty());
        }
    }

    public function test_receptionist_can_view_and_filter_all_doctors_queues_end_to_end(): void
    {
        // 2026-12-14 01:15:00 Asia/Yangon = 2026-12-13 18:45:00 UTC.
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 1, 15, 0, 'Asia/Yangon')
        );

        $patientOne = Patient::create([
            'patient_code' => 'PT-SVC-001',
            'full_name' => 'Su Su',
        ]);
        $patientTwo = Patient::create([
            'patient_code' => 'PT-SVC-002',
            'full_name' => 'Kyaw Kyaw',
        ]);

        $visitOne = $this->makeVisit($this->doctorOne, $patientOne, '2026-12-14', 1, VisitStatusResolver::WAITING_KEY, 'VIS-SVC-101');
        $visitTwo = $this->makeVisit($this->doctorTwo, $patientTwo, '2026-12-14', 1, VisitStatusResolver::IN_CONSULTATION_KEY, 'VIS-SVC-102');
        $this->makeVisit($this->doctorOne, $patientOne, '2026-12-13', 1, VisitStatusResolver::COMPLETED_KEY, 'VIS-SVC-OLD');

        $service = app(PatientQueues::class);

        $summary = $service->getTodayQueueSummary($this->receptionistUser);
        $this->assertSame([
            'total' => 2,
            'waiting' => 1,
            'in_consultation' => 1,
            'completed' => 0,
            'cancelled' => 0,
        ], $summary);

        $allQueue = $service->getPaginatedQueue([], $this->receptionistUser);
        $this->assertSame([$visitOne->id, $visitTwo->id], $allQueue->getCollection()->pluck('id')->all());

        $byDoctor = $service->getPaginatedQueue(['doctor_profile_id' => $this->doctorTwo->id], $this->receptionistUser);
        $this->assertSame([$visitTwo->id], $byDoctor->getCollection()->pluck('id')->all());

        $byStatus = $service->getPaginatedQueue(['status' => VisitStatusResolver::WAITING_KEY], $this->receptionistUser);
        $this->assertSame([$visitOne->id], $byStatus->getCollection()->pluck('id')->all());

        $bySearch = $service->getPaginatedQueue(['search' => 'PT-SVC-002'], $this->receptionistUser);
        $this->assertSame([$visitTwo->id], $bySearch->getCollection()->pluck('id')->all());

        $details = $service->findVisitDetails($visitTwo->id, $this->receptionistUser);
        $this->assertNotNull($details);
        $this->assertSame('VIS-SVC-102', $details->visit_code);

        $this->assertSame(
            VisitStatusResolver::REQUIRED_KEYS,
            $service->getVisitStatusOptions($this->receptionistUser)->pluck('key')->all()
        );
        $this->assertSame(
            [$this->doctorOne->id, $this->doctorTwo->id],
            $service->getDoctorFilterOptions($this->receptionistUser)->pluck('id')->all()
        );
    }

    public function test_doctor_can_only_view_own_queue_and_orphan_doctor_receives_empty_data(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 10, 0, 0, 'Asia/Yangon')
        );

        $patient = Patient::create([
            'patient_code' => 'PT-SVC-DOC',
            'full_name' => 'Doctor Queue Patient',
        ]);

        $ownVisit = $this->makeVisit($this->doctorOne, $patient, '2026-12-14', 1, VisitStatusResolver::WAITING_KEY, 'VIS-OWN-1');
        $otherVisit = $this->makeVisit($this->doctorTwo, $patient, '2026-12-14', 1, VisitStatusResolver::COMPLETED_KEY, 'VIS-OTHER-1');

        $service = app(PatientQueues::class);

        $this->assertSame(1, $service->getTodayQueueSummary($this->doctorOneUser)['total']);
        $this->assertSame([$ownVisit->id], $service->getPaginatedQueue([], $this->doctorOneUser)->getCollection()->pluck('id')->all());
        $this->assertNotNull($service->findVisitDetails($ownVisit->id, $this->doctorOneUser));
        $this->assertNull($service->findVisitDetails($otherVisit->id, $this->doctorOneUser));

        $orphanDoctor = User::factory()->create();
        $orphanDoctor->assignRole('Doctor');

        $this->assertSame(0, $service->getTodayQueueSummary($orphanDoctor)['total']);
        $this->assertSame(0, $service->getPaginatedQueue([], $orphanDoctor)->total());
        $this->assertNull($service->findVisitDetails($ownVisit->id, $orphanDoctor));
        $this->assertTrue($service->getDoctorFilterOptions($orphanDoctor)->isEmpty());
    }

    public function test_all_by_role_and_get_index_data_follow_common_service_contract(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 11, 0, 0, 'Asia/Yangon')
        );

        $patient = Patient::create([
            'patient_code' => 'PT-COMMON-1',
            'full_name' => 'Common Contract Patient',
        ]);

        $visitOne = $this->makeVisit($this->doctorOne, $patient, '2026-12-14', 1, VisitStatusResolver::WAITING_KEY, 'VIS-COM-1');
        $this->makeVisit($this->doctorTwo, $patient, '2026-12-14', 1, VisitStatusResolver::COMPLETED_KEY, 'VIS-COM-2');

        Auth::login($this->receptionistUser);
        request()->query->replace([
            'search' => 'VIS-COM-1',
            'status' => VisitStatusResolver::WAITING_KEY,
        ]);

        $service = app(PatientQueues::class);
        $list = $service->allByRole('Receptionist');
        $indexData = $service->getIndexData();

        $this->assertSame([$visitOne->id], $list->getCollection()->pluck('id')->all());
        $this->assertSame('2026-12-14', $indexData['todayDate']);
        $this->assertSame('Asia/Yangon', $indexData['timezone']);
        $this->assertSame(2, $indexData['queueSummary']['total']);
        $this->assertFalse($indexData['isDoctorScoped']);
        $this->assertTrue($indexData['canViewVisits']);
        $this->assertSame($visitOne->id, $service->findById($visitOne->id)?->id);

        // Invalid status filter triggers validation failure in allByRole.
        request()->query->replace(['status' => 'not_a_real_status']);

        $this->expectException(ValidationException::class);
        $service->allByRole('Receptionist');
    }

    private function makeDoctor(User $user, string $employeeCode, string $licenseNumber): DoctorProfile
    {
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
        Patient $patient,
        string $visitDate,
        int $queueNumber,
        string $statusKey,
        string $visitCode
    ): PatientVisit {
        $appointment = Appointment::create([
            'appointment_code' => 'APT-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $visitDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->confirmedAppointmentStatus->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->receptionistUser->id,
        ]);

        $visit = PatientVisit::create([
            'visit_code' => $visitCode,
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => $visitDate,
            'queue_number' => $queueNumber,
            'status_option_id' => $this->visitStatuses[$statusKey]->id,
            'checked_in_at' => now(),
            'created_by' => $this->receptionistUser->id,
        ]);

        if ($statusKey === VisitStatusResolver::IN_CONSULTATION_KEY) {
            Consultation::create([
                'consultation_code' => 'CON-'.str()->random(8),
                'patient_visit_id' => $visit->id,
                'doctor_profile_id' => $doctor->id,
                'consulted_at' => now(),
                'created_by' => $doctor->staff?->user_id,
            ]);
        }

        return $visit;
    }
}
