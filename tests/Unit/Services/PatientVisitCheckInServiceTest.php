<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use App\Services\PatientVisit\PatientVisitCheckInService;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class PatientVisitCheckInServiceTest extends TestCase
{
    use RefreshDatabase;

    private const VISIT_DATE = '2026-12-14';

    private PatientVisitCheckInService $service;

    private User $receptionist;

    private Patient $patient;

    private DoctorProfile $doctor;

    private DoctorProfile $secondDoctor;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    private MasterDataItem $waitingStatus;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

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

        $this->waitingStatus = MasterDataItem::create([
            'master_data_category_id' => $visitCategory->id,
            'key' => VisitStatusResolver::WAITING_KEY,
            'value' => 'Waiting',
            'label' => 'Waiting',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $department = Department::create([
            'department_code' => 'DEP-CHECKIN',
            'name' => 'Check-in Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctor = $this->makeDoctor($department, $activeStatus, 'EMP-CHECKIN-1', 'LIC-CHECKIN-1');
        $this->secondDoctor = $this->makeDoctor($department, $activeStatus, 'EMP-CHECKIN-2', 'LIC-CHECKIN-2');

        $this->patient = Patient::create([
            'patient_code' => 'PT-CHECKIN',
            'full_name' => 'Check-in Patient',
        ]);

        $this->receptionist = User::factory()->create();

        $this->service = app(PatientVisitCheckInService::class);
    }

    public function test_confirmed_appointment_can_be_checked_in(): void
    {
        $this->actingAs($this->receptionist);

        $appointment = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );

        $result = $this->service->checkIn($appointment->id);

        $this->assertTrue($result->checkedIn);
        $this->assertNotNull($result->visit);

        $visit = $result->visit;

        $this->assertSame($this->patient->id, (int) $visit->patient_id);
        $this->assertSame($appointment->id, (int) $visit->appointment_id);
        $this->assertSame($this->doctor->id, (int) $visit->doctor_profile_id);
        $this->assertSame($this->waitingStatus->id, (int) $visit->status_option_id);
        $this->assertSame($this->receptionist->id, (int) $visit->created_by);
        $this->assertSame(1, $visit->queue_number);
        $this->assertSame(self::VISIT_DATE, $visit->visit_date->toDateString());
        $this->assertNotNull($visit->checked_in_at);
        $this->assertSame('waiting', $visit->statusOption->key);

        $appointment->refresh();

        $this->assertNotNull($appointment->checked_in_at);
        $this->assertSame('confirmed', $appointment->statusOption->key);
        $this->assertDatabaseCount('patient_visits', 1);
    }

    public function test_duplicate_check_in_is_rejected_without_creating_another_visit(): void
    {
        $this->actingAs($this->receptionist);

        $appointment = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );

        $firstResult = $this->service->checkIn($appointment->id);
        $this->assertTrue($firstResult->checkedIn);

        $appointment->refresh();
        $firstCheckedInAt = $appointment->checked_in_at;

        $secondResult = $this->service->checkIn($appointment->id);

        $this->assertFalse($secondResult->checkedIn);
        $this->assertSame('visit_already_exists', $secondResult->reasonCode);
        $this->assertNull($secondResult->visit);
        $this->assertDatabaseCount('patient_visits', 1);

        $appointment->refresh();
        $this->assertTrue($firstCheckedInAt->equalTo($appointment->checked_in_at));
    }

    public function test_only_confirmed_appointments_can_be_checked_in(): void
    {
        $this->actingAs($this->receptionist);

        foreach (['pending', 'cancelled', 'completed', 'no_show'] as $statusKey) {
            $appointment = $this->makeAppointment(
                $this->doctor,
                $this->appointmentStatuses[$statusKey]
            );

            $result = $this->service->checkIn($appointment->id);

            $this->assertFalse($result->checkedIn);
            $this->assertSame('invalid_appointment_status', $result->reasonCode);
            $this->assertNull($result->visit);

            $appointment->refresh();
            $this->assertNull($appointment->checked_in_at);
        }

        $this->assertDatabaseCount('patient_visits', 0);
    }

    public function test_queue_numbers_increment_daily_per_doctor(): void
    {
        $this->actingAs($this->receptionist);

        $first = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );
        $second = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );
        $nextDay = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed'],
            '2026-12-15'
        );

        $this->assertSame(1, $this->service->checkIn($first->id)->visit->queue_number);
        $this->assertSame(2, $this->service->checkIn($second->id)->visit->queue_number);
        $this->assertSame(1, $this->service->checkIn($nextDay->id)->visit->queue_number);
    }

    public function test_each_doctor_has_a_separate_queue_sequence(): void
    {
        $this->actingAs($this->receptionist);

        $doctorOneFirst = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );
        $doctorOneSecond = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );
        $doctorTwoFirst = $this->makeAppointment(
            $this->secondDoctor,
            $this->appointmentStatuses['confirmed']
        );

        $this->assertSame(1, $this->service->checkIn($doctorOneFirst->id)->visit->queue_number);
        $this->assertSame(2, $this->service->checkIn($doctorOneSecond->id)->visit->queue_number);
        $this->assertSame(1, $this->service->checkIn($doctorTwoFirst->id)->visit->queue_number);
    }

    public function test_visit_creation_and_appointment_check_in_are_transactional(): void
    {
        $this->actingAs($this->receptionist);

        $appointment = $this->makeAppointment(
            $this->doctor,
            $this->appointmentStatuses['confirmed']
        );

        Event::listen('eloquent.updating: '.Appointment::class, function (): void {
            throw new RuntimeException('Simulated check-in failure.');
        });

        try {
            $this->service->checkIn($appointment->id);
            $this->fail('Expected the simulated check-in failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated check-in failure.', $exception->getMessage());
        }

        $appointment->refresh();

        $this->assertNull($appointment->checked_in_at);
        $this->assertDatabaseCount('patient_visits', 0);
    }

    private function makeDoctor(
        Department $department,
        MasterDataItem $activeStatus,
        string $employeeCode,
        string $licenseNumber
    ): DoctorProfile {
        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Check-in Doctor '.$employeeCode,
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

    private function makeAppointment(
        DoctorProfile $doctor,
        MasterDataItem $status,
        string $appointmentDate = self::VISIT_DATE
    ): Appointment {
        return Appointment::create([
            'appointment_code' => 'APT-CHECKIN-'.str()->random(10),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $appointmentDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $status->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->receptionist->id,
        ]);
    }
}
