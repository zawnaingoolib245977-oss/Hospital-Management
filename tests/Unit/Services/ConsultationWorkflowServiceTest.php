<?php

namespace Tests\Unit\Services;

use App\Models\ConsultationDiagnosis;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Staff;
use App\Models\User;
use App\Services\Consultation\ConsultationWorkflowService;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class ConsultationWorkflowServiceTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private ConsultationWorkflowService $service;

    private Patient $patient;

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

    private Department $department;

    private MasterDataItem $activeStatus;

    protected function setUp(): void
    {
        parent::setUp();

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

        $this->department = Department::create([
            'department_code' => 'DEP-WORKFLOW',
            'name' => 'Workflow Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        [$this->doctorUser, $this->doctor] = $this->makeDoctor('1');
        [$this->otherDoctorUser, $this->otherDoctor] = $this->makeDoctor('2');

        $this->patient = Patient::create([
            'patient_code' => 'PT-WORKFLOW',
            'full_name' => 'Workflow Patient',
        ]);

        $this->service = app(ConsultationWorkflowService::class);
    }

    public function test_doctor_can_start_consultation_for_waiting_visit(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);

        $result = $this->service->start($visit->id, $this->doctorUser);

        $this->assertTrue($result->successful);
        $this->assertNotNull($result->consultation);
        $this->assertNotNull($result->visit);

        $consultation = $result->consultation;

        $this->assertSame($visit->id, (int) $consultation->patient_visit_id);
        $this->assertSame($this->doctor->id, (int) $consultation->doctor_profile_id);
        $this->assertSame($this->doctorUser->id, (int) $consultation->created_by);
        $this->assertNotNull($consultation->consulted_at);
        $this->assertMatchesRegularExpression('/^CON-[A-Z0-9]{10}$/', $consultation->consultation_code);

        $this->assertSame(
            $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY]->id,
            (int) $result->visit->status_option_id
        );
        $this->assertSame(
            VisitStatusResolver::IN_CONSULTATION_KEY,
            $result->visit->statusOption->key
        );

        $this->assertDatabaseHas('consultations', [
            'id' => $consultation->id,
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $this->doctor->id,
        ]);
        $this->assertDatabaseHas('patient_visits', [
            'id' => $visit->id,
            'status_option_id' => $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY]->id,
        ]);
    }

    public function test_duplicate_consultation_start_is_rejected(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);

        $first = $this->service->start($visit->id, $this->doctorUser);
        $this->assertTrue($first->successful);

        $second = $this->service->start($visit->id, $this->doctorUser);

        $this->assertFalse($second->successful);
        $this->assertSame('consultation_already_exists', $second->reasonCode);
        $this->assertNull($second->consultation);
        $this->assertDatabaseCount('consultations', 1);
    }

    public function test_doctor_cannot_start_consultation_for_another_doctors_visit(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);

        $result = $this->service->start($visit->id, $this->otherDoctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('not_visit_owner', $result->reasonCode);
        $this->assertDatabaseCount('consultations', 0);

        $visit->refresh();
        $this->assertSame(
            $this->visitStatuses[VisitStatusResolver::WAITING_KEY]->id,
            (int) $visit->status_option_id
        );
    }

    public function test_consultation_can_only_start_when_visit_is_waiting(): void
    {
        $invalidStatuses = [
            VisitStatusResolver::IN_CONSULTATION_KEY,
            VisitStatusResolver::COMPLETED_KEY,
            VisitStatusResolver::CANCELLED_KEY,
        ];

        foreach ($invalidStatuses as $index => $statusKey) {
            $visit = $this->makeVisit($this->doctor, $statusKey, $index + 1);

            $result = $this->service->start($visit->id, $this->doctorUser);

            $this->assertFalse($result->successful);
            $this->assertSame('invalid_visit_status', $result->reasonCode);
        }

        $this->assertDatabaseCount('consultations', 0);
    }

    public function test_doctor_can_complete_consultation_with_clinical_data(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        $this->assertTrue($started->successful);

        $result = $this->service->complete($started->consultation, [
            'chief_complaint' => 'Headache',
            'temperature' => 37.5,
            'assessment' => 'Tension headache',
            'treatment_plan' => 'Rest and hydration',
            'consultation_code' => 'TAMPERED-CODE',
            'patient_visit_id' => 999,
            'updated_by' => 999,
        ], $this->doctorUser);

        $this->assertTrue($result->successful);
        $this->assertNotNull($result->consultation);
        $this->assertNotNull($result->visit);

        $this->assertSame('Headache', $result->consultation->chief_complaint);
        $this->assertSame('Tension headache', $result->consultation->assessment);
        $this->assertSame('Rest and hydration', $result->consultation->treatment_plan);
        $this->assertSame($started->consultation->consultation_code, $result->consultation->consultation_code);
        $this->assertSame($visit->id, (int) $result->consultation->patient_visit_id);
        $this->assertSame($this->doctorUser->id, (int) $result->consultation->updated_by);

        $this->assertSame(
            VisitStatusResolver::COMPLETED_KEY,
            $result->visit->statusOption->key
        );

        $this->assertDatabaseHas('consultations', [
            'id' => $started->consultation->id,
            'chief_complaint' => 'Headache',
            'consultation_code' => $started->consultation->consultation_code,
            'updated_by' => $this->doctorUser->id,
        ]);
        $this->assertDatabaseHas('patient_visits', [
            'id' => $visit->id,
            'status_option_id' => $this->visitStatuses[VisitStatusResolver::COMPLETED_KEY]->id,
        ]);
    }

    public function test_completion_persists_multiple_diagnoses_with_one_primary(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        $this->assertTrue($started->successful);

        $result = $this->service->complete($started->consultation, [
            'assessment' => 'Dual diagnosis',
            'diagnoses' => [
                [
                    'diagnosis_name' => 'Influenza',
                    'description' => 'Acute febrile illness',
                    'is_primary' => '1',
                ],
                [
                    'diagnosis_name' => 'Hypertension',
                    'is_primary' => '0',
                ],
            ],
        ], $this->doctorUser);

        $this->assertTrue($result->successful);
        $this->assertDatabaseCount('consultation_diagnoses', 2);

        $this->assertDatabaseHas('consultation_diagnoses', [
            'consultation_id' => $started->consultation->id,
            'diagnosis_code' => null,
            'diagnosis_name' => 'Influenza',
            'description' => 'Acute febrile illness',
            'is_primary' => 1,
            'created_by' => $this->doctorUser->id,
        ]);

        $this->assertDatabaseHas('consultation_diagnoses', [
            'consultation_id' => $started->consultation->id,
            'diagnosis_code' => null,
            'diagnosis_name' => 'Hypertension',
            'description' => null,
            'is_primary' => 0,
            'created_by' => $this->doctorUser->id,
        ]);

        $this->assertSame(
            VisitStatusResolver::COMPLETED_KEY,
            $result->visit->statusOption->key
        );
    }

    public function test_completion_without_diagnoses_still_succeeds(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        $result = $this->service->complete($started->consultation, [
            'assessment' => 'No diagnoses recorded',
        ], $this->doctorUser);

        $this->assertTrue($result->successful);
        $this->assertDatabaseCount('consultation_diagnoses', 0);
        $this->assertSame(
            VisitStatusResolver::COMPLETED_KEY,
            $result->visit->statusOption->key
        );
    }

    public function test_completion_rejects_more_than_one_primary_diagnosis(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        $result = $this->service->complete($started->consultation, [
            'chief_complaint' => 'Should not be saved',
            'diagnoses' => [
                ['diagnosis_name' => 'Influenza', 'is_primary' => '1'],
                ['diagnosis_name' => 'Hypertension', 'is_primary' => '1'],
            ],
        ], $this->doctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('multiple_primary_diagnoses', $result->reasonCode);
        $this->assertDatabaseCount('consultation_diagnoses', 0);

        $started->consultation->refresh();
        $visit->refresh();

        $this->assertNull($started->consultation->chief_complaint);

        $this->assertSame(
            $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY]->id,
            (int) $visit->status_option_id
        );
    }

    public function test_completion_rolls_back_when_diagnosis_persistence_fails(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        Event::listen(
            'eloquent.creating: '.ConsultationDiagnosis::class,
            function (): void {
                throw new RuntimeException('Simulated diagnosis failure.');
            }
        );

        try {
            $this->service->complete($started->consultation, [
                'chief_complaint' => 'Should be rolled back',
                'diagnoses' => [
                    ['diagnosis_name' => 'Influenza', 'is_primary' => '1'],
                ],
            ], $this->doctorUser);

            $this->fail('Expected the simulated diagnosis failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated diagnosis failure.', $exception->getMessage());
        }

        $started->consultation->refresh();
        $visit->refresh();

        $this->assertNull($started->consultation->chief_complaint);
        $this->assertDatabaseCount('consultation_diagnoses', 0);

        $this->assertSame(
            $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY]->id,
            (int) $visit->status_option_id
        );
    }

    public function test_doctor_cannot_complete_another_doctors_consultation(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        $result = $this->service->complete($started->consultation, [
            'chief_complaint' => 'Should not be saved',
        ], $this->otherDoctorUser);

        $this->assertFalse($result->successful);
        $this->assertSame('not_visit_owner', $result->reasonCode);

        $started->consultation->refresh();
        $visit->refresh();

        $this->assertNull($started->consultation->chief_complaint);
        $this->assertSame(
            $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY]->id,
            (int) $visit->status_option_id
        );
    }

    public function test_consultation_can_only_complete_when_visit_is_in_consultation(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);
        $started = $this->service->start($visit->id, $this->doctorUser);

        $first = $this->service->complete($started->consultation, [], $this->doctorUser);
        $this->assertTrue($first->successful);

        $second = $this->service->complete($started->consultation, [], $this->doctorUser);

        $this->assertFalse($second->successful);
        $this->assertSame('invalid_visit_status', $second->reasonCode);
    }

    public function test_consultation_start_rolls_back_when_visit_status_update_fails(): void
    {
        $visit = $this->makeVisit($this->doctor, VisitStatusResolver::WAITING_KEY);

        Event::listen('eloquent.updating: '.PatientVisit::class, function (): void {
            throw new RuntimeException('Simulated visit status failure.');
        });

        try {
            $this->service->start($visit->id, $this->doctorUser);
            $this->fail('Expected the simulated visit status failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated visit status failure.', $exception->getMessage());
        }

        $this->assertDatabaseCount('consultations', 0);

        $visit->refresh();
        $this->assertSame(
            $this->visitStatuses[VisitStatusResolver::WAITING_KEY]->id,
            (int) $visit->status_option_id
        );
    }

    /**
     * @return array{0: User, 1: DoctorProfile}
     */
    private function makeDoctor(string $suffix): array
    {
        $user = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Workflow Doctor '.$suffix,
            'employee_code' => 'EMP-WORKFLOW-'.$suffix,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-WORKFLOW-'.$suffix,
            'consultation_fee' => 100,
        ]);

        return [$user, $doctor];
    }

    private function makeVisit(
        DoctorProfile $doctor,
        string $statusKey,
        int $queueNumber = 1
    ): PatientVisit {
        return PatientVisit::create([
            'visit_code' => 'VIS-WORKFLOW-'.str()->random(10),
            'patient_id' => $this->patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => self::VISIT_DATE,
            'queue_number' => $queueNumber,
            'status_option_id' => $this->visitStatuses[$statusKey]->id,
            'checked_in_at' => now(),
        ]);
    }
}
