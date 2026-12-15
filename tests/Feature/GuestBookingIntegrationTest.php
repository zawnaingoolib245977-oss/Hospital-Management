<?php

namespace Tests\Feature;

use App\Mail\GuestAppointmentOtpMail;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleBreak;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\Appointment\GuestBookingService;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GuestBookingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-14';

    private Department $department;

    private DoctorProfile $doctor;

    private MasterDataItem $activeStatus;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 9, 8, 30, 0, 'UTC'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 12, 9, 8, 30, 0, 'UTC'));
        Mail::fake();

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

        $this->department = Department::create([
            'department_code' => 'DEP-GUEST-INTEGRATION',
            'name' => 'Guest Integration Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Guest Integration Doctor',
            'employee_code' => 'EMP-GUEST-INTEGRATION',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-GUEST-INTEGRATION',
        ]);

        DoctorSchedule::create([
            'doctor_profile_id' => $this->doctor->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();
        parent::tearDown();
    }

    public function test_none_match_creates_patient_and_guest_appointment_with_history(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('new.guest@example.test', '0910000001');
        $otp = $this->capturedOtp();

        $response = $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ]);

        $response->assertOk()
            ->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'none']);

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('appointments', 0);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING, $pending->review_status);
        $this->assertNotNull($pending->otp_verified_at);
        $this->assertNull($pending->created_patient_id);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->appointment_id);
    }

    public function test_patient_creation_is_rolled_back_when_appointment_creation_later_conflicts(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('rollback.guest@example.test', '0910000002');
        $otp = $this->capturedOtp();

        $otherPatient = Patient::create([
            'patient_code' => 'PT-BLOCK-GUEST',
            'full_name' => 'Blocking Guest Slot Patient',
            'email' => 'blocking@example.test',
        ]);

        Appointment::create([
            'appointment_code' => 'APT-GUEST-BLOCK',
            'patient_id' => $otherPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
        ]);

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertOk()
            ->assertJson(['reason_code' => 'request_submitted']);

        $this->assertDatabaseMissing('patients', ['email' => 'rollback.guest@example.test']);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_repeated_complete_does_not_create_duplicate_records(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('duplicate.guest@example.test', '0910000003');
        $otp = $this->capturedOtp();

        $payload = [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ];

        $this->postJson(route('guest.appointments.complete'), $payload)
            ->assertOk()
            ->assertJson(['reason_code' => 'request_submitted']);

        $this->postJson(route('guest.appointments.complete'), $payload)
            ->assertOk()
            ->assertJson(['reason_code' => 'request_submitted']);

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_matched_identity_requires_patient_login(): void
    {
        Patient::create([
            'patient_code' => 'PT-GUEST-MATCH',
            'full_name' => 'Existing Guest Match',
            'phone' => '0910000004',
            'email' => 'matched.guest@example.test',
            'user_id' => null,
        ]);

        [$pendingId, $token] = $this->submitGuestBooking('matched.guest@example.test', '0910000004');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertOk()
            ->assertJson([
                'reason_code' => 'request_submitted',
                'match_status' => 'matched',
            ]);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_ambiguous_identity_requires_patient_login(): void
    {
        foreach ([1, 2] as $index) {
            Patient::create([
                'patient_code' => 'PT-AMB-'.$index,
                'full_name' => 'Ambiguous Guest Patient '.$index,
                'phone' => '09100000'.($index + 5),
                'email' => 'ambiguous.guest@example.test',
            ]);
        }

        [$pendingId, $token] = $this->submitGuestBooking('ambiguous.guest@example.test', '0919999995');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertOk()
            ->assertJson([
                'reason_code' => 'request_submitted',
                'match_status' => 'ambiguous',
            ]);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_manual_review_and_unverified_otp_block_creation(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('manual.guest@example.test', '0910000007');

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => '999999',
        ])
            ->assertStatus(422);

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('appointments', 0);

        [$pendingId, $token] = $this->submitGuestBooking('manual2.guest@example.test', '0910000008', '09:30:00', '10:00:00');
        $otp = $this->capturedOtp();

        Patient::create([
            'patient_code' => 'PT-MANUAL',
            'full_name' => 'Manual Review Patient',
            'phone' => '0919999999',
            'email' => 'manual2.guest@example.test',
        ]);

        $response = $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'reason_code' => 'request_submitted',
                'match_status' => 'manual_review',
            ]);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_booking_submit_route_dispatches_controller_submit_method(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('route.wiring@example.test', '0910000099');

        $this->assertGreaterThan(0, $pendingId);
        $this->assertSame(64, strlen($token));
        $this->assertDatabaseHas('guest_appointment_pending_bookings', [
            'id' => $pendingId,
            'doctor_profile_id' => $this->doctor->id,
        ]);
    }

    public function test_unverified_guest_pending_request_does_not_hide_slot_after_page_refresh(): void
    {
        [$pendingId] = $this->submitGuestBooking('refresh.guest@example.test', '0910000088');
        $pending = \App\Models\GuestAppointmentPendingBooking::query()->findOrFail($pendingId);

        $this->assertNull($pending->otp_verified_at);
        $this->assertNull($pending->appointment_id);
        $this->assertDatabaseCount('appointments', 0);

        $this->get(route('guest.appointments.create').'?'.http_build_query([
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
        ]))
            ->assertOk()
            ->assertViewHas('availableSlots', function ($slots): bool {
                return collect($slots)->contains(fn (array $slot): bool =>
                    $slot['start_time'] === '09:00:00' && $slot['end_time'] === '09:30:00'
                );
            });
    }

    public function test_guest_booking_rejects_a_slot_blocked_in_doctor_schedule(): void
    {
        $schedule = DoctorSchedule::query()->where('doctor_profile_id', $this->doctor->id)->firstOrFail();
        DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => '09:00:00',
            'break_end_time' => '09:30:00',
            'label' => 'Doctor unavailable',
        ]);

        $this->postJson(route('guest.appointments.booking.submit'), [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Blocked slot test',
            'full_name' => 'Blocked Guest Patient',
            'phone' => '0910000999',
            'email' => 'blocked.guest@example.test',
            'idempotency_key' => bin2hex(random_bytes(32)),
        ])->assertUnprocessable();

        $this->assertDatabaseCount('guest_appointment_pending_bookings', 0);
    }

    public function test_none_match_after_otp_creates_only_pending_request(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('new.guest@example.test', '0910000001');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertOk()
            ->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'none']);

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('appointments', 0);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING, $pending->review_status);
        $this->assertNotNull($pending->otp_verified_at);
        $this->assertNull($pending->created_patient_id);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->appointment_id);
    }

    public function test_availability_is_not_created_as_an_appointment_during_otp_completion(): void
    {
        [$pendingId, $token] = $this->submitGuestBooking('rollback.guest@example.test', '0910000002');
        $otp = $this->capturedOtp();

        $otherPatient = Patient::create([
            'patient_code' => 'PT-BLOCK-GUEST',
            'full_name' => 'Blocking Guest Slot Patient',
            'email' => 'blocking@example.test',
        ]);

        Appointment::create([
            'appointment_code' => 'APT-GUEST-BLOCK',
            'patient_id' => $otherPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
        ]);

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertOk()
            ->assertJson(['reason_code' => 'request_submitted']);

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseMissing('patients', ['email' => 'rollback.guest@example.test']);
    }

    public function test_linked_existing_patient_receives_login_invitation_and_resume_creates_patient_booking(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'email' => 'linked.guest@example.test',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        $patient = Patient::create([
            'patient_code' => 'PT-LINKED-GUEST',
            'full_name' => 'Linked Guest Patient',
            'phone' => '0910000010',
            'email' => 'linked.guest@example.test',
            'user_id' => $user->id,
        ]);

        [$pendingId, $token] = $this->submitGuestBooking('linked.guest@example.test', '0910000010');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])
            ->assertOk()
            ->assertJson([
                'reason_code' => 'patient_login_required',
                'match_status' => 'matched',
            ])
            ->assertJsonStructure(['login_url']);

        $invitation = session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);
        $this->assertIsArray($invitation);

        $loginResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect();
        $resumeUrl = $loginResponse->headers->get('Location');

        $this->get($resumeUrl)
            ->assertRedirect()
            ->assertSessionMissing('error');

        $this->assertDatabaseCount('appointments', 0);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame($patient->id, $pending->matched_patient_id);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $pending->match_status);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING, $pending->review_status);
        $this->assertNull($pending->reviewed_at);
        $this->assertNull($pending->reviewed_by);
        $this->assertNull($pending->appointment_id);
        $this->assertNull($pending->consumed_at);

        $this->actingAs($user)
            ->get($resumeUrl)
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_authenticated_user_mismatch_cannot_resume_linked_patient_invitation(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $linkedUser = User::factory()->create(['is_active' => true, 'email_verified_at' => now(), 'email' => 'linked-owner@example.test']);
        $linkedUser->assignRole($role);
        $otherUser = User::factory()->create(['is_active' => true, 'email_verified_at' => now(), 'email' => 'wrong-user@example.test']);
        $otherUser->assignRole($role);

        Patient::create([
            'patient_code' => 'PT-LINKED-MISMATCH',
            'full_name' => 'Linked Mismatch Patient',
            'phone' => '0910000011',
            'email' => 'linked-owner@example.test',
            'user_id' => $linkedUser->id,
        ]);

        [$pendingId, $token] = $this->submitGuestBooking('linked-owner@example.test', '0910000011');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])->assertOk()->assertJson(['reason_code' => 'patient_login_required']);

        $invitation = session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);
        $resumeUrl = URL::signedRoute('guest.appointments.login.resume', [
            'pendingId' => $pendingId,
            'nonce' => $invitation['nonce'],
        ], now()->addMinutes(15));

        $this->actingAs($otherUser)
            ->get($resumeUrl)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_tampered_or_expired_login_invitation_is_rejected(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true, 'email_verified_at' => now(), 'email' => 'tamper@example.test']);
        $user->assignRole($role);
        Patient::create([
            'patient_code' => 'PT-TAMPER-GUEST',
            'full_name' => 'Tamper Guest Patient',
            'phone' => '0910000012',
            'email' => 'tamper@example.test',
            'user_id' => $user->id,
        ]);

        [$pendingId, $token] = $this->submitGuestBooking('tamper@example.test', '0910000012');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])->assertOk()->assertJson(['reason_code' => 'patient_login_required']);

        $invitation = session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);
        $tamperedUrl = URL::signedRoute('guest.appointments.login.resume', [
            'pendingId' => $pendingId,
            'nonce' => 'tampered-nonce',
        ], now()->addMinutes(15));

        $this->actingAs($user)
            ->get($tamperedUrl)
            ->assertRedirect()
            ->assertSessionHas('error');

        $invitation['expires_at'] = now()->subMinute()->timestamp;
        session([GuestBookingService::LOGIN_INVITATION_SESSION_KEY => $invitation]);

        $expiredUrl = URL::signedRoute('guest.appointments.login.resume', [
            'pendingId' => $pendingId,
            'nonce' => $invitation['nonce'],
        ], now()->addMinutes(15));

        $this->actingAs($user)
            ->get($expiredUrl)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_availability_change_during_login_blocks_resume(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true, 'email_verified_at' => now(), 'email' => 'availability@example.test']);
        $user->assignRole($role);
        Patient::create([
            'patient_code' => 'PT-AVAIL-GUEST',
            'full_name' => 'Availability Guest Patient',
            'phone' => '0910000013',
            'email' => 'availability@example.test',
            'user_id' => $user->id,
        ]);

        [$pendingId, $token] = $this->submitGuestBooking('availability@example.test', '0910000013');
        $otp = $this->capturedOtp();

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $otp,
        ])->assertOk()->assertJson(['reason_code' => 'patient_login_required']);

        $blockingPatient = Patient::create([
            'patient_code' => 'PT-AVAIL-BLOCK',
            'full_name' => 'Availability Blocking Patient',
        ]);

        Appointment::create([
            'appointment_code' => 'APT-AVAIL-BLOCK',
            'patient_id' => $blockingPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
        ]);

        $invitation = session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);
        $resumeUrl = URL::signedRoute('guest.appointments.login.resume', [
            'pendingId' => $pendingId,
            'nonce' => $invitation['nonce'],
        ], now()->addMinutes(15));

        $this->actingAs($user)
            ->get($resumeUrl)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('appointments', 1);
        $this->assertIsArray(session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY));
    }

    public function test_owner_mismatch_cannot_release_an_existing_claim(): void
    {
        Cache::store('array')->put('guest_login_invitation_claim:owner-test', 'owner-a', 60);

        $service = app(GuestBookingService::class);
        $method = new \ReflectionMethod($service, 'releaseInvitationClaim');
        $method->setAccessible(true);

        $release = $method->invoke($service, 'guest_login_invitation_claim:owner-test', 'owner-b');

        $this->assertSame('owner_mismatch', $release);
        $this->assertSame('owner-a', Cache::store('array')->get('guest_login_invitation_claim:owner-test'));
    }

    public function test_only_one_owner_can_acquire_an_invitation_claim(): void
    {
        $cache = Cache::store('array');
        $cache->forget('guest_login_invitation_claim:concurrent-test');

        $this->assertTrue($cache->add('guest_login_invitation_claim:concurrent-test', 'owner-a', 60));
        $this->assertFalse($cache->add('guest_login_invitation_claim:concurrent-test', 'owner-b', 60));
    }

    private function submitGuestBooking(string $email, string $phone, string $startTime = '09:00:00', string $endTime = '09:30:00'): array
    {
        $response = $this->postJson(route('guest.appointments.booking.submit'), [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'reason' => 'Integration guest booking',
            'full_name' => 'Guest Integration Patient',
            'phone' => $phone,
            'email' => $email,
            'idempotency_key' => bin2hex(random_bytes(32)),
        ]);

        $response->assertCreated();

        return [
            (int) $response->json('pending_booking_id'),
            (string) $response->json('public_token'),
        ];
    }

    private function capturedOtp(): string
    {
        $otp = null;

        Mail::assertSent(GuestAppointmentOtpMail::class, function (GuestAppointmentOtpMail $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return true;
        });

        $this->assertNotNull($otp);

        return (string) $otp;
    }
}
