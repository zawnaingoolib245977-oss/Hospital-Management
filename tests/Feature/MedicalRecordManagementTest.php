<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\ConsultationDiagnosis;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalRecordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_hospital_admin_can_create_and_update_a_patients_medical_record(): void
    {
        $admin = $this->userWithPermissions('Hospital Admin', [
            'medical-records.view', 'medical-records.create', 'medical-records.update',
        ]);
        $patient = $this->patient();
        $bloodGroup = $this->statusOption('blood-group', 'a-positive');
        $slug = 'hospital-admin';

        $this->actingAs($admin)
            ->get($this->roleRoute('role.medical-records.create', $slug, ['patient' => $patient->id]))
            ->assertOk()
            ->assertSee('Create Medical Record');

        $this->actingAs($admin)
            ->put($this->roleRoute('role.medical-records.store', $slug, ['patient' => $patient->id]), [
                'blood_group_option_id' => $bloodGroup->id,
                'allergies' => 'Penicillin',
                'chronic_conditions' => 'Asthma',
                'past_medical_history' => 'Childhood admission',
                'family_medical_history' => 'Hypertension',
                'notes' => 'Review annually',
            ])
            ->assertRedirect($this->roleRoute('role.medical-records.show', $slug, ['patient' => $patient->id]));

        $record = PatientMedicalRecord::query()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertSame('Penicillin', $record->allergies);
        $this->assertSame($bloodGroup->id, $record->blood_group_option_id);
        $this->assertSame('MR-', substr($record->record_number, 0, 3));

        $this->actingAs($admin)
            ->put($this->roleRoute('role.medical-records.store', $slug, ['patient' => $patient->id]), [
                'allergies' => 'None known',
                'chronic_conditions' => 'Asthma',
            ])
            ->assertRedirect($this->roleRoute('role.medical-records.show', $slug, ['patient' => $patient->id]));

        $this->assertSame(1, PatientMedicalRecord::query()->where('patient_id', $patient->id)->count());
        $this->assertSame('None known', $record->fresh()->allergies);
    }

    public function test_nurse_can_view_but_cannot_create_or_update_medical_record(): void
    {
        $nurse = $this->userWithPermissions('Nurse', ['medical-records.view']);
        $patient = $this->patient();
        $this->createVisit($patient);
        $slug = 'nurse';

        $this->actingAs($nurse)
            ->get($this->roleRoute('role.medical-records.show', $slug, ['patient' => $patient->id]))
            ->assertOk();

        $this->actingAs($nurse)
            ->get($this->roleRoute('role.medical-records.create', $slug, ['patient' => $patient->id]))
            ->assertForbidden();

        $unvisitedPatient = $this->patient();
        $this->actingAs($nurse)
            ->get($this->roleRoute('role.medical-records.index', $slug))
            ->assertOk()
            ->assertSee($patient->patient_code)
            ->assertDontSee($unvisitedPatient->patient_code);
    }

    public function test_doctor_record_access_is_limited_to_patients_with_their_own_visits(): void
    {
        $doctorUser = $this->userWithPermissions('Doctor', [
            'medical-records.view', 'medical-records.create', 'medical-records.update',
        ]);
        $patientInScope = $this->patient();
        $patientOutOfScope = $this->patient();
        $this->createVisit($patientInScope, $doctorUser);

        $policy = app(\App\Policies\PatientMedicalRecordPolicy::class);

        $this->assertTrue($policy->view($doctorUser, $patientInScope));
        $this->assertTrue($policy->create($doctorUser, $patientInScope));
        $this->assertTrue($policy->update($doctorUser, $patientInScope));
        $this->assertFalse($policy->view($doctorUser, $patientOutOfScope));
        $this->assertFalse($policy->create($doctorUser, $patientOutOfScope));

        $this->actingAs($doctorUser)
            ->get($this->roleRoute('role.medical-records.index', 'doctor'))
            ->assertOk()
            ->assertSee($patientInScope->patient_code)
            ->assertDontSee($patientOutOfScope->patient_code);
    }

    public function test_doctor_sees_only_own_consultation_notes_for_a_shared_patient(): void
    {
        $doctorA = $this->userWithPermissions('Doctor', ['medical-records.view']);
        $doctorB = User::factory()->create();
        $patient = $this->patient();
        $visitA = $this->createVisit($patient, $doctorA);
        $visitB = $this->createVisit($patient, $doctorB);

        $consultationCodes = [];
        foreach ([[$visitA, 'Doctor A private note'], [$visitB, 'Doctor B private note']] as [$visit, $note]) {
            $code = 'CON-'.str()->upper(str()->random(8));
            $consultationCodes[] = $code;
            Consultation::create([
                'consultation_code' => $code,
                'patient_visit_id' => $visit->id,
                'doctor_profile_id' => $visit->doctor_profile_id,
                'consulted_at' => now(),
                'doctor_notes' => $note,
            ]);
        }

        $this->actingAs($doctorA)
            ->get($this->roleRoute('role.medical-records.show', 'doctor', ['patient' => $patient->id]))
            ->assertOk()
            ->assertSee($consultationCodes[0])
            ->assertDontSee($consultationCodes[1]);

        $unrelated = $this->patient();
        $this->actingAs($doctorA)
            ->get($this->roleRoute('role.medical-records.show', 'doctor', ['patient' => $unrelated->id]))
            ->assertForbidden();
    }

    public function test_medical_record_page_reads_chronological_encounters_without_copying_them(): void
    {
        $admin = $this->userWithPermissions('Hospital Admin', ['medical-records.view']);
        $patient = $this->patient();
        $doctorUser = User::factory()->create();
        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'employee_code' => 'EMP-'.str()->upper(str()->random(8)),
            'full_name' => 'Dr History Test',
        ]);
        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.str()->upper(str()->random(8)),
        ]);
        $status = $this->statusOption('visit-status', 'completed');

        foreach ([
            ['date' => '2026-01-10', 'complaint' => 'Earlier visit', 'diagnosis' => 'Earlier diagnosis'],
            ['date' => '2026-02-10', 'complaint' => 'Recent visit', 'diagnosis' => 'Recent diagnosis'],
        ] as $index => $entry) {
            $visit = PatientVisit::create([
                'visit_code' => 'VIS-'.str()->upper(str()->random(8)),
                'patient_id' => $patient->id,
                'doctor_profile_id' => $doctor->id,
                'visit_date' => $entry['date'],
                'queue_number' => $index + 1,
                'status_option_id' => $status->id,
            ]);
            $consultation = Consultation::create([
                'consultation_code' => 'CON-'.str()->upper(str()->random(8)),
                'patient_visit_id' => $visit->id,
                'doctor_profile_id' => $doctor->id,
                'consulted_at' => $entry['date'].' 09:00:00',
                'chief_complaint' => $entry['complaint'],
                'temperature' => 37.0,
                'pulse_rate' => 75,
                'weight' => 60,
                'height' => 165,
                'assessment' => 'Stable',
            ]);
            ConsultationDiagnosis::create([
                'consultation_id' => $consultation->id,
                'diagnosis_name' => $entry['diagnosis'],
                'is_primary' => true,
            ]);

            if ($index === 1) {
                Prescription::create([
                    'prescription_code' => 'RX-'.str()->upper(str()->random(8)),
                    'consultation_id' => $consultation->id,
                    'doctor_profile_id' => $doctor->id,
                    'prescribed_at' => $entry['date'].' 09:30:00',
                    'status_option_id' => $this->statusOption('prescription-status', 'issued')->id,
                    'created_by' => $doctorUser->id,
                ]);
            }
        }

        $prescriptionCode = Prescription::query()->firstOrFail()->prescription_code;
        $this->actingAs($admin)
            ->get($this->roleRoute('role.medical-records.show', 'hospital-admin', ['patient' => $patient->id]))
            ->assertOk()
            ->assertSeeInOrder(['Recent visit', 'Recent diagnosis', 'Earlier visit', 'Earlier diagnosis'])
            ->assertSee('Vital Signs')
            ->assertSee($prescriptionCode)
            ->assertSee('37.0')
            ->assertSee('75');

        $this->assertSame(0, PatientMedicalRecord::query()->where('patient_id', $patient->id)->count());
    }

    public function test_medical_record_landing_page_searches_and_paginates_patient_records(): void
    {
        $admin = $this->userWithPermissions('Hospital Admin', ['medical-records.view']);
        $patient = $this->patient([
            'full_name' => 'Searchable Medical Patient',
            'patient_code' => 'PT-MED-SEARCH',
        ]);
        $bloodGroup = $this->statusOption('blood-group', 'o-positive');
        PatientMedicalRecord::create([
            'patient_id' => $patient->id,
            'record_number' => 'MR-'.str()->upper(str()->random(10)),
            'blood_group_option_id' => $bloodGroup->id,
            'allergies' => 'None known',
        ]);
        $this->createVisit($patient);

        $this->actingAs($admin)
            ->get($this->roleRoute('role.medical-records.index', 'hospital-admin').'?search=PT-MED-SEARCH')
            ->assertOk()
            ->assertSee('Searchable Medical Patient')
            ->assertSee('PT-MED-SEARCH')
            ->assertSee('O-positive')
            ->assertSee(now()->format('M d, Y'));

        for ($index = 0; $index < 11; $index++) {
            $this->patient([
                'full_name' => sprintf('Paginated Patient %02d', $index),
                'patient_code' => sprintf('PT-PAGE-%02d', $index),
            ]);
        }

        $this->actingAs($admin)
            ->get($this->roleRoute('role.medical-records.index', 'hospital-admin').'?page=2')
            ->assertOk()
            ->assertSee('Paginated Patient 10');
    }

    public function test_medical_record_patient_list_sorts_by_latest_visit_date_with_no_visit_patients_last(): void
    {
        $admin = $this->userWithPermissions('Hospital Admin', ['medical-records.view']);

        $oldest = $this->patient(['full_name' => 'Aaron Oldest', 'patient_code' => 'PT-VISIT-OLDEST']);
        $this->createVisit($oldest, visitDate: '2026-01-05');
        $this->createVisit($oldest, visitDate: '2026-02-20');

        $recent = $this->patient(['full_name' => 'Zoe Recent', 'patient_code' => 'PT-VISIT-RECENT']);
        $this->createVisit($recent, visitDate: '2026-02-01');
        $this->createVisit($recent, visitDate: '2026-03-10');

        $middle = $this->patient(['full_name' => 'Mike Middle', 'patient_code' => 'PT-VISIT-MIDDLE']);
        $this->createVisit($middle, visitDate: '2026-02-25');

        $noVisitA = $this->patient(['full_name' => 'Anna No Visit', 'patient_code' => 'PT-NO-VISIT-A']);
        $noVisitB = $this->patient(['full_name' => 'Ben No Visit', 'patient_code' => 'PT-NO-VISIT-B']);

        $response = $this->actingAs($admin)
            ->get($this->roleRoute('role.medical-records.index', 'hospital-admin'))
            ->assertOk();

        $patients = $response->viewData('patients');
        $this->assertSame(
            [$recent->id, $middle->id, $oldest->id, $noVisitA->id, $noVisitB->id],
            $patients->pluck('id')->all()
        );
        $this->assertSame(
            ['2026-03-10', '2026-02-25', '2026-02-20', null, null],
            $patients->pluck('last_visit_date')
                ->map(fn ($date) => $date ? \Illuminate\Support\Carbon::parse($date)->toDateString() : null)
                ->all()
        );
    }

    public function test_medical_record_patient_list_breaks_latest_visit_date_ties_by_name_ascending(): void
    {
        $admin = $this->userWithPermissions('Hospital Admin', ['medical-records.view']);
        $date = '2026-03-15';

        $charlie = $this->patient(['full_name' => 'Charlie Same Day', 'patient_code' => 'PT-TIE-C']);
        $alice = $this->patient(['full_name' => 'Alice Same Day', 'patient_code' => 'PT-TIE-A']);
        $bob = $this->patient(['full_name' => 'Bob Same Day', 'patient_code' => 'PT-TIE-B']);

        foreach ([$charlie, $alice, $bob] as $patient) {
            $this->createVisit($patient, visitDate: $date);
        }

        $response = $this->actingAs($admin)
            ->get($this->roleRoute('role.medical-records.index', 'hospital-admin'))
            ->assertOk()
            ->assertSeeInOrder(['Alice Same Day', 'Bob Same Day', 'Charlie Same Day']);

        $this->assertSame(
            [$alice->id, $bob->id, $charlie->id],
            $response->viewData('patients')->pluck('id')->all()
        );
    }

    private function patient(array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'patient_code' => 'PT-'.str()->upper(str()->random(8)),
            'full_name' => 'Medical Record Patient',
        ], $overrides));
    }

    private function userWithPermissions(string $roleName, array $permissions): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

        foreach ($permissions as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function statusOption(string $categoryKey, string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true]
        );

        return MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => $key],
            ['value' => ucfirst($key), 'label' => ucfirst($key), 'is_active' => true]
        );
    }

    private function createVisit(Patient $patient, ?User $doctorUser = null, ?string $visitDate = null): PatientVisit
    {
        $doctorUser ??= User::factory()->create();
        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'employee_code' => 'EMP-'.str()->upper(str()->random(8)),
            'full_name' => 'Dr Visit Test',
        ]);
        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.str()->upper(str()->random(8)),
        ]);

        return PatientVisit::create([
            'visit_code' => 'VIS-'.str()->upper(str()->random(8)),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => $visitDate ?? now()->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $this->statusOption('visit-status', 'waiting')->id,
        ]);
    }
}
