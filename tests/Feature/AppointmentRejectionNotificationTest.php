<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentOtp;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\AppointmentConfirmedNotification;
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\InAppAlert;
use App\Services\Appointment\AppointmentConfirmationNotifier;
use App\Services\Appointment\AppointmentRejectionNotifier;
use App\Services\Appointment\AppointmentStatusService;
use App\Services\Appointment\GuestStaffReviewService;
use App\Services\AppointmentStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AppointmentRejectionNotificationTest extends TestCase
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
            'department_code' => 'DEP-REJECTION', 'name' => 'Rejection Tests', 'status_option_id' => $active->id,
        ]);
        $staff = Staff::create([
            'user_id' => null, 'full_name' => 'Dr. Notification', 'employee_code' => 'EMP-NOTIFICATION',
            'department_id' => $department->id, 'employment_status_option_id' => $active->id,
        ]);
        $this->doctor = DoctorProfile::create(['staff_id' => $staff->id, 'license_number' => 'LIC-NOTIFICATION']);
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

    public function test_patient_booking_rejection_persists_notification_emails_content_and_is_idempotent(): void
    {
        $patientUser = User::factory()->create(['email' => 'patient@example.test']);
        $patient = $this->makePatient('Patient Login', 'patient@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');

        $this->assertNotificationSentAfterCommit($appointment, 'Patient Login');
        $this->assertSame(1, $patientUser->notifications()->count());

        $notification = $patientUser->notifications()->firstOrFail();
        $this->assertSame('Appointment Rejected', $notification->data['title']);
        $this->assertSame('Your appointment was not approved.', $notification->data['message']);
        $this->assertSame('Dr. Notification', $notification->data['doctor_name']);
        $this->assertSame('Dec 14, 2026 9:00 AM - 9:30 AM', $notification->data['appointment_at']);
        $this->assertSame('The doctor is unavailable.', $notification->data['rejection_reason']);

        $again = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'rejected',
            $this->reviewer,
            'The doctor is unavailable.',
        );
        $this->assertFalse($again->transitioned);
        $this->assertSame(1, $patientUser->notifications()->count());
        $this->assertCount(1, array_filter($this->sentNotifications, fn (NotificationSent $event) => $event->channel === 'mail'));
    }

    public function test_appointment_confirmation_emails_and_persists_profile_notification(): void
    {
        $patientUser = User::factory()->create(['email' => 'confirmed.patient@example.test']);
        $patient = $this->makePatient('Confirmed Patient', 'confirmed.patient@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');

        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'confirmed',
            $this->reviewer,
        );

        $this->assertTrue($result->transitioned);
        $this->assertSame('confirmed', $appointment->fresh()->statusOption->key);
        $this->assertSame(1, $patientUser->notifications()->where('type', AppointmentConfirmedNotification::class)->count());

        $mailEvents = array_values(array_filter(
            $this->sentNotifications,
            fn (NotificationSent $event) => $event->notification instanceof AppointmentConfirmedNotification
                && $event->channel === 'mail',
        ));
        $this->assertCount(1, $mailEvents);
        $this->assertSame('confirmed.patient@example.test', $mailEvents[0]->notifiable->routeNotificationFor('mail'));
        $mail = $mailEvents[0]->notification->toMail($mailEvents[0]->notifiable);
        $this->assertSame('Appointment Confirmed', $mail->subject);
        $this->assertContains('Your appointment has been confirmed.', $mail->introLines);

        $notification = $patientUser->notifications()
            ->where('type', AppointmentConfirmedNotification::class)
            ->firstOrFail();
        $this->assertSame('Appointment Confirmed', $notification->data['title']);
        $this->assertSame('Your appointment has been confirmed.', $notification->data['message']);

        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $patientUser->assignRole($role);
        $this->actingAs($patientUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Appointment Confirmed')
            ->assertSee($appointment->appointment_code);

        $this->actingAs($patientUser)
            ->patch(route('profile.notifications.read', ['notification' => $notification->id]))
            ->assertRedirect(route('profile.edit', ['tab' => 'overview']));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_guest_confirmation_emails_verified_guest_and_linked_account(): void
    {
        $patientUser = User::factory()->create(['email' => 'registered.patient@example.test']);
        $patient = $this->makePatient('Guest Linked Patient', 'guest@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'receptionist');
        $appointment->forceFill([
            'status_option_id' => $this->statuses['confirmed']->id,
            'confirmed_at' => now(),
        ])->save();
        $pending = $this->makeGuestRequest('guest@example.test', true);

        app(AppointmentConfirmationNotifier::class)->guestRequestConfirmed($appointment, $pending);

        $mailEvents = array_values(array_filter(
            $this->sentNotifications,
            fn (NotificationSent $event) => $event->notification instanceof AppointmentConfirmedNotification
                && $event->channel === 'mail',
        ));
        $this->assertCount(2, $mailEvents);
        $recipients = array_map(
            fn (NotificationSent $event) => $event->notifiable->routeNotificationFor('mail'),
            $mailEvents,
        );
        $this->assertEqualsCanonicalizing(
            ['guest@example.test', 'registered.patient@example.test'],
            $recipients,
        );
        $this->assertSame(1, $patientUser->notifications()->where('type', AppointmentConfirmedNotification::class)->count());
    }

    public function test_receptionist_booking_notifies_linked_patient_account_and_sends_valid_email(): void
    {
        $patientUser = User::factory()->create(['email' => 'frontdesk.patient@example.test']);
        $patient = $this->makePatient('Reception Patient', 'not-an-email', $patientUser);
        $appointment = $this->makeAppointment($patient, 'receptionist');

        $this->assertNotificationSentAfterCommit($appointment, 'Reception Patient');
        $this->assertSame(1, $patientUser->notifications()->count());
        $mailEvent = collect($this->sentNotifications)->first(fn (NotificationSent $event) => $event->channel === 'mail');
        $this->assertNotNull($mailEvent);
        $this->assertSame('frontdesk.patient@example.test', $mailEvent->notifiable->routeNotificationFor('mail'));
    }

    public function test_guest_rejection_emails_only_the_verified_booking_email(): void
    {
        $pending = $this->makeGuestRequest('guest@example.test', true);
        $result = app(GuestStaffReviewService::class)->reject($pending->id, 'The doctor is unavailable.', $this->reviewer);

        $this->assertTrue($result->success);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED, $pending->fresh()->review_status);
        $mailEvents = array_values(array_filter($this->sentNotifications, fn (NotificationSent $event) => $event->channel === 'mail'));
        $this->assertCount(1, $mailEvents);
        $this->assertSame('guest@example.test', $mailEvents[0]->notifiable->routeNotificationFor('mail'));
        $guestMail = $mailEvents[0]->notification->toMail($mailEvents[0]->notifiable);
        $this->assertSame('Appointment Rejected', $guestMail->subject);
        $this->assertContains('Your appointment was not approved.', $guestMail->introLines);
        $this->assertContains('Rejection reason: The doctor is unavailable.', $guestMail->introLines);
        $this->assertSame(0, User::query()->withCount('notifications')->get()->sum('notifications_count'));

        $again = app(GuestStaffReviewService::class)->reject($pending->id, 'The doctor is unavailable.', $this->reviewer);
        $this->assertFalse($again->success);
        $this->assertCount(1, array_filter($this->sentNotifications, fn (NotificationSent $event) => $event->channel === 'mail'));
    }

    public function test_guest_rejection_never_emails_an_unverified_email(): void
    {
        $pending = $this->makeGuestRequest('unverified@example.test', false);

        app(GuestStaffReviewService::class)->reject($pending->id, 'The slot is no longer available.', $this->reviewer);

        $this->assertCount(0, array_filter($this->sentNotifications, fn (NotificationSent $event) => $event->channel === 'mail'));
    }

    public function test_notification_failure_does_not_undo_rejection(): void
    {
        $patient = $this->makePatient('Failure Patient', 'failure@example.test');
        $appointment = $this->makeAppointment($patient, 'receptionist');
        $notifier = \Mockery::mock(AppointmentRejectionNotifier::class)->makePartial();
        $notifier->shouldReceive('appointmentRejected')->once()->andThrow(new \RuntimeException('mail/database unavailable'));
        $this->app->instance(AppointmentRejectionNotifier::class, $notifier);

        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'rejected',
            $this->reviewer,
            'Rejection reason.',
        );

        $this->assertTrue($result->transitioned);
        $this->assertSame('rejected', $appointment->fresh()->statusOption->key);
        $this->assertDatabaseHas('appointment_status_histories', [
            'appointment_id' => $appointment->id,
            'action' => 'rejected',
            'reason' => 'Rejection reason.',
        ]);
    }

    public function test_actual_cancellation_does_not_send_rejection_notifications(): void
    {
        $patient = $this->makePatient('Cancellation Patient', 'cancelled@example.test');
        $appointment = $this->makeAppointment($patient, 'receptionist');

        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'cancelled',
            $this->reviewer,
            'Patient requested cancellation.',
        );

        $this->assertTrue($result->transitioned);
        $this->assertSame('cancelled', $appointment->fresh()->statusOption->key);
        $this->assertCount(0, $this->sentNotifications);
        $this->assertSame(0, $patient->user?->notifications()->count() ?? 0);
    }

    public function test_status_alerts_target_assigned_doctor_and_staff_and_include_reasons(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']));
        $receptionist = User::factory()->create();
        $receptionist->assignRole(Role::firstOrCreate(['name' => 'Receptionist', 'guard_name' => 'web']));
        $doctorUser = User::factory()->create();
        $this->doctor->staff()->update(['user_id' => $doctorUser->id]);

        $confirmedPatientUser = User::factory()->create();
        $confirmedPatient = $this->makePatient('Targeted Confirm Patient', 'targeted-confirm@example.test', $confirmedPatientUser);
        $confirmedAppointment = $this->makeAppointment($confirmedPatient, 'patient');
        $confirmed = app(AppointmentStatusService::class)->transition((int) $confirmedAppointment->id, 'confirmed', $this->reviewer);
        $this->assertTrue($confirmed->transitioned);
        foreach ([$admin, $receptionist] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$confirmedAppointment->id.':staff-confirmed')->count());
        }
        $this->assertSame(1, $doctorUser->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$confirmedAppointment->id.':doctor-confirmed')->count());
        $this->assertSame(1, $confirmedPatientUser->notifications()->where('type', AppointmentConfirmedNotification::class)->count());

        $patientUser = User::factory()->create();
        $patient = $this->makePatient('Targeted Reject Patient', 'targeted@example.test', $patientUser);
        $appointment = $this->makeAppointment($patient, 'patient');
        $result = app(AppointmentStatusService::class)->transition((int) $appointment->id, 'rejected', $this->reviewer, 'Doctor unavailable.');
        $this->assertTrue($result->transitioned);

        foreach ([$admin, $receptionist] as $recipient) {
            $alert = $recipient->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$appointment->id.':staff-rejected')->firstOrFail();
            $this->assertSame('appointment:'.$appointment->id.':staff-rejected', $alert->data['event_key']);
            $this->assertStringContainsString('Doctor unavailable.', $alert->data['message']);
        }
        $doctorRejectAlert = $doctorUser->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$appointment->id.':doctor-rejected')->firstOrFail();
        $this->assertSame('appointment:'.$appointment->id.':doctor-rejected', $doctorRejectAlert->data['event_key']);
        $this->assertStringContainsString('Doctor unavailable.', $doctorRejectAlert->data['message']);
        $this->assertSame(1, $patientUser->notifications()->where('type', AppointmentRejectedNotification::class)->count());
        $this->assertSame(0, $patientUser->notifications()->where('type', InAppAlert::class)->count());

        $cancelPatientUser = User::factory()->create();
        $cancelPatient = $this->makePatient('Targeted Cancel Patient', 'cancel-target@example.test', $cancelPatientUser);
        $cancelAppointment = $this->makeAppointment($cancelPatient, 'patient');
        $cancelled = app(AppointmentStatusService::class)->transition((int) $cancelAppointment->id, 'cancelled', $this->reviewer, 'Patient requested it.');
        $this->assertTrue($cancelled->transitioned);
        $cancelAlert = $cancelPatientUser->notifications()->where('type', InAppAlert::class)->firstOrFail();
        $this->assertSame('appointment:'.$cancelAppointment->id.':patient-cancelled', $cancelAlert->data['event_key']);
        $this->assertStringContainsString('Patient requested it.', $cancelAlert->data['message']);
        foreach ([$admin, $receptionist] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$cancelAppointment->id.':staff-cancelled')->count());
        }
        $this->assertSame(1, $doctorUser->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$cancelAppointment->id.':doctor-cancelled')->count());
        $again = app(AppointmentStatusService::class)->transition((int) $cancelAppointment->id, 'cancelled', $this->reviewer, 'Patient requested it.');
        $this->assertFalse($again->transitioned);
        $this->assertSame(1, $cancelPatientUser->notifications()->where('type', InAppAlert::class)->count());
    }

    public function test_status_alerts_are_not_saved_when_the_outer_transaction_rolls_back(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']));
        $doctorUser = User::factory()->create();
        $this->doctor->staff()->update(['user_id' => $doctorUser->id]);
        $patient = $this->makePatient('Rollback Alert Patient', 'rollback-alert@example.test');
        $appointment = $this->makeAppointment($patient, 'patient');

        DB::beginTransaction();
        try {
            $result = app(AppointmentStatusService::class)->transition((int) $appointment->id, 'cancelled', $this->reviewer, 'Rollback this cancellation.');
            $this->assertTrue($result->transitioned);
            $this->assertSame(0, $admin->notifications()->where('type', InAppAlert::class)->count());
            $this->assertSame(0, $doctorUser->notifications()->where('type', InAppAlert::class)->count());
        } finally {
            DB::rollBack();
        }

        $this->assertSame('pending', $appointment->fresh()->statusOption->key);
        $this->assertSame(0, $admin->notifications()->where('type', InAppAlert::class)->count());
        $this->assertSame(0, $doctorUser->notifications()->where('type', InAppAlert::class)->count());
    }

    public function test_patient_can_mark_persistent_appointment_notification_as_read(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);
        $this->makePatient('Read Patient', 'read@example.test', $user);
        $user->notify(new AppointmentRejectedNotification([
            'appointment_id' => 55,
            'guest_request_id' => null,
            'dedupe_key' => 'appointment:55:rejected',
            'patient_name' => 'Read Patient',
            'doctor_name' => 'Dr. Notification',
            'appointment_at' => 'Dec 14, 2026 9:00 AM - 9:30 AM',
            'rejection_reason' => 'Reason.',
            'title' => 'Appointment Rejected',
            'message' => 'Your appointment was not approved.',
        ]));
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertViewHas('appointmentNotifications', fn ($notifications) => $notifications->contains('id', $notification->id))
            ->assertSee('Appointment Rejected')
            ->assertSee('Reason.');

        $this->actingAs($user)
            ->patch(route('profile.notifications.read', ['notification' => $notification->id]))
            ->assertRedirect(route('profile.edit', ['tab' => 'overview']));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    private function assertNotificationSentAfterCommit(Appointment $appointment, string $patientName): void
    {
        $transactionLevelBeforeRejection = DB::transactionLevel();
        $result = app(AppointmentStatusService::class)->transition(
            (int) $appointment->id,
            'rejected',
            $this->reviewer,
            'The doctor is unavailable.',
        );

        $this->assertTrue($result->transitioned);
        $events = array_values(array_filter($this->sentNotifications, fn (NotificationSent $event) => $event->channel === 'mail'));
        $this->assertCount(1, $events);
        $mailIndex = array_search($events[0], $this->sentNotifications, true);
        $this->assertSame($transactionLevelBeforeRejection, $this->sentTransactionLevels[$mailIndex]);
        $this->assertInstanceOf(AppointmentRejectedNotification::class, $events[0]->notification);
        $mail = $events[0]->notification->toMail($events[0]->notifiable);
        $this->assertSame('Appointment Rejected', $mail->subject);
        $this->assertContains('Your appointment was not approved.', $mail->introLines);
        $this->assertContains('Rejection reason: The doctor is unavailable.', $mail->introLines);
        $this->assertSame($patientName, $events[0]->notification->toDatabase($events[0]->notifiable)['patient_name']);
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

    private function makeGuestRequest(string $email, bool $verified): GuestAppointmentPendingBooking
    {
        $pending = GuestAppointmentPendingBooking::create([
            'idempotency_key' => hash('sha256', 'idem-'.$email),
            'public_token_hash' => hash('sha256', 'token-'.$email),
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'submitted_full_name' => 'Guest Patient',
            'submitted_email_encrypted' => Crypt::encryptString($email),
            'normalized_email_hmac' => hash_hmac('sha256', $email, (string) config('app.key')),
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'otp_verified_at' => $verified ? now() : null,
            'expires_at' => now()->addDay(),
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'review_expires_at' => now()->addDays(30),
        ]);
        GuestAppointmentOtp::create([
            'pending_booking_id' => $pending->id,
            'delivery_channel' => GuestAppointmentOtp::DELIVERY_CHANNEL_EMAIL,
            'delivery_target_encrypted' => Crypt::encryptString($email),
            'delivery_target_hmac' => hash_hmac('sha256', $email, (string) config('app.key')),
            'otp_hash' => bcrypt('123456'),
            'expires_at' => now()->addMinutes(10),
            'resend_available_at' => now(),
            'sent_at' => now(),
            'verified_at' => $verified ? now() : null,
        ]);

        return $pending;
    }
}
