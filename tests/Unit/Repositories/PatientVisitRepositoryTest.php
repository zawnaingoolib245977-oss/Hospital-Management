<?php

namespace Tests\Unit\Repositories;

use App\Contracts\PatientVisitInterface;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Country;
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
use App\Repositories\PatientVisitRepository;
use App\Services\AppointmentStatusResolver;
use App\Services\VisitStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientVisitRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private PatientVisitRepository $repository;

    private Department $department;

    private MasterDataItem $activeStatus;

    private MasterDataItem $inactiveStatus;

    private MasterDataItem $genderItem;

    private MasterDataItem $confirmedAppointmentStatus;

    private Patient $patient;

    private DoctorProfile $doctor;

    private DoctorProfile $otherDoctor;

    private User $receptionistUser;

    private User $doctorUser;

    private User $otherDoctorUser;

    private User $unauthorizedUser;

    private MasterDataItem $waitingStatus;

    private MasterDataItem $inConsultationStatus;

    private MasterDataItem $completedStatus;

    private MasterDataItem $cancelledStatus;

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

        $this->inactiveStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'inactive',
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $genderCategory = MasterDataCategory::create([
            'key' => 'gender',
            'name' => 'Gender',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->genderItem = MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status',
            'sort_order' => 3,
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
            'sort_order' => 4,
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

        $this->inConsultationStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::IN_CONSULTATION_KEY,
            'value' => 'In Consultation',
            'label' => 'In Consultation',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->completedStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::COMPLETED_KEY,
            'value' => 'Completed',
            'label' => 'Completed',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->cancelledStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::CANCELLED_KEY,
            'value' => 'Cancelled',
            'label' => 'Cancelled',
            'sort_order' => 4,
            'is_active' => true,
        ]);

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
            'department_code' => 'DEP-REPO',
            'name' => 'Repository Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->receptionistUser = User::factory()->create([
            'first_name' => 'Front',
            'last_name' => 'Desk',
        ]);
        $this->receptionistUser->assignRole($receptionistRole);

        $this->doctorUser = User::factory()->create([
            'first_name' => 'Alice',
            'last_name' => 'Doctor',
        ]);
        $this->doctorUser->assignRole($doctorRole);

        $this->otherDoctorUser = User::factory()->create([
            'first_name' => 'Bob',
            'last_name' => 'Doctor',
        ]);
        $this->otherDoctorUser->assignRole($doctorRole);

        $this->unauthorizedUser = User::factory()->create();
        $this->unauthorizedUser->assignRole($patientRole);

        $staff = Staff::create([
            'user_id' => $this->doctorUser->id,
            'full_name' => 'Dr. Alice Doctor',
            'employee_code' => 'EMP-REPO-1',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-REPO-1',
            'consultation_fee' => 100,
        ]);

        $otherStaff = Staff::create([
            'user_id' => $this->otherDoctorUser->id,
            'full_name' => 'Dr. Bob Doctor',
            'employee_code' => 'EMP-REPO-2',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->otherDoctor = DoctorProfile::create([
            'staff_id' => $otherStaff->id,
            'license_number' => 'LIC-REPO-2',
            'consultation_fee' => 120,
        ]);

        $this->patient = Patient::create([
            'patient_code' => 'PT-REPO',
            'full_name' => 'Repository Patient',
            'gender_option_id' => $this->genderItem->id,
        ]);

        $this->repository = app(PatientVisitRepository::class);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_lock_visit_for_consultation_returns_visit_with_status_loaded(): void
    {
        $visit = $this->makeVisit();

        $locked = $this->repository->transaction(
            fn (): ?PatientVisit => $this->repository->lockVisitForConsultation($visit->id)
        );

        $this->assertInstanceOf(PatientVisit::class, $locked);
        $this->assertSame($visit->id, $locked->id);
        $this->assertTrue($locked->relationLoaded('statusOption'));
        $this->assertSame(VisitStatusResolver::WAITING_KEY, $locked->statusOption->key);
    }

    public function test_lock_visit_for_consultation_returns_null_for_unknown_visit(): void
    {
        $visit = $this->makeVisit();

        $locked = $this->repository->transaction(
            fn (): ?PatientVisit => $this->repository->lockVisitForConsultation($visit->id + 1000)
        );

        $this->assertNull($locked);
    }

    public function test_update_visit_status_persists_change_and_returns_refreshed_visit(): void
    {
        $visit = $this->makeVisit();

        $updated = $this->repository->updateVisitStatus($visit, $this->completedStatus->id);

        $this->assertSame($this->completedStatus->id, (int) $updated->status_option_id);
        $this->assertTrue($updated->relationLoaded('statusOption'));
        $this->assertSame(VisitStatusResolver::COMPLETED_KEY, $updated->statusOption->key);

        $this->assertDatabaseHas('patient_visits', [
            'id' => $visit->id,
            'status_option_id' => $this->completedStatus->id,
        ]);
    }

    public function test_update_visit_status_rejects_unknown_status_option(): void
    {
        $visit = $this->makeVisit();

        $this->expectException(QueryException::class);

        $this->repository->updateVisitStatus($visit, $this->completedStatus->id + 1000);
    }

    public function test_interface_resolves_to_patient_visit_repository(): void
    {
        $this->assertInstanceOf(
            PatientVisitRepository::class,
            app(PatientVisitInterface::class)
        );
    }

    public function test_today_queue_counts_by_status_uses_hospital_timezone_and_scopes_to_today(): void
    {
        // 2026-12-14 01:00:00 Asia/Yangon = 2026-12-13 18:30:00 UTC.
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 1, 0, 0, 'Asia/Yangon')
        );

        $this->makeVisit(['doctor_profile_id' => $this->doctor->id, 'queue_number' => 1, 'status_option_id' => $this->waitingStatus->id]);
        $this->makeVisit(['doctor_profile_id' => $this->doctor->id, 'queue_number' => 2, 'status_option_id' => $this->inConsultationStatus->id]);
        $this->makeVisit(['doctor_profile_id' => $this->otherDoctor->id, 'queue_number' => 1, 'status_option_id' => $this->completedStatus->id]);
        $this->makeVisit(['doctor_profile_id' => $this->otherDoctor->id, 'queue_number' => 2, 'status_option_id' => $this->cancelledStatus->id]);

        // Yesterday in Asia/Yangon must be excluded from today's counts.
        $this->makeVisit([
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => '2026-12-13',
            'queue_number' => 1,
            'status_option_id' => $this->waitingStatus->id,
        ]);

        $allCounts = $this->repository->todayQueueCountsByStatus($this->receptionistUser);

        $this->assertSame([
            'total' => 4,
            'waiting' => 1,
            'in_consultation' => 1,
            'completed' => 1,
            'cancelled' => 1,
        ], $allCounts);

        $filteredByDoctor = $this->repository->todayQueueCountsByStatus(
            $this->receptionistUser,
            $this->doctor->id
        );

        $this->assertSame([
            'total' => 2,
            'waiting' => 1,
            'in_consultation' => 1,
            'completed' => 0,
            'cancelled' => 0,
        ], $filteredByDoctor);
    }

    public function test_today_queue_counts_by_status_enforces_doctor_isolation_and_permission(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 10, 0, 0, 'Asia/Yangon')
        );

        $this->makeVisit(['doctor_profile_id' => $this->doctor->id, 'queue_number' => 1, 'status_option_id' => $this->waitingStatus->id]);
        $this->makeVisit(['doctor_profile_id' => $this->otherDoctor->id, 'queue_number' => 1, 'status_option_id' => $this->waitingStatus->id]);
        $this->makeVisit(['doctor_profile_id' => $this->otherDoctor->id, 'queue_number' => 2, 'status_option_id' => $this->completedStatus->id]);

        $ownCounts = $this->repository->todayQueueCountsByStatus($this->doctorUser);

        $this->assertSame([
            'total' => 1,
            'waiting' => 1,
            'in_consultation' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ], $ownCounts);

        // Doctor cannot inspect another doctor's counts by supplying their doctorProfileId.
        $tamperedCounts = $this->repository->todayQueueCountsByStatus(
            $this->doctorUser,
            $this->otherDoctor->id
        );

        $this->assertSame([
            'total' => 0,
            'waiting' => 0,
            'in_consultation' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ], $tamperedCounts);

        // Doctor without a linked DoctorProfile receives zero counts.
        $orphanDoctor = User::factory()->create();
        $orphanDoctor->assignRole('Doctor');

        $this->assertSame(0, $this->repository->todayQueueCountsByStatus($orphanDoctor)['total']);

        // Unauthorized user or null actor receives zero counts.
        $this->assertSame(0, $this->repository->todayQueueCountsByStatus($this->unauthorizedUser)['total']);
        $this->assertSame(0, $this->repository->todayQueueCountsByStatus(null)['total']);
    }

    public function test_paginated_queue_supports_search_filters_ordering_and_eager_loading(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 9, 0, 0, 'Asia/Yangon')
        );

        $patientAlpha = Patient::create([
            'patient_code' => 'PT-ALPHA-01',
            'full_name' => 'Alpha Myanmar',
        ]);
        $patientBeta = Patient::create([
            'patient_code' => 'PT-BETA-02',
            'full_name' => 'Beta Tun',
        ]);

        $visitOne = $this->makeVisit([
            'visit_code' => 'VIS-QUEUE-101',
            'patient_id' => $patientAlpha->id,
            'doctor_profile_id' => $this->doctor->id,
            'queue_number' => 2,
            'status_option_id' => $this->waitingStatus->id,
        ]);
        $visitTwo = $this->makeVisit([
            'visit_code' => 'VIS-QUEUE-102',
            'patient_id' => $patientBeta->id,
            'doctor_profile_id' => $this->otherDoctor->id,
            'queue_number' => 1,
            'status_option_id' => $this->inConsultationStatus->id,
        ]);

        // Yesterday's visit must not appear in default today's queue listing.
        $this->makeVisit([
            'visit_code' => 'VIS-OLD-999',
            'patient_id' => $patientAlpha->id,
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => '2026-12-13',
            'queue_number' => 1,
            'status_option_id' => $this->waitingStatus->id,
        ]);

        $allToday = $this->repository->paginatedQueue([], $this->receptionistUser, 10);
        $this->assertSame([$visitTwo->id, $visitOne->id], $allToday->getCollection()->pluck('id')->all());

        /** @var PatientVisit $loaded */
        $loaded = $allToday->getCollection()->first();
        $this->assertTrue($loaded->relationLoaded('patient'));
        $this->assertTrue($loaded->relationLoaded('doctorProfile'));
        $this->assertTrue($loaded->doctorProfile->relationLoaded('staff'));
        $this->assertTrue($loaded->doctorProfile->staff->relationLoaded('user'));
        $this->assertTrue($loaded->doctorProfile->staff->relationLoaded('department'));
        $this->assertTrue($loaded->relationLoaded('statusOption'));
        $this->assertTrue($loaded->relationLoaded('appointment'));
        $this->assertTrue($loaded->relationLoaded('consultation'));

        // Search by patient name, patient code, and visit code.
        $byName = $this->repository->paginatedQueue(['search' => 'Alpha'], $this->receptionistUser);
        $this->assertSame([$visitOne->id], $byName->getCollection()->pluck('id')->all());

        $byPatientCode = $this->repository->paginatedQueue(['search' => 'PT-BETA-02'], $this->receptionistUser);
        $this->assertSame([$visitTwo->id], $byPatientCode->getCollection()->pluck('id')->all());

        $byVisitCode = $this->repository->paginatedQueue(['search' => 'VIS-QUEUE-101'], $this->receptionistUser);
        $this->assertSame([$visitOne->id], $byVisitCode->getCollection()->pluck('id')->all());

        // Filter by doctor and visit status.
        $byDoctor = $this->repository->paginatedQueue(['doctor_profile_id' => $this->otherDoctor->id], $this->receptionistUser);
        $this->assertSame([$visitTwo->id], $byDoctor->getCollection()->pluck('id')->all());

        $byStatus = $this->repository->paginatedQueue(['status' => VisitStatusResolver::WAITING_KEY], $this->receptionistUser);
        $this->assertSame([$visitOne->id], $byStatus->getCollection()->pluck('id')->all());

        // Invalid status or doctor filter fails closed with empty paginator.
        $invalidStatus = $this->repository->paginatedQueue(['status' => 'unknown'], $this->receptionistUser);
        $this->assertSame(0, $invalidStatus->total());

        $invalidDoctor = $this->repository->paginatedQueue(['doctor_profile_id' => 'invalid'], $this->receptionistUser);
        $this->assertSame(0, $invalidDoctor->total());
    }

    public function test_paginated_queue_enforces_doctor_isolation_and_permission(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 9, 0, 0, 'Asia/Yangon')
        );

        $ownVisit = $this->makeVisit([
            'doctor_profile_id' => $this->doctor->id,
            'queue_number' => 1,
        ]);
        $this->makeVisit([
            'doctor_profile_id' => $this->otherDoctor->id,
            'queue_number' => 1,
        ]);

        $doctorQueue = $this->repository->paginatedQueue([], $this->doctorUser);
        $this->assertSame([$ownVisit->id], $doctorQueue->getCollection()->pluck('id')->all());

        // Doctor cannot query another doctor's queue via doctor_profile_id filter.
        $tamperedQueue = $this->repository->paginatedQueue(
            ['doctor_profile_id' => $this->otherDoctor->id],
            $this->doctorUser
        );
        $this->assertSame(0, $tamperedQueue->total());

        // Unauthorized user sees empty queue.
        $this->assertSame(0, $this->repository->paginatedQueue([], $this->unauthorizedUser)->total());
    }

    public function test_active_role_attribute_scopes_multi_role_user_between_doctor_and_receptionist(): void
    {
        CarbonImmutable::setTestNow(
            CarbonImmutable::create(2026, 12, 14, 9, 0, 0, 'Asia/Yangon')
        );

        $this->doctorUser->assignRole('Receptionist');

        $ownVisit = $this->makeVisit([
            'doctor_profile_id' => $this->doctor->id,
            'queue_number' => 1,
        ]);
        $otherVisit = $this->makeVisit([
            'doctor_profile_id' => $this->otherDoctor->id,
            'queue_number' => 1,
        ]);

        $doctorRole = Role::where('name', 'Doctor')->where('guard_name', 'web')->firstOrFail();
        $receptionistRole = Role::where('name', 'Receptionist')->where('guard_name', 'web')->firstOrFail();

        request()->attributes->set('activeRole', $doctorRole);
        $this->assertSame(
            [$ownVisit->id],
            $this->repository->paginatedQueue([], $this->doctorUser)->getCollection()->pluck('id')->all()
        );
        $this->assertNull($this->repository->findQueueVisitDetails($otherVisit->id, $this->doctorUser));

        request()->attributes->set('activeRole', $receptionistRole);
        $this->assertCount(
            2,
            $this->repository->paginatedQueue([], $this->doctorUser)->getCollection()
        );
        $this->assertNotNull($this->repository->findQueueVisitDetails($otherVisit->id, $this->doctorUser));

        request()->attributes->remove('activeRole');
    }

    public function test_find_queue_visit_details_loads_relationships_and_enforces_doctor_isolation(): void
    {
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);

        $addressId = DB::table('addresses')->insertGetId([
            'addressable_type' => User::class,
            'addressable_id' => $this->receptionistUser->id,
            'country_id' => $country->id,
            'address_line_1' => '123 Hospital Road',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $detailedPatient = Patient::create([
            'patient_code' => 'PT-DETAIL-1',
            'full_name' => 'Detailed Patient',
            'gender_option_id' => $this->genderItem->id,
            'residential_address_id' => $addressId,
        ]);

        $appointment = Appointment::create([
            'appointment_code' => 'APT-DETAIL-1',
            'patient_id' => $detailedPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::VISIT_DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->confirmedAppointmentStatus->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->receptionistUser->id,
        ]);

        $ownVisit = $this->makeVisit([
            'patient_id' => $detailedPatient->id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $this->doctor->id,
            'status_option_id' => $this->inConsultationStatus->id,
            'created_by' => $this->receptionistUser->id,
        ]);

        Consultation::create([
            'consultation_code' => 'CON-DETAIL-1',
            'patient_visit_id' => $ownVisit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->doctorUser->id,
        ]);

        $otherVisit = $this->makeVisit([
            'doctor_profile_id' => $this->otherDoctor->id,
            'queue_number' => 2,
        ]);

        $receptionistView = $this->repository->findQueueVisitDetails($ownVisit->id, $this->receptionistUser);
        $this->assertInstanceOf(PatientVisit::class, $receptionistView);
        $this->assertTrue($receptionistView->relationLoaded('patient'));
        $this->assertTrue($receptionistView->patient->relationLoaded('genderOption'));
        $this->assertTrue($receptionistView->patient->relationLoaded('residentialAddress'));
        $this->assertTrue($receptionistView->relationLoaded('appointment'));
        $this->assertTrue($receptionistView->appointment->relationLoaded('statusOption'));
        $this->assertTrue($receptionistView->relationLoaded('doctorProfile'));
        $this->assertTrue($receptionistView->doctorProfile->relationLoaded('staff'));
        $this->assertTrue($receptionistView->doctorProfile->staff->relationLoaded('user'));
        $this->assertTrue($receptionistView->doctorProfile->staff->relationLoaded('department'));
        $this->assertTrue($receptionistView->relationLoaded('statusOption'));
        $this->assertTrue($receptionistView->relationLoaded('creator'));
        $this->assertTrue($receptionistView->relationLoaded('consultation'));

        $this->assertNotNull($this->repository->findQueueVisitDetails($otherVisit->id, $this->receptionistUser));
        $this->assertNotNull($this->repository->findQueueVisitDetails($ownVisit->id, $this->doctorUser));
        $this->assertNull($this->repository->findQueueVisitDetails($otherVisit->id, $this->doctorUser));
        $this->assertNull($this->repository->findQueueVisitDetails($ownVisit->id, $this->unauthorizedUser));
    }

    public function test_visit_status_options_and_queue_doctor_filter_options(): void
    {
        $inactiveStaff = Staff::create([
            'user_id' => null,
            'full_name' => 'Inactive Doctor',
            'employee_code' => 'EMP-INACTIVE',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->inactiveStatus->id,
        ]);
        DoctorProfile::create([
            'staff_id' => $inactiveStaff->id,
            'license_number' => 'LIC-INACTIVE',
            'consultation_fee' => 90,
        ]);

        $statuses = $this->repository->visitStatusOptions();
        $this->assertSame(VisitStatusResolver::REQUIRED_KEYS, $statuses->pluck('key')->all());

        $receptionistDoctors = $this->repository->queueDoctorFilterOptions($this->receptionistUser);
        $this->assertSame([$this->doctor->id, $this->otherDoctor->id], $receptionistDoctors->pluck('id')->all());
        $this->assertTrue($receptionistDoctors->first()->relationLoaded('staff'));
        $this->assertTrue($receptionistDoctors->first()->staff->relationLoaded('department'));

        $doctorOnlyOptions = $this->repository->queueDoctorFilterOptions($this->doctorUser);
        $this->assertSame([$this->doctor->id], $doctorOnlyOptions->pluck('id')->all());

        $this->assertTrue($this->repository->queueDoctorFilterOptions($this->unauthorizedUser)->isEmpty());
    }

    private function makeVisit(array $overrides = []): PatientVisit
    {
        return PatientVisit::create(array_merge([
            'visit_code' => 'VIS-REPO-'.str()->random(10),
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => 1,
            'status_option_id' => $this->waitingStatus->id,
            'checked_in_at' => now(),
        ], $overrides));
    }
}
