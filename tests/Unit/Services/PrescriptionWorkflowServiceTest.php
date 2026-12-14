<?php

namespace Tests\Unit\Services;

use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Staff;
use App\Models\User;
use App\Services\Prescription\PrescriptionWorkflowService;
use App\Services\PrescriptionStatusResolver;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrescriptionWorkflowServiceTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private PrescriptionWorkflowService $service;

    private Patient $patient;

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

    private MasterDataItem $pendingPrescriptionStatus;

    private Medicine $activeMedicine;

    private Medicine $secondActiveMedicine;

    private Medicine $inactiveMedicine;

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

        $prescriptionCategory = MasterDataCategory::create([
            'key' => PrescriptionStatusResolver::CATEGORY_KEY,
            'name' => 'Prescription Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach (['pending', 'dispensed', 'cancelled'] as $index => $key) {
            $item = MasterDataItem::create([
                'master_data_category_id' => $prescriptionCategory->id,
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);

            if ($key === PrescriptionStatusResolver::PENDING_KEY) {
                $this->pendingPrescriptionStatus = $item;
            }
        }

        $department = Department::create([
            'department_code' => 'DEP-PRESCRIPTION-WORKFLOW',
            'name' => 'Prescription Workflow Department',
            'status_option_id' => $activeStatus->id,
        ]);

        [$this->doctorUser, $this->doctor] = $this->makeDoctor($department, $activeStatus, '1');
        [$this->otherDoctorUser, $this->otherDoctor] = $this->makeDoctor($department, $activeStatus, '2');

        $this->patient = Patient::create([
            'patient_code' => 'PT-PRESCRIPTION-WORKFLOW',
            'full_name' => 'Prescription Workflow Patient',
        ]);

        $this->activeMedicine = Medicine::create([
            'medicine_code' => 'MED-PRESCRIPTION-ACTIVE-1',
            'medicine_name' => 'Paracetamol',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->secondActiveMedicine = Medicine::create([
            'medicine_code' => 'MED-PRESCRIPTION-ACTIVE-2',
            'medicine_name' => 'Amoxicillin',
            'unit_of_measure' => 'capsule',
            'reorder_level' => 0,
            'is_active' => true,
        ]);

        $this->inactiveMedicine = Medicine::create([
            'medicine_code' => 'MED-PRESCRIPTION-INACTIVE',
            'medicine_name' => 'Inactive Medicine',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 0,
            'is_active' => false,
        ]);

        $this->service = app(PrescriptionWorkflowService::class);
    }

    public function test_doctor_can_create_prescription_with_multiple_items_for_completed_consultation(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $result = $this->service->create($consultation, [
            'notes' => 'Take with food.',
            'items' => [
                [
                    'medicine_id' => $this->activeMedicine->id,
                    'dosage' => '1 tablet',
                    'frequency' => 'Twice daily',
                    'duration_days' => 5,
                    'quantity' => 10,
                    'instructions' => 'After meals',
                ],
                [
                    'medicine_id' => $this->secondActiveMedicine->id,
                    'dosage' => '1 capsule',
                    'frequency' => 'Three times daily',
                    'duration_days' => 7,
                    'quantity' => 21,
                    'instructions' => null,
                ],
            ],
        ], $this->doctorUser);

        $this->assertTrue($result->successful);
        $this->assertNotNull($result->prescription);
        $this->assertSame('Take with food.', $result->prescription->notes);
        $this->assertMatchesRegularExpression(
            '/^RX-[A-Z0-9]{10}$/',
            $result->prescription->prescription_code
        );
        $this->assertSame(
            $this->pendingPrescriptionStatus->id,
            (int) $result->prescription->status_option_id
        );
        $this->assertCount(2, $result->prescription->items);

        $this->assertDatabaseHas('prescriptions', [
            'id' => $result->prescription->id,
            'consultation_id' => $consultation->id,
            'doctor_profile_id' => $this->doctor->id,
            'status_option_id' => $this->pendingPrescriptionStatus->id,
            'created_by' => $this->doctorUser->id,
        ]);
        $this->assertDatabaseCount('prescription_items', 2);
    }

    public function test_duplicate_prescription_for_same_consultation_is_rejected(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $first = $this->service->create($consultation, $this->itemPayload(), $this->doctorUser);
        $this->assertTrue($first->successful);

        $second = $this->service->create($consultation, $this->itemPayload(), $this->doctorUser);

        $this->assertFalse($second->successful);
        $this->assertSame('prescription_already_exists', $second->reasonCode);
        $this->assertDatabaseCount('prescriptions', 1);
    }

    public function test_prescription_requires_completed_consultation(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::IN_CONSULTATION_KEY
        );

        $result = $this->service->create($consultation, $this->itemPayload(), $this->doctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('consultation_not_completed', $result->reasonCode);
        $this->assertDatabaseCount('prescriptions', 0);
    }

    public function test_doctor_cannot_prescribe_for_another_doctors_consultation(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $result = $this->service->create($consultation, $this->itemPayload(), $this->otherDoctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('not_consultation_owner', $result->reasonCode);
        $this->assertDatabaseCount('prescriptions', 0);
    }

    public function test_inactive_medicine_is_rejected(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $result = $this->service->create($consultation, [
            'items' => [
                [
                    'medicine_id' => $this->inactiveMedicine->id,
                    'dosage' => '1 tablet',
                    'frequency' => 'Once daily',
                    'quantity' => 5,
                ],
            ],
        ], $this->doctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('inactive_medicine', $result->reasonCode);
        $this->assertDatabaseCount('prescriptions', 0);
    }

    public function test_prescription_requires_at_least_one_item(): void
    {
        $consultation = $this->makeConsultation(
            $this->doctor,
            VisitStatusResolver::COMPLETED_KEY
        );

        $result = $this->service->create($consultation, ['items' => []], $this->doctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('no_items', $result->reasonCode);
        $this->assertDatabaseCount('prescriptions', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(): array
    {
        return [
            'items' => [
                [
                    'medicine_id' => $this->activeMedicine->id,
                    'dosage' => '1 tablet',
                    'frequency' => 'Twice daily',
                    'duration_days' => 5,
                    'quantity' => 10,
                ],
            ],
        ];
    }

    private function makeDoctor(
        Department $department,
        MasterDataItem $activeStatus,
        string $suffix,
    ): array {
        $user = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => 'EMP-PRESCRIPTION-WORKFLOW-'.$suffix,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-PRESCRIPTION-WORKFLOW-'.$suffix,
            'consultation_fee' => 100,
        ]);

        return [$user, $doctor];
    }

    private function makeConsultation(
        DoctorProfile $doctor,
        string $visitStatusKey,
    ): Consultation {
        $visit = PatientVisit::create([
            'visit_code' => 'VIS-PRESCRIPTION-WORKFLOW-'.strtoupper(str()->random(8)),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => random_int(1, 100000),
            'status_option_id' => $this->visitStatuses[$visitStatusKey]->id,
        ]);

        return Consultation::create([
            'consultation_code' => 'CON-PRESCRIPTION-WORKFLOW-'.strtoupper(str()->random(8)),
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => now(),
        ]);
    }
}
