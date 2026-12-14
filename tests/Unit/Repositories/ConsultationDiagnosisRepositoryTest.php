<?php

namespace Tests\Unit\Repositories;

use App\Contracts\ConsultationDiagnosisInterface;
use App\Models\Consultation;
use App\Models\ConsultationDiagnosis;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Staff;
use App\Models\User;
use App\Repositories\ConsultationDiagnosisRepository;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationDiagnosisRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private ConsultationDiagnosisRepository $repository;

    private User $creator;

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
            'department_code' => 'DEP-CONSULT-DIAG',
            'name' => 'Consultation Diagnosis Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->creator = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $this->creator->id,
            'full_name' => 'Consultation Diagnosis Doctor',
            'employee_code' => 'EMP-CONSULT-DIAG-1',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-CONSULT-DIAG-1',
            'consultation_fee' => 100,
        ]);

        $patient = Patient::create([
            'patient_code' => 'PT-CONSULT-DIAG',
            'full_name' => 'Consultation Diagnosis Patient',
        ]);

        $visit = PatientVisit::create([
            'visit_code' => 'VIS-CONSULT-DIAG-1',
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => 1,
            'status_option_id' => $waitingStatus->id,
            'checked_in_at' => now(),
        ]);

        $this->consultation = Consultation::create([
            'consultation_code' => 'CONSULT-DIAG-CODE-1',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->creator->id,
        ]);

        $this->repository = app(ConsultationDiagnosisRepository::class);
    }

    public function test_interface_resolves_to_consultation_diagnosis_repository(): void
    {
        $this->assertInstanceOf(
            ConsultationDiagnosisRepository::class,
            app(ConsultationDiagnosisInterface::class)
        );
    }

    public function test_create_many_for_consultation_persists_free_text_diagnoses(): void
    {
        $created = $this->repository->createManyForConsultation(
            $this->consultation->id,
            [
                [
                    'diagnosis_name' => '  Influenza  ',
                    'description' => '  Acute febrile illness  ',
                    'is_primary' => '1',
                ],
                [
                    'diagnosis_name' => 'Hypertension',
                    'is_primary' => '0',
                ],
            ],
            $this->creator->id
        );

        $this->assertSame(2, $created);
        $this->assertDatabaseCount('consultation_diagnoses', 2);

        $this->assertDatabaseHas('consultation_diagnoses', [
            'consultation_id' => $this->consultation->id,
            'diagnosis_code' => null,
            'diagnosis_name' => 'Influenza',
            'description' => 'Acute febrile illness',
            'is_primary' => 1,
            'created_by' => $this->creator->id,
        ]);

        $this->assertDatabaseHas('consultation_diagnoses', [
            'consultation_id' => $this->consultation->id,
            'diagnosis_code' => null,
            'diagnosis_name' => 'Hypertension',
            'description' => null,
            'is_primary' => 0,
            'created_by' => $this->creator->id,
        ]);
    }

    public function test_create_many_for_consultation_skips_rows_without_a_name(): void
    {
        $created = $this->repository->createManyForConsultation(
            $this->consultation->id,
            [
                ['diagnosis_name' => '   '],
                ['description' => 'Description without a name'],
                ['diagnosis_name' => 'Valid diagnosis'],
            ],
            $this->creator->id
        );

        $this->assertSame(1, $created);
        $this->assertDatabaseCount('consultation_diagnoses', 1);
        $this->assertDatabaseHas('consultation_diagnoses', [
            'consultation_id' => $this->consultation->id,
            'diagnosis_name' => 'Valid diagnosis',
        ]);
    }

    public function test_inherited_create_persists_a_consultation_diagnosis(): void
    {
        $diagnosis = $this->repository->create([
            'consultation_id' => $this->consultation->id,
            'diagnosis_code' => null,
            'diagnosis_name' => 'Asthma',
            'description' => null,
            'is_primary' => true,
            'created_by' => $this->creator->id,
        ]);

        $this->assertInstanceOf(ConsultationDiagnosis::class, $diagnosis);
        $this->assertDatabaseHas('consultation_diagnoses', [
            'id' => $diagnosis->id,
            'consultation_id' => $this->consultation->id,
            'diagnosis_name' => 'Asthma',
            'is_primary' => 1,
        ]);
    }
}
