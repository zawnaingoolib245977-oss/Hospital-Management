<?php

namespace Tests\Unit\Repositories;

use App\Contracts\ConsultationInterface;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Staff;
use App\Models\User;
use App\Repositories\ConsultationRepository;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private ConsultationRepository $repository;

    private User $creator;

    private Patient $patient;

    private DoctorProfile $doctor;

    private PatientVisit $visit;

    private MasterDataItem $waitingStatus;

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

        $this->waitingStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::WAITING_KEY,
            'value' => 'Waiting',
            'label' => 'Waiting',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $department = Department::create([
            'department_code' => 'DEP-CONSULT',
            'name' => 'Consultation Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->creator = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $this->creator->id,
            'full_name' => 'Consultation Doctor',
            'employee_code' => 'EMP-CONSULT-1',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-CONSULT-1',
            'consultation_fee' => 100,
        ]);

        $this->patient = Patient::create([
            'patient_code' => 'PT-CONSULT',
            'full_name' => 'Consultation Patient',
        ]);

        $this->visit = PatientVisit::create([
            'visit_code' => 'VIS-CONSULT-1',
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => 1,
            'status_option_id' => $this->waitingStatus->id,
            'checked_in_at' => now(),
        ]);

        $this->repository = app(ConsultationRepository::class);
    }

    public function test_interface_resolves_to_consultation_repository(): void
    {
        $this->assertInstanceOf(
            ConsultationRepository::class,
            app(ConsultationInterface::class)
        );
    }

    public function test_find_by_patient_visit_id_returns_consultation(): void
    {
        $consultation = $this->makeConsultation();

        $found = $this->repository->findByPatientVisitId($this->visit->id);

        $this->assertInstanceOf(Consultation::class, $found);
        $this->assertSame($consultation->id, $found->id);
        $this->assertSame($this->visit->id, (int) $found->patient_visit_id);
    }

    public function test_find_by_patient_visit_id_returns_null_for_unknown_visit(): void
    {
        $this->assertNull(
            $this->repository->findByPatientVisitId($this->visit->id + 1000)
        );
    }

    public function test_find_consultation_details_loads_required_relationships(): void
    {
        $consultation = $this->makeConsultation();

        $found = $this->repository->findConsultationDetails($consultation->id);

        $this->assertInstanceOf(Consultation::class, $found);
        $this->assertTrue($found->relationLoaded('patientVisit'));
        $this->assertTrue($found->patientVisit->relationLoaded('patient'));
        $this->assertTrue($found->patientVisit->relationLoaded('statusOption'));
        $this->assertTrue($found->relationLoaded('doctorProfile'));
        $this->assertTrue($found->doctorProfile->relationLoaded('staff'));
        $this->assertTrue($found->doctorProfile->staff->relationLoaded('user'));
        $this->assertTrue($found->doctorProfile->staff->relationLoaded('department'));
        $this->assertTrue($found->relationLoaded('creator'));
        $this->assertTrue($found->relationLoaded('updater'));

        $this->assertSame($this->patient->id, $found->patientVisit->patient->id);
        $this->assertSame($this->creator->id, $found->creator->id);
    }

    public function test_find_consultation_details_returns_null_for_unknown_consultation(): void
    {
        $consultation = $this->makeConsultation();

        $this->assertNull(
            $this->repository->findConsultationDetails($consultation->id + 1000)
        );
    }

    public function test_consultation_code_exists_detects_existing_and_missing_codes(): void
    {
        $this->makeConsultation();

        $this->assertTrue(
            $this->repository->consultationCodeExists('CONSULT-CODE-1')
        );
        $this->assertFalse(
            $this->repository->consultationCodeExists('CONSULT-CODE-MISSING')
        );
    }

    public function test_consultation_code_exists_can_ignore_the_current_consultation(): void
    {
        $consultation = $this->makeConsultation();

        $this->assertTrue(
            $this->repository->consultationCodeExists('CONSULT-CODE-1')
        );
        $this->assertFalse(
            $this->repository->consultationCodeExists('CONSULT-CODE-1', $consultation->id)
        );
    }

    public function test_inherited_create_persists_consultation(): void
    {
        $consultation = $this->repository->create([
            'consultation_code' => 'CONSULT-INHERITED',
            'patient_visit_id' => $this->visit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->creator->id,
        ]);

        $this->assertInstanceOf(Consultation::class, $consultation);
        $this->assertDatabaseHas('consultations', [
            'id' => $consultation->id,
            'consultation_code' => 'CONSULT-INHERITED',
        ]);
    }

    private function makeConsultation(): Consultation
    {
        return Consultation::create([
            'consultation_code' => 'CONSULT-CODE-1',
            'patient_visit_id' => $this->visit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->creator->id,
        ]);
    }
}
