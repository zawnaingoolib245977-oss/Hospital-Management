<?php

namespace Tests\Feature;

use App\Contracts\ConsultationInterface;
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
use App\Services\Consultations;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationViewsTest extends TestCase
{
    use RefreshDatabase;

    private const ROLE_SLUG = 'doctor';

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    private Patient $patient;

    private MasterDataItem $confirmedStatus;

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
            'department_code' => 'DEP-CONSULT-VIEW',
            'name' => 'Consultation View Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();
        $this->doctor = $this->makeDoctor($this->doctorUser, $department, $activeStatus, 'EMP-CONSULT-VIEW', 'LIC-CONSULT-VIEW');

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctor = $this->makeDoctor($this->otherDoctorUser, $department, $activeStatus, 'EMP-CONSULT-OTHER', 'LIC-CONSULT-OTHER');

        $role = Role::firstOrCreate([
            'name' => 'Doctor',
            'guard_name' => 'web',
        ]);

        foreach ([
            'appointments.view',
            'visits.view',
            'consultations.view',
            'consultations.vitals.view',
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
            'patient_code' => 'PT-CONSULT-VIEW',
            'full_name' => 'Consultation View Patient',
        ]);
    }

    public function test_appointment_detail_shows_start_consultation_for_waiting_visit(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::ROLE_SLUG,
                'id' => $appointment->id,
            ]))
            ->assertOk()
            ->assertSeeText('Start Consultation')
            ->assertSee(route('role.consultations.start', [
                'roleSlug' => self::ROLE_SLUG,
                'patientVisit' => $visit->id,
            ]), false);
    }

    public function test_other_doctor_cannot_see_start_consultation_action(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->waitingStatus, 1);

        $this->actingAs($this->otherDoctorUser)
            ->get(route('role.appointments.show', [
                'roleSlug' => self::ROLE_SLUG,
                'id' => $appointment->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('patient_visits', ['id' => $visit->id]);
    }

    public function test_consultation_page_shows_complete_form_for_in_consultation_visit(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->inConsultationStatus, 1);
        $consultation = $this->makeConsultation($visit);

        $this->actingAs($this->doctorUser)
            ->get(route('role.consultations.show', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertOk()
            ->assertSeeText('Clinical Information')
            ->assertSeeText('Complete Consultation')
            ->assertSeeText('Chief Complaint')
            ->assertSeeText('Oxygen Saturation')
            ->assertSee(route('role.consultations.complete', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), false);
    }

    public function test_consultation_records_is_active_on_consultation_and_vital_sign_pages(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->inConsultationStatus, 1);
        $consultation = $this->makeConsultation($visit);
        $patientQueueUrl = route('role.patient-visits.index', ['roleSlug' => self::ROLE_SLUG]);
        $consultationRecordsUrl = route('role.consultations.index', ['roleSlug' => self::ROLE_SLUG]);

        foreach ([
            route('role.consultations.show', ['roleSlug' => self::ROLE_SLUG, 'consultation' => $consultation->id]),
            route('role.patient-visits.vitals.show', ['roleSlug' => self::ROLE_SLUG, 'patientVisit' => $visit->id]),
        ] as $url) {
            $html = $this->actingAs($this->doctorUser)->get($url)->assertOk()->getContent();
            $this->assertSidebarLinkActive($html, $patientQueueUrl, false);
            $this->assertSidebarLinkActive($html, $consultationRecordsUrl, true);
        }

        $queueHtml = $this->actingAs($this->doctorUser)
            ->get($patientQueueUrl)
            ->assertOk()
            ->getContent();
        $this->assertSidebarLinkActive($queueHtml, $patientQueueUrl, true);
        $this->assertSidebarLinkActive($queueHtml, $consultationRecordsUrl, false);
    }

    private function assertSidebarLinkActive(string $html, string $url, bool $active): void
    {
        $linkStart = strpos($html, '<a href="'.$url.'"');
        $this->assertNotFalse($linkStart);
        $linkEnd = strpos($html, '</a>', $linkStart);
        $this->assertNotFalse($linkEnd);
        $hasActiveClass = str_contains(substr($html, $linkStart, $linkEnd - $linkStart), 'sidebar-link-active');
        $this->assertSame($active, $hasActiveClass);
    }

    public function test_other_doctor_is_forbidden_from_consultation_page(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->inConsultationStatus, 1);
        $consultation = $this->makeConsultation($visit);

        $this->actingAs($this->otherDoctorUser)
            ->get(route('role.consultations.show', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertForbidden();
    }

    public function test_completed_consultation_page_is_read_only(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->completedVisitStatus, 1);
        $consultation = $this->makeConsultation($visit);

        $consultation->update([
            'chief_complaint' => 'Read-only complaint',
            'assessment' => 'Read-only assessment',
        ]);

        $this->actingAs($this->doctorUser)
            ->get(route('role.consultations.show', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]))
            ->assertOk()
            ->assertDontSeeText('Complete Consultation')
            ->assertSeeText('Read-only complaint')
            ->assertSeeText('Read-only assessment')
            ->assertSeeText('Completed');
    }

    public function test_consultation_index_requires_view_permission(): void
    {
        $role = Role::firstOrCreate([
            'name' => 'Consultation Index No Access',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.consultations.index', [
                'roleSlug' => 'consultation-index-no-access',
                'search' => 'Consultation',
            ]))
            ->assertForbidden();
    }

    public function test_consultation_list_supports_pagination_search_and_doctor_ownership(): void
    {
        for ($index = 1; $index <= 12; $index++) {
            $visit = $this->makeVisit(
                $this->makeAppointment($this->doctor),
                $this->doctor,
                $this->inConsultationStatus,
                $index,
            );
            Consultation::create([
                'consultation_code' => 'CON-LIST-OWN-'.$index,
                'patient_visit_id' => $visit->id,
                'doctor_profile_id' => $this->doctor->id,
                'consulted_at' => '2026-12-14 09:00:00',
                'created_by' => $this->doctorUser->id,
            ]);
        }

        $otherVisit = $this->makeVisit(
            $this->makeAppointment($this->otherDoctor),
            $this->otherDoctor,
            $this->inConsultationStatus,
            20,
        );
        Consultation::create([
            'consultation_code' => 'CON-LIST-OTHER',
            'patient_visit_id' => $otherVisit->id,
            'doctor_profile_id' => $this->otherDoctor->id,
            'consulted_at' => '2026-12-14 09:30:00',
            'created_by' => $this->otherDoctorUser->id,
        ]);

        $this->actingAs($this->doctorUser);
        $ownedPaginator = app(Consultations::class)
            ->allByRole('Consultation View Doctor');

        $this->assertSame(12, $ownedPaginator->total());
        $this->assertSame(10, $ownedPaginator->perPage());
        $this->assertCount(10, $ownedPaginator->items());

        $repository = app(ConsultationInterface::class);
        $codeSearch = $repository->paginatedConsultations(['search' => 'CON-LIST-OWN-1']);
        $this->assertSame(4, $codeSearch->total());

        $patientSearch = $repository->paginatedConsultations(
            ['search' => 'Consultation View Patient'],
            (int) $this->doctor->getKey(),
        );
        $this->assertSame(12, $patientSearch->total());

        $ownedSearch = $repository->paginatedConsultations(
            ['search' => 'CON-LIST-OTHER'],
            (int) $this->doctor->getKey(),
        );
        $this->assertSame(0, $ownedSearch->total());
    }

    public function test_consultation_pagination_returns_correct_second_page_records(): void
    {
        $consultationIds = [];

        for ($index = 1; $index <= 12; $index++) {
            $visit = $this->makeVisit(
                $this->makeAppointment($this->doctor),
                $this->doctor,
                $this->inConsultationStatus,
                $index,
            );

            $consultation = Consultation::create([
                'consultation_code' => 'CON-PAGE-'.$index,
                'patient_visit_id' => $visit->id,
                'doctor_profile_id' => $this->doctor->id,
                'consulted_at' => sprintf('2026-12-%02d 09:00:00', $index),
                'created_by' => $this->doctorUser->id,
            ]);

            $consultationIds[] = $consultation->id;
        }

        $this->actingAs($this->doctorUser);
        request()->merge(['page' => 2, 'search' => '']);

        $paginator = app(Consultations::class)->allByRole('Consultation View Doctor');

        $this->assertSame(12, $paginator->total());
        $this->assertSame(10, $paginator->perPage());
        $this->assertSame(2, $paginator->count());
        $this->assertSame(2, $paginator->currentPage());

        foreach ($paginator->items() as $consultation) {
            $this->assertContains($consultation->id, $consultationIds);
            $this->assertSame($this->doctor->id, (int) $consultation->doctor_profile_id);
        }
    }

    public function test_consultation_search_supports_code_patient_name_code_and_doctor_name(): void
    {
        $ownVisit = $this->makeVisit(
            $this->makeAppointment($this->doctor),
            $this->doctor,
            $this->inConsultationStatus,
            1,
        );

        $consultation = Consultation::create([
            'consultation_code' => 'CON-SEARCH-SPECIAL',
            'patient_visit_id' => $ownVisit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => '2026-12-14 09:00:00',
            'created_by' => $this->doctorUser->id,
        ]);

        $this->patient->update([
            'patient_code' => 'PT-SEARCH-SPECIAL',
            'full_name' => 'Unique Patient Search Name',
        ]);

        $this->doctor->staff->update([
            'full_name' => 'Unique Doctor Search Name',
        ]);

        $repository = app(ConsultationInterface::class);

        $codeSearch = $repository->paginatedConsultations(['search' => 'CON-SEARCH-SPECIAL']);
        $this->assertSame(1, $codeSearch->total());
        $this->assertSame($consultation->id, $codeSearch->items()[0]->id);

        $patientNameSearch = $repository->paginatedConsultations(['search' => 'Unique Patient Search Name']);
        $this->assertSame(1, $patientNameSearch->total());
        $this->assertSame($consultation->id, $patientNameSearch->items()[0]->id);

        $patientCodeSearch = $repository->paginatedConsultations(['search' => 'PT-SEARCH-SPECIAL']);
        $this->assertSame(1, $patientCodeSearch->total());
        $this->assertSame($consultation->id, $patientCodeSearch->items()[0]->id);

        $doctorNameSearch = $repository->paginatedConsultations(['search' => 'Unique Doctor Search Name']);
        $this->assertSame(1, $doctorNameSearch->total());
        $this->assertSame($consultation->id, $doctorNameSearch->items()[0]->id);
    }

    public function test_hospital_admin_can_view_all_consultation_records(): void
    {
        $ownVisit = $this->makeVisit(
            $this->makeAppointment($this->doctor),
            $this->doctor,
            $this->inConsultationStatus,
            1,
        );
        Consultation::create([
            'consultation_code' => 'CON-ADMIN-OWN-DOCTOR',
            'patient_visit_id' => $ownVisit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => '2026-12-14 09:00:00',
            'created_by' => $this->doctorUser->id,
        ]);

        $otherVisit = $this->makeVisit(
            $this->makeAppointment($this->otherDoctor),
            $this->otherDoctor,
            $this->inConsultationStatus,
            2,
        );
        Consultation::create([
            'consultation_code' => 'CON-ADMIN-OTHER-DOCTOR',
            'patient_visit_id' => $otherVisit->id,
            'doctor_profile_id' => $this->otherDoctor->id,
            'consulted_at' => '2026-12-14 09:30:00',
            'created_by' => $this->otherDoctorUser->id,
        ]);

        $hospitalAdminRole = Role::firstOrCreate([
            'name' => 'Hospital Admin',
            'guard_name' => 'web',
        ]);
        $hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'consultations.view',
            'guard_name' => 'web',
        ]));

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $department = $this->doctor->staff->department;
        $activeStatus = MasterDataItem::whereKey($department->status_option_id)->firstOrFail();
        $this->makeDoctor(
            $hospitalAdmin,
            $department,
            $activeStatus,
            'EMP-CONSULT-ADMIN',
            'LIC-CONSULT-ADMIN',
        );

        $this->actingAs($hospitalAdmin);
        request()->merge(['search' => '']);

        $paginator = app(Consultations::class)->allByRole('Hospital Admin');

        $this->assertSame(2, $paginator->total());
        $this->assertEqualsCanonicalizing(
            ['CON-ADMIN-OWN-DOCTOR', 'CON-ADMIN-OTHER-DOCTOR'],
            $paginator->getCollection()->pluck('consultation_code')->all(),
        );
    }

    public function test_doctor_list_is_scoped_to_their_owned_consultations(): void
    {
        $ownVisit = $this->makeVisit(
            $this->makeAppointment($this->doctor),
            $this->doctor,
            $this->inConsultationStatus,
            1,
        );
        Consultation::create([
            'consultation_code' => 'CON-DOCTOR-OWNED',
            'patient_visit_id' => $ownVisit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => '2026-12-14 09:00:00',
            'created_by' => $this->doctorUser->id,
        ]);

        $otherVisit = $this->makeVisit(
            $this->makeAppointment($this->otherDoctor),
            $this->otherDoctor,
            $this->inConsultationStatus,
            2,
        );
        Consultation::create([
            'consultation_code' => 'CON-DOCTOR-NOT-OWNED',
            'patient_visit_id' => $otherVisit->id,
            'doctor_profile_id' => $this->otherDoctor->id,
            'consulted_at' => '2026-12-14 09:30:00',
            'created_by' => $this->otherDoctorUser->id,
        ]);

        $this->actingAs($this->doctorUser);
        request()->merge(['search' => '']);

        $paginator = app(Consultations::class)->allByRole('Consultation View Doctor');

        $this->assertSame(1, $paginator->total());
        $this->assertSame('CON-DOCTOR-OWNED', $paginator->items()[0]->consultation_code);
        $this->assertNotContains('CON-DOCTOR-NOT-OWNED', $paginator->getCollection()->pluck('consultation_code')->all());
    }

    public function test_consultation_index_displays_records_search_and_read_only_details_action(): void
    {
        $visit = $this->makeVisit(
            $this->makeAppointment($this->doctor),
            $this->doctor,
            $this->inConsultationStatus,
            1,
        );

        $consultation = Consultation::create([
            'consultation_code' => 'CON-UI-SPECIAL',
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => '2026-12-14 09:30:00',
            'created_by' => $this->doctorUser->id,
        ]);

        $this->actingAs($this->doctorUser)
            ->get(route('role.consultations.index', [
                'roleSlug' => self::ROLE_SLUG,
                'search' => 'CON-UI-SPECIAL',
            ]))
            ->assertOk()
            ->assertSeeText('Consultation Records')
            ->assertSeeText('Consultation Code')
            ->assertSeeText('Patient Name')
            ->assertSeeText('Doctor Name')
            ->assertSeeText('Consultation Date')
            ->assertSeeText('CON-UI-SPECIAL')
            ->assertSeeText('Consultation View Patient')
            ->assertSeeText('Dec 14, 2026')
            ->assertSee(route('role.consultations.show', [
                'roleSlug' => self::ROLE_SLUG,
                'consultation' => $consultation->id,
            ]), false)
            ->assertDontSeeText('Create Consultation')
            ->assertDontSeeText('Edit Consultation')
            ->assertDontSeeText('Delete Consultation')
            ->assertSee('name="search"', false)
            ->assertSee('Consultation Records', false);
    }

    public function test_hospital_admin_can_read_all_consultation_details_without_workflow_actions(): void
    {
        $appointment = $this->makeAppointment($this->doctor);
        $visit = $this->makeVisit($appointment, $this->doctor, $this->inConsultationStatus, 1);
        $consultation = $this->makeConsultation($visit);

        $consultation->update([
            'chief_complaint' => 'Admin visible complaint',
            'symptoms' => 'Admin visible symptoms',
            'medical_history' => 'Admin visible history',
            'physical_examination' => 'Admin visible examination',
            'temperature' => 37.4,
            'pulse_rate' => 74,
            'respiratory_rate' => 16,
            'systolic_bp' => 118,
            'diastolic_bp' => 76,
            'weight' => 70.25,
            'height' => 172.5,
            'oxygen_saturation' => 98.75,
            'assessment' => 'Admin visible assessment',
            'treatment_plan' => 'Admin visible treatment',
            'doctor_notes' => 'Admin visible notes',
        ]);

        $hospitalAdminRole = Role::firstOrCreate([
            'name' => 'Hospital Admin',
            'guard_name' => 'web',
        ]);

        foreach (['consultations.view', 'consultations.update', 'consultations.create'] as $permissionName) {
            $hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $department = $this->doctor->staff->department;
        $activeStatus = MasterDataItem::whereKey($department->status_option_id)->firstOrFail();
        $this->makeDoctor(
            $hospitalAdmin,
            $department,
            $activeStatus,
            'EMP-CONSULT-DETAIL-ADMIN',
            'LIC-CONSULT-DETAIL-ADMIN',
        );

        $this->actingAs($hospitalAdmin)
            ->get(route('role.consultations.show', [
                'roleSlug' => 'hospital-admin',
                'consultation' => $consultation->id,
            ]))
            ->assertOk()
            ->assertSeeText('Consultation View Patient')
            ->assertSeeText('Dec 14, 2026')
            ->assertSeeText('Admin visible complaint')
            ->assertSeeText('Admin visible symptoms')
            ->assertSeeText('Admin visible history')
            ->assertSeeText('Admin visible examination')
            ->assertSeeText('37.4')
            ->assertSeeText('74')
            ->assertSeeText('16')
            ->assertSeeText('118/76')
            ->assertSeeText('70.25')
            ->assertSeeText('172.50')
            ->assertSeeText('98.75%')
            ->assertSeeText('Admin visible assessment')
            ->assertSeeText('Admin visible treatment')
            ->assertSeeText('Admin visible notes')
            ->assertDontSeeText('Complete Consultation')
            ->assertDontSee('name="chief_complaint"', false)
            ->assertDontSee(route('role.consultations.complete', [
                'roleSlug' => 'hospital-admin',
                'consultation' => $consultation->id,
            ]), false);

        $this->actingAs($hospitalAdmin)
            ->patch(route('role.consultations.complete', [
                'roleSlug' => 'hospital-admin',
                'consultation' => $consultation->id,
            ]), [
                'assessment' => 'Tampered by admin',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('consultations', [
            'id' => $consultation->id,
            'assessment' => 'Admin visible assessment',
        ]);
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
            'appointment_code' => 'APT-VIEW-'.strtoupper(str()->random(8)),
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
            'visit_code' => 'VIS-VIEW-'.strtoupper(str()->random(8)),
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

    private function makeConsultation(PatientVisit $visit): Consultation
    {
        return Consultation::create([
            'consultation_code' => 'CON-VIEW-'.strtoupper(str()->random(8)),
            'patient_visit_id' => $visit->id,
            'doctor_profile_id' => $visit->doctor_profile_id,
            'consulted_at' => '2026-12-14 09:00:00',
            'created_by' => $this->doctorUser->id,
        ]);
    }
}
