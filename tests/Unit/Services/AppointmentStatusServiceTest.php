<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Services\Appointment\AppointmentStatusService;
use App\Services\AppointmentStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class AppointmentStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentStatusService $service;
    private DoctorProfile $doctor;
    private Patient $patient;
    private User $actor;
    private array $statuses = [];

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));

        $statusCategory = MasterDataCategory::create([
            'key' => 'status', 'name' => 'Status', 'sort_order' => 1, 'is_active' => true,
        ]);
        $activeStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active', 'value' => 'Active', 'label' => 'Active',
            'sort_order' => 1, 'is_active' => true,
        ]);

        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status', 'sort_order' => 2, 'is_active' => true,
        ]);

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            $this->statuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $department = Department::create([
            'department_code' => 'DEP-STATUS', 'name' => 'Status Department',
            'status_option_id' => $activeStatus->id,
        ]);
        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Status Doctor',
            'employee_code' => 'EMP-STATUS',
            'department_id' => $department->id,
            'employment_status_option_id' => $activeStatus->id,
        ]);
        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-STATUS',
            'consultation_fee' => 100,
        ]);
        $this->patient = Patient::create([
            'patient_code' => 'PT-STATUS',
            'full_name' => 'Status Patient',
        ]);
        $this->actor = User::factory()->create();
        $this->service = app(AppointmentStatusService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pending_to_confirmed_updates_lifecycle_and_history(): void
    {
        $appointment = $this->makeAppointment('pending');
        $result = $this->service->transition($appointment->id, 'confirmed', $this->actor);

        $this->assertTrue($result->transitioned);
        $appointment->refresh();
        $this->assertSame('confirmed', $appointment->statusOption->key);
        $this->assertNotNull($appointment->confirmed_at);
        $this->assertSame($this->actor->id, (int) $appointment->confirmed_by);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'from_status_option_id' => $this->statuses['pending']->id,
            'to_status_option_id' => $this->statuses['confirmed']->id,
            'action' => 'confirmed',
        ]);
        $this->assertDatabaseCount('appointment_status_histories', 1);
    }

    public function test_confirmed_can_complete_or_be_no_show(): void
    {
        foreach (['completed', 'no_show'] as $target) {
            $appointment = $this->makeAppointment('confirmed');
            $result = $this->service->transition($appointment->id, $target, $this->actor);

            $this->assertTrue($result->transitioned);
            $appointment->refresh();
            $this->assertSame($target, $appointment->statusOption->key);

            if ($target === 'completed') {
                $this->assertNotNull($appointment->completed_at);
                $this->assertSame($this->actor->id, (int) $appointment->completed_by);
            } else {
                $this->assertNotNull($appointment->no_show_at);
                $this->assertSame($this->actor->id, (int) $appointment->no_show_by);
            }

            $this->assertSame(1, AppointmentStatusHistory::where('appointment_id', $appointment->id)->count());
        }
    }

    public function test_pending_and_confirmed_can_be_cancelled_with_reason(): void
    {
        foreach (['pending', 'confirmed'] as $fromStatus) {
            $appointment = $this->makeAppointment($fromStatus);

            $missingReason = $this->service->transition($appointment->id, 'cancelled', $this->actor);
            $this->assertFalse($missingReason->transitioned);
            $this->assertSame('cancellation_reason_required', $missingReason->reasonCode);
            $this->assertSame(0, AppointmentStatusHistory::where('appointment_id', $appointment->id)->count());

            $result = $this->service->transition(
                $appointment->id,
                'cancelled',
                $this->actor,
                'Patient requested cancellation'
            );

            $this->assertTrue($result->transitioned);
            $appointment->refresh();
            $this->assertSame('cancelled', $appointment->statusOption->key);
            $this->assertSame('Patient requested cancellation', $appointment->cancellation_reason);
            $this->assertNotNull($appointment->cancelled_at);
            $this->assertSame($this->actor->id, (int) $appointment->cancelled_by);
            $this->assertDatabaseHas('appointment_status_histories', [
                'appointment_id' => $appointment->id,
                'action' => 'cancelled',
                'reason' => 'Patient requested cancellation',
            ]);
            $this->assertSame(1, AppointmentStatusHistory::where('appointment_id', $appointment->id)->count());
        }
    }

    public function test_pending_appointment_can_be_rejected_with_reason_separately_from_cancellation(): void
    {
        $appointment = $this->makeAppointment('pending');

        $missingReason = $this->service->transition($appointment->id, 'rejected', $this->actor);
        $this->assertFalse($missingReason->transitioned);
        $this->assertSame('rejection_reason_required', $missingReason->reasonCode);
        $this->assertSame('pending', $appointment->fresh()->statusOption->key);

        $result = $this->service->transition($appointment->id, 'rejected', $this->actor, 'Doctor unavailable.');

        $this->assertTrue($result->transitioned);
        $appointment->refresh();
        $this->assertSame('rejected', $appointment->statusOption->key);
        $this->assertSame('Doctor unavailable.', $appointment->rejection_reason);
        $this->assertNotNull($appointment->rejected_at);
        $this->assertSame($this->actor->id, (int) $appointment->rejected_by);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'action' => 'rejected',
            'reason' => 'Doctor unavailable.',
        ]);
    }

    public function test_rejected_and_terminal_transitions_do_not_change_status(): void
    {
        foreach ([
            ['pending', 'completed'],
            ['pending', 'no_show'],
            ['confirmed', 'pending'],
            ['cancelled', 'confirmed'],
            ['completed', 'cancelled'],
            ['no_show', 'confirmed'],
        ] as $transition) {
            $appointment = $this->makeAppointment($transition[0]);
            $result = $this->service->transition(
                $appointment->id,
                $transition[1],
                $this->actor,
                $transition[1] === 'cancelled' ? 'Cancel' : null
            );

            $this->assertFalse($result->transitioned);
            $this->assertSame('invalid_transition', $result->reasonCode);
            $appointment->refresh();
            $this->assertSame($transition[0], $appointment->statusOption->key);
            $this->assertSame(0, AppointmentStatusHistory::where('appointment_id', $appointment->id)->count());
        }
    }

    public function test_status_history_failure_rolls_back_status_update(): void
    {
        $appointment = $this->makeAppointment('pending');

        Event::listen('eloquent.creating: '.AppointmentStatusHistory::class, function (): void {
            throw new RuntimeException('Simulated status history failure.');
        });

        try {
            $this->service->transition($appointment->id, 'confirmed', $this->actor);
            $this->fail('Expected status history failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated status history failure.', $exception->getMessage());
        }

        $appointment->refresh();
        $this->assertSame('pending', $appointment->statusOption->key);
        $this->assertNull($appointment->confirmed_at);
        $this->assertDatabaseCount('appointment_status_histories', 0);
    }

    private function makeAppointment(string $statusKey): Appointment
    {
        return Appointment::create([
            'appointment_code' => 'APT-STATUS-'.$statusKey.'-'.str()->random(8),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->statuses[$statusKey]->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->actor->id,
        ]);
    }
}
