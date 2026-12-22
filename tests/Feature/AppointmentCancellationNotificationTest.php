<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\AppointmentCancelledNotification;
use App\Notifications\InAppAlert;
use App\Services\Appointment\AppointmentCancellationNotifier;
use App\Services\Appointment\AppointmentStatusService;
use App\Services\AppointmentStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AppointmentCancellationNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $reviewer;
    private DoctorProfile $doctor;
    private array $statuses = [];
    private array $sentNotifications = [];
    private array $sentTransactionLevels = [];

    protected function setUp(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::setUp();
        Mail::fake();
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            $this->sentNotifications[] = $event;
            $this->sentTransactionLevels[] = DB::transactionLevel();
        });

        $category = MasterDataCategory::create([
            'key' => 'status', 'name' => 'Status', 'sort_order' => 1, 'is_active' => true,
        ]);
        $active = MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => 'active', 'value' => 'Active', 'label' => 'Active', 'sort_order' => 1, 'is_active' => true,
        ]);
        $appointmentCategory = MasterDataCategory::create([
            'key' => AppointmentStatusResolver::CATEGORY_KEY,
            'name' => 'Appointment Status', 'sort_order' => 2, 'is_active' => true,
        ]);
        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            $this->statuses[$key] = MasterDataItem::create([
                'master_data_category_id' => $appointmentCategory->id,
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $department = Department::create([
            'department_code' => 'DEP-CANCEL', 'name' => 'Cancellation Tests', 'status_option_id' => $active->id,
        ]);
        $staff = Staff::create([
            'user_id' => null, 'full_name' => 'Dr. Cancel', 'employee_code' => 'EMP-CANCEL',
            'department_id' => $department->id, 'employment_status_option_id' => $active->id,
        ]);
        $this->doctor = DoctorProfile::create(['staff_id' => $staff->id, 'license_number' => 'LIC-CANCEL']);
        $this->reviewer = User::factory()->create();
    }

    public function beginDatabaseTransaction(): void
    {
        // Exercise the post-commit delivery path without an outer test transaction.
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        RefreshDatabaseState::$migrated = false;
        RefreshDatabaseState::$inMemoryConnections = [];
    }

    public function test_logged_in_patient_cancellation_sends_email_and_in_app_notification_after_commit(): void
    {
        $patientUser = User::factory()->create(['email' => 'cancel.patient@example.test']);
        $patient = $this->makePatient('Cancel Patient', 'cancel.patient@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');

        $transactionLevelBefore = DB::transactionLevel();
        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'cancelled',
            $patientUser,
            'I can no longer attend.',
        );

        $this->assertTrue($result->transitioned);
        $this->assertSame('cancelled', $appointment->fresh()->statusOption->key);

        $mailEvents = array_values(array_filter(
            $this->sentNotifications,
            fn (NotificationSent $event) => $event->notification instanceof AppointmentCancelledNotification
                && $event->channel === 'mail',
        ));
        $this->assertCount(1, $mailEvents);
        $mailIndex = array_search($mailEvents[0], $this->sentNotifications, true);
        $this->assertSame($transactionLevelBefore, $this->sentTransactionLevels[$mailIndex]);
        $this->assertSame('cancel.patient@example.test', $mailEvents[0]->notifiable->routeNotificationFor('mail'));

        $mail = $mailEvents[0]->notification->toMail($mailEvents[0]->notifiable);
        $this->assertSame('Appointment Cancelled', $mail->subject);
        $this->assertContains('Your appointment has been cancelled.', $mail->introLines);
        $this->assertContains('Appointment reference: '.$appointment->appointment_code, $mail->introLines);
        $this->assertContains('Doctor: Dr. Cancel', $mail->introLines);
        $this->assertContains('Date and time: Dec 14, 2026 09:00 - 09:30', $mail->introLines);
        $this->assertContains('Cancellation reason: I can no longer attend.', $mail->introLines);

        $this->assertSame(1, $patientUser->notifications()
            ->where('type', InAppAlert::class)
            ->where('data->event_key', 'appointment:'.$appointment->id.':patient-cancelled')
            ->count());
        $inApp = $patientUser->notifications()
            ->where('type', InAppAlert::class)
            ->where('data->event_key', 'appointment:'.$appointment->id.':patient-cancelled')
            ->firstOrFail();
        $this->assertSame('Appointment cancelled', $inApp->data['title']);
        $this->assertStringContainsString('I can no longer attend.', $inApp->data['message']);
    }

    public function test_patient_cancellation_email_is_not_duplicated(): void
    {
        $patientUser = User::factory()->create(['email' => 'dupe.cancel@example.test']);
        $patient = $this->makePatient('Dupe Cancel Patient', 'dupe.cancel@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');

        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'cancelled',
            $patientUser,
            'Duplicate check.',
        );
        $this->assertTrue($result->transitioned);

        // Simulate a duplicate notifier invocation (e.g. retry); dedupe key should prevent a second email.
        app(AppointmentCancellationNotifier::class)->appointmentCancelledByPatient(
            $appointment->fresh(['statusOption', 'patient.user', 'doctorProfile.staff.user']),
            $patientUser,
            'Duplicate check.',
        );

        $mailEvents = array_values(array_filter(
            $this->sentNotifications,
            fn (NotificationSent $event) => $event->notification instanceof AppointmentCancelledNotification
                && $event->channel === 'mail',
        ));
        $this->assertCount(1, $mailEvents);
        $this->assertSame(1, $patientUser->notifications()
            ->where('type', InAppAlert::class)
            ->where('data->event_key', 'appointment:'.$appointment->id.':patient-cancelled')
            ->count());
    }

    public function test_cancellation_notification_failure_does_not_undo_cancellation(): void
    {
        $patientUser = User::factory()->create(['email' => 'fail.cancel@example.test']);
        $patient = $this->makePatient('Fail Cancel Patient', 'fail.cancel@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');

        $notifier = \Mockery::mock(AppointmentCancellationNotifier::class)->makePartial();
        $notifier->shouldReceive('appointmentCancelledByPatient')->once()->andThrow(new \RuntimeException('mail unavailable'));
        $this->app->instance(AppointmentCancellationNotifier::class, $notifier);

        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'cancelled',
            $patientUser,
            'Reason still saved.',
        );

        $this->assertTrue($result->transitioned);
        $this->assertSame('cancelled', $appointment->fresh()->statusOption->key);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'action' => 'cancelled',
            'reason' => 'Reason still saved.',
        ]);
    }

    public function test_staff_cancellation_does_not_send_patient_cancellation_email_but_keeps_in_app_alerts(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']));
        $patientUser = User::factory()->create(['email' => 'staff.cancel@example.test']);
        $patient = $this->makePatient('Staff Cancel Patient', 'staff.cancel@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');

        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'cancelled',
            $this->reviewer,
            'Cancelled by staff.',
        );

        $this->assertTrue($result->transitioned);
        $mailEvents = array_values(array_filter(
            $this->sentNotifications,
            fn (NotificationSent $event) => $event->notification instanceof AppointmentCancelledNotification,
        ));
        $this->assertCount(0, $mailEvents);
        // Existing in-app behaviour preserved (patient gets in-app cancelled alert).
        $this->assertSame(1, $patientUser->notifications()
            ->where('type', InAppAlert::class)
            ->where('data->event_key', 'appointment:'.$appointment->id.':patient-cancelled')
            ->count());
    }

    private function makePatient(string $name, ?string $email, ?User $user = null): Patient
    {
        return Patient::create([
            'patient_code' => 'PT-'.str_replace(' ', '-', strtoupper($name)).'-'.random_int(1, 99999),
            'full_name' => $name,
            'email' => $email,
            'user_id' => $user?->id,
        ]);
    }

    private function makeAppointment(Patient $patient, string $channel): Appointment
    {
        return Appointment::create([
            'appointment_code' => 'APT-'.strtoupper($channel).'-'.random_int(1, 99999),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->statuses['pending']->id,
            'booking_channel' => $channel,
        ]);
    }
}
