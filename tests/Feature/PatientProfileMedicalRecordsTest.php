<?php

namespace Tests\Feature;

use App\Models\Consultation;
use App\Models\ConsultationDiagnosis;
use App\Models\Department;
use App\Models\Dispensing;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientMedicalRecord;
use App\Models\PatientVisit;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientProfileMedicalRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_profile_displays_only_its_own_completed_emr_as_read_only(): void
    {
        [$user, $patient] = $this->patientAccount('My EMR Patient', 'PT-SELF-EMR');
        [, $otherPatient] = $this->patientAccount('Other EMR Patient', 'PT-OTHER-EMR');
        $doctor = $this->doctorWithDepartment('Dr. Profile History', 'Cardiology');

        $bloodGroup = $this->option('blood-group', 'a-positive', 'A+');
        PatientMedicalRecord::create([
            'patient_id' => $patient->id,
            'record_number' => 'MR-SELF-1001',
            'blood_group_option_id' => $bloodGroup->id,
            'allergies' => 'Penicillin',
            'chronic_conditions' => 'Asthma',
            'past_medical_history' => 'Appendectomy',
            'family_medical_history' => 'Hypertension',
        ]);

        $completedStatus = $this->option('visit-status', 'completed', 'Completed');
        $activeStatus = $this->option('visit-status', 'in_consultation', 'In Consultation');
        $prescriptionStatus = $this->option('prescription-status', 'pending', 'Pending');
        $dispensingStatus = $this->option('dispensing-status', 'completed', 'Dispensed');

        $completedVisit = $this->visit($patient, $doctor, $completedStatus, '2026-05-01', 1);
        $consultation = $this->consultation($completedVisit, $doctor, '2026-05-01 10:00:00', 'Own completed complaint');
        ConsultationDiagnosis::create([
            'consultation_id' => $consultation->id,
            'diagnosis_name' => 'Own diagnosis',
            'is_primary' => true,
        ]);

        $prescription = Prescription::create([
            'prescription_code' => 'RX-SELF-1001',
            'consultation_id' => $consultation->id,
            'doctor_profile_id' => $doctor->id,
            'prescribed_at' => '2026-05-01 10:30:00',
            'status_option_id' => $prescriptionStatus->id,
            'created_by' => $doctor->staff->user_id,
        ]);
        $medicine = Medicine::create([
            'medicine_code' => 'MED-SELF-1001',
            'medicine_name' => 'Own Medicine',
            'unit_of_measure' => 'tablet',
        ]);
        PrescriptionItem::create([
            'prescription_id' => $prescription->id,
            'medicine_id' => $medicine->id,
            'dosage' => '1 tablet',
            'frequency' => 'Twice daily',
            'duration_days' => 5,
            'quantity' => 10,
        ]);
        Dispensing::create([
            'dispensing_code' => 'DSP-SELF-1001',
            'prescription_id' => $prescription->id,
            'dispensed_at' => '2026-05-01 11:00:00',
            'status_option_id' => $dispensingStatus->id,
            'dispensed_by' => $user->id,
        ]);

        $inProgressVisit = $this->visit($patient, $doctor, $activeStatus, '2026-05-02', 2);
        $this->consultation($inProgressVisit, $doctor, '2026-05-02 10:00:00', 'Must not appear');

        $otherVisit = $this->visit($otherPatient, $doctor, $completedStatus, '2026-05-03', 3);
        $this->consultation($otherVisit, $doctor, '2026-05-03 10:00:00', 'Other patient secret');

        $this->actingAs($user)
            ->get(route('profile.edit', ['tab' => 'medical-records']))
            ->assertOk()
            ->assertSee("activeTab: 'medical-records'", false)
            ->assertSee('MR-SELF-1001')
            ->assertSee('A+')
            ->assertSee('Penicillin')
            ->assertSee('Own diagnosis')
            ->assertSee('May 01, 2026')
            ->assertSee('Own completed complaint')
            ->assertSee('Dr. Profile History')
            ->assertSee('Cardiology')
            ->assertSee('Clinical assessment')
            ->assertSee('Rest and follow up')
            ->assertSee('Doctor note')
            ->assertSee('Own Medicine')
            ->assertSee('Twice daily')
            ->assertSee('5 days')
            ->assertSee('Dispensed')
            ->assertSee('120/80 mmHg')
            ->assertSee('72 bpm')
            ->assertSee('36.8 °C')
            ->assertSee('16 /min')
            ->assertSee('98.00%')
            ->assertSee('60.00 kg')
            ->assertSee('165.00 cm')
            ->assertSee('22.04')
            ->assertDontSee('Other patient secret')
            ->assertDontSee('Must not appear')
            ->assertDontSee('name="allergies"', false)
            ->assertDontSee('Save Medical Record');
    }

    public function test_patient_profile_shows_empty_states_when_no_emr_history_exists(): void
    {
        [$user] = $this->patientAccount('Empty EMR Patient', 'PT-EMPTY-EMR');

        $this->actingAs($user)
            ->get(route('profile.edit', ['tab' => 'medical-records']))
            ->assertOk()
            ->assertSee('No personal medical information has been added')
            ->assertSee('No diagnosis history is available')
            ->assertSee('No completed consultations are available')
            ->assertSee('No vital signs have been recorded')
            ->assertSee('No prescriptions are available');
    }

    private function patientAccount(string $name, string $code): array
    {
        $role = Role::query()->firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $patient = Patient::create([
            'user_id' => $user->id,
            'patient_code' => $code,
            'full_name' => $name,
        ]);

        return [$user, $patient];
    }

    private function doctorWithDepartment(string $name, string $departmentName): DoctorProfile
    {
        $department = Department::create([
            'department_code' => 'DEP-'.str()->upper(str()->random(8)),
            'name' => $departmentName,
        ]);
        $user = User::factory()->create([
            'first_name' => 'Dr. Profile',
            'last_name' => 'History',
        ]);
        $staff = Staff::create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-'.str()->upper(str()->random(8)),
            'full_name' => $name,
            'department_id' => $department->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.str()->upper(str()->random(8)),
        ]);
    }

    private function visit(Patient $patient, DoctorProfile $doctor, MasterDataItem $status, string $date, int $queue): PatientVisit
    {
        return PatientVisit::create([
            'visit_code' => 'VIS-'.str()->upper(str()->random(8)),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => $date,
            'queue_number' => $queue,
            'status_option_id' => $status->id,
        ]);
    }

    private function consultation(PatientVisit $visit, DoctorProfile $doctor, string $date, string $complaint): Consultation
    {
        return Consultation::create([
            'consultation_code' => 'CON-'.str()->upper(str()->random(8)),
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $doctor->id,
            'consulted_at' => $date,
            'chief_complaint' => $complaint,
            'assessment' => 'Clinical assessment',
            'treatment_plan' => 'Rest and follow up',
            'doctor_notes' => 'Doctor note',
            'systolic_bp' => 120,
            'diastolic_bp' => 80,
            'pulse_rate' => 72,
            'temperature' => 36.8,
            'respiratory_rate' => 16,
            'oxygen_saturation' => 98,
            'weight' => 60,
            'height' => 165,
            'bmi' => 22.04,
            'vitals_recorded_at' => $date,
        ]);
    }

    private function option(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            ['name' => $categoryKey, 'sort_order' => 1, 'is_active' => true]
        );

        return MasterDataItem::query()->create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'is_active' => true,
        ]);
    }
}
