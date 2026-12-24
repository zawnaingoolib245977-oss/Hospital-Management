<?php

namespace Tests\Feature;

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
use App\Services\VisitStatusResolver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationWorkflowFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const ROLE_SLUG = 'consultation-workflow-doctor';

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    private Patient $patient;

    private MasterDataItem $confirmedStatus;

    private MasterDataItem $noShowAppointmentStatus;

    private MasterDataItem $expiredAppointmentStatus;

    private MasterDataItem $waitingStatus;

    private MasterDataItem $inConsultationStatus;

    private MasterDataItem $completedVisitStatus;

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

        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            $status = MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);

            if ($key === 'confirmed') {
                $this->confirmedStatus = $status;
            } elseif ($key === 'no_show') {
                $this->noShowAppointmentStatus = $status;
            } elseif ($key === 'expired') {
                $this->expiredAppointmentStatus = $status;
            }
        }

        $visitCategory = MasterDataCategory::create([
            'key' => VisitStatusResolver::CATEGORY_KEY,
            'name' => 'Visit Status',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
            $status = MasterDataItem::create([
                'master_data_category_id' => $visitCategory->id,
                'key' => $key,
                'value' => ucwords(str_replace('_', ' ', $key)),
                'label' => ucwords(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);

            if ($key === VisitStatusResolver::WAITING_KEY) {
                $this->waitingStatus = $status;
            } elseif ($key === VisitStatusResolver::IN_CONSULTATION_KEY) {
                $this->inConsultationStatus = $status;
            } elseif ($key === VisitStatusResolver::COMPLETED_KEY) {
                $this->completedVisitStatus = $status;
            }
        }

        $department = Department::create([
            'department_code' => 'DEP-CONSULT-WORKFLOW',
            'name' => 'Consultation Workflow Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();
        $this->doctor = $this->makeDoctor(
            $this->doctorUser,
            $department,
            $activeStatus,
            'EMP-CONSULT-WORKFLOW',
            'LIC-CONSULT-WORKFLOW',
        );

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctor = $this->makeDoctor(
            $this->otherDoctorUser,
            $department,
            $activeStatus,
            'EMP-CONSULT-WORKFLOW-OTHER',
            'LIC-CONSULT-WORKFLOW-OTHER',
        );

        $role = Role::firstOrCreate([
            'name' => 'Consultation Workflow Doctor',
            'guard_name' => 'web',
        ]);

        foreach ([
            'appointments.view',
            'consultations.view',
            'consultations.create',
            'consultations.update',
        ] as $permissionName) {
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->doctorUser->assignRole($role);
        $this->otherDoctorUser->assignRole($role);

        $this->patient = Patient::create([
            'patient_code' => 'PT-CONSULT-WORKFLOW',
            'full_name' => 'Consultation Workflow Patient',
        ]);
    }

    public function test_assigned_doctor_can_start_complete_and_read_consultation(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $consultation = Consultation::query()
            ->where('patient_visit_id', $visit->id)
            ->firstOrFail();
        $this->assertSame((string) $this->doctor->consultation_fee, (string) $consultation->consultation_fee);

        $visit->refresh();
        $this->assertSame($this->inConsultationStatus->id, (int) $visit->status_option_id);
        $this->assertDatabaseHas('consultations', [
            'id' => $consultation->id,
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $this->doctor->id,
            'created_by' => $this->doctorUser->id,
        ]);

        $this->actingAs($this->doctorUser)
            ->patch(route('role.consultations.complete', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'chief_complaint' => 'Persistent headache',
                'symptoms' => 'Dizziness and fatigue',
                'medical_history' => 'No significant history',
                'physical_examination' => 'Alert and oriented',
                'temperature' => 37.5,
                'pulse_rate' => 72,
                'respiratory_rate' => 18,
                'systolic_bp' => 120,
                'diastolic_bp' => 80,
                'weight' => 65.25,
                'height' => 170.5,
                'oxygen_saturation' => 98.25,
                'assessment' => 'Tension headache',
                'treatment_plan' => 'Rest and hydration',
                'doctor_notes' => 'Review in one week',
                'consultation_code' => 'CON-TAMPERED',
                'doctor_profile_id' => $this->otherDoctor->id,
                'patient_visit_id' => 999,
                'updated_by' => $this->otherDoctorUser->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $consultation->refresh();
        $visit->refresh();

        $this->assertSame('Persistent headache', $consultation->chief_complaint);
        $this->assertSame('Tension headache', $consultation->assessment);
        $this->assertSame('Rest and hydration', $consultation->treatment_plan);
        $this->assertSame('65.25', (string) $consultation->weight);
        $this->assertSame($this->doctor->id, (int) $consultation->doctor_profile_id);
        $this->assertSame($this->doctorUser->id, (int) $consultation->updated_by);
        $this->assertSame($this->completedVisitStatus->id, (int) $visit->status_option_id);
    }

    public function test_doctor_can_start_an_early_checked_in_appointment_visit_before_its_scheduled_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 08:15:00', 'Asia/Yangon'));

        try {
            $appointment = $this->makeAppointment($this->doctor);
            $appointment->update(['start_time' => '09:00:00']);
            $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);
            $visit->update(['checked_in_at' => '2026-12-14 08:00:00']);

            $this->actingAs($this->doctorUser)
                ->post(route('role.consultations.start', [
                    'roleSlug' => self::ROLE_SLUG,
                    'patientVisit' => $visit->id,
                ]))
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertDatabaseHas('consultations', [
                'patient_visit_id' => $visit->id,
                'doctor_profile_id' => $this->doctor->id,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_no_show_appointment_visit_cannot_start_a_consultation(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $appointment->update(['status_option_id' => $this->noShowAppointmentStatus->id]);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'A no-show appointment cannot start a consultation.');

        $this->assertDatabaseMissing('consultations', ['patient_visit_id' => $visit->id]);
        $this->assertSame($this->waitingStatus->id, (int) $visit->fresh()->status_option_id);
    }

    public function test_expired_appointment_visit_cannot_start_a_consultation(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $appointment->update(['status_option_id' => $this->expiredAppointmentStatus->id]);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'An expired appointment cannot start a consultation.');

        $this->assertDatabaseMissing('consultations', ['patient_visit_id' => $visit->id]);
        $this->assertSame($this->waitingStatus->id, (int) $visit->fresh()->status_option_id);
    }

    public function test_nurse_records_vitals_before_doctor_starts_and_both_roles_lose_edit_access_after_completion(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);
        $visit->update(['visit_date' => now()->toDateString()]);

        $nurse = User::factory()->create();
        $nurseRole = Role::create(['name' => 'Nurse', 'guard_name' => 'web']);
        foreach ([
            'dashboard.view',
            'visits.view',
            'consultations.vitals.view',
            'consultations.vitals.create',
            'consultations.vitals.update',
        ] as $permissionName) {
            $nurseRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }
        $nurse->assignRole($nurseRole);

        $doctorRole = Role::create(['name' => 'Doctor', 'guard_name' => 'web']);
        foreach ([
            'dashboard.view',
            'visits.view',
            'consultations.view',
            'consultations.create',
            'consultations.update',
            'consultations.vitals.view',
            'consultations.vitals.create',
            'consultations.vitals.update',
        ] as $permissionName) {
            $doctorRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }
        $this->doctorUser->assignRole($doctorRole);

        $this->actingAs($nurse)
            ->get(route('role.dashboard', ['roleSlug' => 'nurse']))
            ->assertOk()
            ->assertSeeText('Today’s Patient Queue')
            ->assertSeeText('Pending Vital Signs')
            ->assertSeeText('Completed Vital Signs')
            ->assertSeeText('Appointment')
            ->assertSeeText($this->patient->full_name)
            ->assertSeeText('Patient Queue')
            ->assertSee(route('role.patient-visits.vitals.show', [
                'roleSlug' => 'nurse',
                'patientVisit' => $visit->id,
            ]));

        $vitalsUrl = route('role.patient-visits.vitals.show', [
            'roleSlug' => 'nurse',
            'patientVisit' => $visit->id,
        ]);
        $restrictedUser = User::factory()->create();
        $restrictedRole = Role::create(['name' => 'Vitals Read Only', 'guard_name' => 'web']);
        foreach (['visits.view', 'consultations.vitals.view'] as $permissionName) {
            $restrictedRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }
        $restrictedUser->assignRole($restrictedRole);
        $this->actingAs($restrictedUser)
            ->withSession(['active_role_id' => $restrictedRole->id])
            ->put(route('role.patient-visits.vitals.update', [
                'roleSlug' => 'vitals-read-only',
                'patientVisit' => $visit->id,
            ]), ['pulse_rate' => 72])
            ->assertForbidden();

        $this->actingAs($nurse)
            ->from($vitalsUrl)
            ->put($vitalsUrl, ['oxygen_saturation' => 101])
            ->assertRedirect($vitalsUrl)
            ->assertSessionHasErrors('oxygen_saturation');
        $this->assertDatabaseMissing('consultations', ['patient_visit_id' => $visit->id]);

        $this->actingAs($nurse)
            ->get($vitalsUrl)
            ->assertOk()
            ->assertSeeText('Vital Signs')
            ->assertDontSeeText('Diagnosis Name')
            ->assertDontSeeText('Complete Consultation');

        $this->actingAs($nurse)
            ->put($vitalsUrl, [
                'systolic_bp' => 120,
                'diastolic_bp' => 80,
                'pulse_rate' => 72,
                'temperature' => 37.2,
                'respiratory_rate' => 16,
                'oxygen_saturation' => 98,
                'weight' => 68,
                'height' => 170,
            ])
            ->assertRedirect($vitalsUrl)
            ->assertSessionHas('success');

        $consultation = Consultation::query()->where('patient_visit_id', $visit->id)->firstOrFail();
        $this->assertSame(1, Consultation::query()->where('patient_visit_id', $visit->id)->count());
        $this->assertNull($consultation->consulted_at);
        $this->assertSame('23.53', (string) $consultation->bmi);
        $this->assertSame($nurse->id, (int) $consultation->vitals_recorded_by);
        $this->assertNotNull($consultation->vitals_recorded_at);
        $this->assertSame($this->waitingStatus->id, (int) $visit->fresh()->status_option_id);

        $doctorVitalsUrl = route('role.patient-visits.vitals.update', [
            'roleSlug' => 'doctor',
            'patientVisit' => $visit->id,
        ]);
        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->put($doctorVitalsUrl, ['pulse_rate' => 74])
            ->assertRedirect(route('role.patient-visits.vitals.show', [
                'roleSlug' => 'doctor',
                'patientVisit' => $visit->id,
            ]));
        $this->assertSame($this->waitingStatus->id, (int) $visit->fresh()->status_option_id);
        $this->assertSame($this->doctorUser->id, (int) $consultation->fresh()->vitals_recorded_by);

        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->post(route('role.consultations.start', [
                'roleSlug' => 'doctor',
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->get(route('role.consultations.show', [
                'roleSlug' => 'doctor',
                'consultation' => $consultation->id,
            ]))
            ->assertOk()
            ->assertSee('value="120"', false)
            ->assertSee('value="80"', false)
            ->assertSee('value="98.00"', false);

        $consultation->refresh();
        $this->assertNotNull($consultation->consulted_at);
        $this->assertSame(1, Consultation::query()->where('patient_visit_id', $visit->id)->count());
        $this->assertSame($this->inConsultationStatus->id, (int) $visit->fresh()->status_option_id);

        $this->actingAs($nurse)
            ->withSession(['active_role_id' => $nurseRole->id])
            ->get(route('role.consultations.show', [
                'roleSlug' => 'nurse',
                'consultation' => $consultation->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->put($doctorVitalsUrl, ['pulse_rate' => 75])
            ->assertRedirect();
        $this->assertSame($this->inConsultationStatus->id, (int) $visit->fresh()->status_option_id);

        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->patch(route('role.consultations.complete', [
                'roleSlug' => 'doctor',
                'consultation' => $consultation->id,
            ]), ['assessment' => 'Reviewed'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($nurse)
            ->withSession(['active_role_id' => $nurseRole->id])
            ->get($vitalsUrl)
            ->assertOk()
            ->assertSeeText('BMI (kg/m²)')
            ->assertDontSee('Save Vital Signs');

        $this->actingAs($nurse)
            ->withSession(['active_role_id' => $nurseRole->id])
            ->put($vitalsUrl, ['pulse_rate' => 90])
            ->assertForbidden();

        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->get(route('role.patient-visits.vitals.show', [
                'roleSlug' => 'doctor',
                'patientVisit' => $visit->id,
            ]))
            ->assertOk()
            ->assertDontSee('Save Vital Signs');

        $this->actingAs($this->doctorUser)
            ->withSession(['active_role_id' => $doctorRole->id])
            ->put($doctorVitalsUrl, ['pulse_rate' => 90])
            ->assertForbidden();

        $this->assertSame(1, Consultation::query()->where('patient_visit_id', $visit->id)->count());
        $this->assertSame(75, (int) $consultation->fresh()->pulse_rate);
    }

    public function test_another_doctor_cannot_access_or_modify_consultation(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $consultation = Consultation::query()->where('patient_visit_id', $visit->id)->firstOrFail();

        $this->actingAs($this->otherDoctorUser)
            ->get(route('role.consultations.show', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->otherDoctorUser)
            ->patch(route('role.consultations.complete', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'assessment' => 'Unauthorized assessment',
            ])
            ->assertForbidden();

        $consultation->refresh();
        $this->assertNull($consultation->assessment);
    }

    public function test_duplicate_start_invalid_status_and_repeated_completion_are_rejected(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $consultation = Consultation::query()->where('patient_visit_id', $visit->id)->firstOrFail();

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'A consultation already exists for this patient visit.');

        $this->assertDatabaseCount('consultations', 1);

        $this->actingAs($this->doctorUser)
            ->patch(route('role.consultations.complete', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'assessment' => 'First completion',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->doctorUser)
            ->patch(route('role.consultations.complete', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), [
                'assessment' => 'Repeated completion',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Only in-consultation visits can be completed.');

        $consultation->refresh();
        $this->assertSame('First completion', $consultation->assessment);

        $invalidVisit = $this->makeVisit(
            $this->makeAppointment($this->doctor),
            $this->doctor,
            $this->completedVisitStatus,
            2,
        );

        $this->actingAs($this->doctorUser)
            ->post(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $invalidVisit->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'Only waiting visits can start a consultation.');

        $this->assertDatabaseCount('consultations', 1);
    }

    private function makeDoctor(
        User $user,
        Department $department,
        MasterDataItem $activeStatus,
        string $employeeCode,
        string $licenseNumber,
    ): DoctorProfile {
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => $employeeCode,
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $licenseNumber,
            'consultation_fee' => 100,
        ]);
    }

    private function makeAppointment(DoctorProfile $doctor): Appointment
    {
        return Appointment::create([
            'appointment_code' => 'APT-CONSULT-WORKFLOW-'.strtoupper(str()->random(8)),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->confirmedStatus->id,
            'booking_channel' => 'receptionist',
        ]);
    }

    private function makeVisit(
        Appointment $appointment,
        DoctorProfile $doctor,
        MasterDataItem $status,
        int $queueNumber,
    ): PatientVisit {
        return PatientVisit::create([
            'visit_code' => 'VIS-CONSULT-WORKFLOW-'.strtoupper(str()->random(8)),
            'patient_id' => $this->patient->id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => '2026-12-14',
            'queue_number' => $queueNumber,
            'status_option_id' => $status->id,
            'checked_in_at' => '2026-12-14 08:55:00',
            'created_by' => $this->doctorUser->id,
        ]);
    }
}
