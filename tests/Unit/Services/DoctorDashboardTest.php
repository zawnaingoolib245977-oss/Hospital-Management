<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use App\Services\DoctorDashboard;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DoctorDashboardTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;
    private DoctorProfile $otherDoctor;
    private User $doctorUser;
    private User $otherDoctorUser;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    /** @var array<string, MasterDataItem> */
    private array $visitStatuses = [];

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 12, 10, 0, 0, 'Asia/Yangon'));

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
            $this->appointmentStatuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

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

        $department = Department::create([
            'department_code' => 'DEP-DASH-DOCTOR',
            'name' => 'Doctor Dashboard Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();
        $this->doctor = $this->makeDoctor(
            $this->doctorUser,
            $department,
            $activeStatus,
            'EMP-DASH-OWN',
            'LIC-DASH-OWN'
        );

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctor = $this->makeDoctor(
            $this->otherDoctorUser,
            $department,
            $activeStatus,
            'EMP-DASH-OTHER',
            'LIC-DASH-OTHER'
        );
    }

    public function test_dashboard_data_is_scoped_to_the_authenticated_doctor(): void
    {
        $ownWaiting = $this->makeVisit(
            $this->doctor,
            $this->visitStatuses[VisitStatusResolver::WAITING_KEY],
            '2026-12-12',
            1,
            'confirmed'
        );

        $this->makeVisit(
            $this->otherDoctor,
            $this->visitStatuses[VisitStatusResolver::WAITING_KEY],
            '2026-12-12',
            1,
            'confirmed'
        );

        $ownInConsultation = $this->makeVisit(
            $this->doctor,
            $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY],
            '2026-12-12',
            2,
            'confirmed'
        );

        $this->makeVisit(
            $this->doctor,
            $this->visitStatuses[VisitStatusResolver::COMPLETED_KEY],
            '2026-12-12',
            3,
            'completed'
        );

        $ownUpcoming = $this->makeAppointment(
            $this->doctor,
            '2026-12-13',
            'confirmed'
        );

        $this->makeAppointment(
            $this->otherDoctor,
            '2026-12-13',
            'confirmed'
        );

        Consultation::create([
            'consultation_code' => 'CON-DASH-OWN',
            'patient_visit_id' => $ownInConsultation->id,
            'doctor_profile_id' => $this->doctor->id,
            'consulted_at' => now(),
            'created_by' => $this->doctorUser->id,
        ]);

        $otherVisit = $this->makeVisit(
            $this->otherDoctor,
            $this->visitStatuses[VisitStatusResolver::IN_CONSULTATION_KEY],
            '2026-12-12',
            2,
            'confirmed'
        );

        Consultation::create([
            'consultation_code' => 'CON-DASH-OTHER',
            'patient_visit_id' => $otherVisit->id,
            'doctor_profile_id' => $this->otherDoctor->id,
            'consulted_at' => now()->addMinute(),
            'created_by' => $this->otherDoctorUser->id,
        ]);

        $data = app(DoctorDashboard::class)->getDashboardData($this->doctorUser);

        $this->assertSame($this->doctor->id, $data['doctor']->id);
        $this->assertSame([$ownWaiting->id], $data['todayWaitingQueue']->pluck('id')->all());
        $this->assertSame(1, $data['waitingCount']);
        $this->assertSame(1, $data['inConsultationCount']);
        $this->assertSame(1, $data['completedTodayCount']);
        $this->assertSame(3, $data['todayAppointmentSummary']['total']);
        $this->assertSame([$ownUpcoming->id], $data['upcomingAppointments']->pluck('id')->all());
        $this->assertSame(['CON-DASH-OWN'], $data['recentConsultations']->pluck('consultation_code')->all());
    }

    public function test_user_without_a_doctor_profile_receives_empty_dashboard_data(): void
    {
        $data = app(DoctorDashboard::class)->getDashboardData(User::factory()->create());

        $this->assertNull($data['doctor']);
        $this->assertTrue($data['todayWaitingQueue']->isEmpty());
        $this->assertTrue($data['upcomingAppointments']->isEmpty());
        $this->assertTrue($data['recentConsultations']->isEmpty());
        $this->assertSame(0, $data['waitingCount']);
        $this->assertSame(0, $data['inConsultationCount']);
        $this->assertSame(0, $data['completedTodayCount']);
    }

    private function makeDoctor(
        User $user,
        Department $department,
        MasterDataItem $activeStatus,
        string $employeeCode,
        string $licenseNumber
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

    private function makeVisit(
        DoctorProfile $doctor,
        MasterDataItem $visitStatus,
        string $visitDate,
        int $queueNumber,
        string $appointmentStatusKey
    ): PatientVisit {
        $appointment = $this->makeAppointment($doctor, $visitDate, $appointmentStatusKey);

        return PatientVisit::create([
            'visit_code' => 'VIS-DASH-'.str()->random(10),
            'patient_id' => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => $visitDate,
            'queue_number' => $queueNumber,
            'status_option_id' => $visitStatus->id,
            'checked_in_at' => now(),
            'created_by' => $doctor->staff?->user_id,
        ]);
    }

    private function makeAppointment(
        DoctorProfile $doctor,
        string $appointmentDate,
        string $appointmentStatusKey
    ): Appointment {
        $patient = Patient::create([
            'patient_code' => 'PT-DASH-'.str()->random(8),
            'full_name' => 'Dashboard Patient '.str()->random(5),
        ]);

        return Appointment::create([
            'appointment_code' => 'APT-DASH-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $appointmentDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses[$appointmentStatusKey]->id,
            'booking_channel' => 'receptionist',
            'created_by' => $doctor->staff?->user_id,
        ]);
    }
}
