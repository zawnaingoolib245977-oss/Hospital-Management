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
use App\Notifications\InAppAlert;
use App\Services\Appointment\GuestBookingService;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class GuestBookingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-14';

    private Department $department;

    private DoctorProfile $doctor;

    private MasterDataItem $activeStatus;

    private MasterDataItem $genderOption;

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

        $genderCategory = MasterDataCategory::create([
            'key' => 'gender',
            'name' => 'Gender',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $this->genderOption = MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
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

    public function test_doctor_card_booking_link_prefills_department_and_doctor_for_guest_and_patient(): void
    {
        $bookingParameters = [
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
        ];

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('guest.appointments.create', $bookingParameters));

        $patientRole = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $patient = User::factory()->create();
        $patient->assignRole($patientRole);

        $this->actingAs($patient)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('profile.edit', ['tab' => 'booking'] + $bookingParameters));
    }

    public function test_none_match_creates_guest_patient_and_pending_request_after_otp(): void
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

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 0);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING, $pending->review_status);
        $this->assertNotNull($pending->otp_verified_at);
        $this->assertNotNull($pending->created_patient_id);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->appointment_id);
        $this->assertDatabaseHas('patients', [
            'id' => $pending->created_patient_id,
            'email' => 'new.guest@example.test',
            'full_name' => 'Guest Integration Patient',
            'user_id' => null,
        ]);
    }

    public function test_guest_review_alerts_are_saved_once_only_after_otp_verification(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']));
        $receptionist = User::factory()->create();
        $receptionist->assignRole(Role::firstOrCreate(['name' => 'Receptionist', 'guard_name' => 'web']));
        $doctorUser = User::factory()->create();
        $this->doctor->staff()->update(['user_id' => $doctorUser->id]);

        [$pendingId, $token] = $this->submitGuestBooking('notify.guest@example.test', '0910000017');
        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(0, $receptionist->notifications()->count());
        $this->assertSame(0, $doctorUser->notifications()->count());

        $payload = ['pending_booking_id' => $pendingId, 'public_token' => $token, 'otp' => '000000'];
        $this->postJson(route('guest.appointments.complete'), $payload)->assertUnprocessable();
        $this->assertSame(0, $admin->notifications()->count());

        $payload['otp'] = $this->capturedOtp();
        $this->postJson(route('guest.appointments.complete'), $payload)->assertOk();
        $this->postJson(route('guest.appointments.complete'), $payload)->assertOk();

        foreach ([$admin, $receptionist, $doctorUser] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->where('type', InAppAlert::class)->count());
            $alert = $recipient->notifications()->where('type', InAppAlert::class)->firstOrFail();
            $this->assertSame('guest-request:'.$pendingId.':review', $alert->data['event_key']);
            $this->assertSame('Guest appointment request needs review', $alert->data['title']);
        }
        $this->assertSame(0, User::query()->whereNotIn('id', [$admin->id, $receptionist->id, $doctorUser->id])->withCount('notifications')->get()->sum('notifications_count'));
    }

    public function test_otp_creates_guest_patient_but_never_creates_a_conflicting_appointment(): void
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

        $this->assertDatabaseHas('patients', ['email' => 'rollback.guest@example.test']);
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

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_existing_patient_is_linked_after_correct_email_otp_without_login(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-GUEST-MATCH',
            'full_name' => 'Existing Guest Match',
            'phone' => '0910000004',
            'email' => 'matched.guest@example.test',
            'user_id' => null,
            'date_of_birth' => '1985-01-01',
            'gender_option_id' => MasterDataItem::create([
                'master_data_category_id' => $this->genderOption->master_data_category_id,
                'key' => 'male',
                'value' => 'Male',
                'label' => 'Male',
                'sort_order' => 2,
                'is_active' => true,
            ])->id,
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
                'match_status' => 'verified',
            ]);

        $this->assertDatabaseCount('appointments', 0);
        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame($patient->id, $pending->matched_patient_id);
        $this->assertNull($pending->created_patient_id);
        $this->assertDatabaseCount('patients', 1);
        $this->assertSame('1985-01-01', $patient->fresh()->date_of_birth?->format('Y-m-d'));
        $this->assertNotSame($this->genderOption->id, $patient->fresh()->gender_option_id);
    }

    public function test_existing_patient_is_not_linked_when_email_otp_is_incorrect(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-GUEST-WRONG-OTP',
            'full_name' => 'Existing Wrong OTP Patient',
            'email' => 'wrong-otp@example.test',
        ]);

        [$pendingId, $token] = $this->submitGuestBooking('wrong-otp@example.test', '0910000044');
        $issuedOtp = $this->capturedOtp();
        $incorrectOtp = $issuedOtp === '000000' ? '000001' : '000000';

        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $pendingId,
            'public_token' => $token,
            'otp' => $incorrectOtp,
        ])->assertStatus(422);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->created_patient_id);
        $this->assertNull($pending->otp_verified_at);
        $this->assertSame(1, Patient::count());
        $this->assertSame($patient->id, Patient::query()->firstOrFail()->id);
    }

    public function test_repeated_verified_booking_with_same_email_reuses_the_created_guest_patient(): void
    {
        [$firstPendingId, $firstToken] = $this->submitGuestBooking('repeat@example.test', '0910000045');
        $firstOtp = $this->capturedOtp();
        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $firstPendingId,
            'public_token' => $firstToken,
            'otp' => $firstOtp,
        ])->assertOk()->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'none']);

        $firstPending = GuestAppointmentPendingBooking::findOrFail($firstPendingId);
        $patientId = $firstPending->created_patient_id;
        $this->assertNotNull($patientId);

        Mail::fake();
        [$secondPendingId, $secondToken] = $this->submitGuestBooking('repeat@example.test', '0910000046', '09:30:00', '10:00:00');
        $secondOtp = $this->capturedOtp();
        $this->postJson(route('guest.appointments.complete'), [
            'pending_booking_id' => $secondPendingId,
            'public_token' => $secondToken,
            'otp' => $secondOtp,
        ])->assertOk()->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'verified']);

        $secondPending = GuestAppointmentPendingBooking::findOrFail($secondPendingId);
        $this->assertSame($patientId, $secondPending->matched_patient_id);
        $this->assertNull($secondPending->created_patient_id);
        $this->assertSame(1, Patient::query()->where('email', 'repeat@example.test')->count());
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_guest_booking_requires_email_for_email_otp(): void
    {
        $this->postJson(route('guest.appointments.booking.submit'), [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'full_name' => 'Phone Only Guest',
            'phone' => '0910000047',
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
            'email' => null,
            'idempotency_key' => bin2hex(random_bytes(32)),
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('guest_appointment_pending_bookings', 0);
    }

    public function test_guest_booking_requires_date_of_birth_and_gender(): void
    {
        $this->get(route('guest.appointments.create'))
            ->assertOk()
            ->assertSee('Personal Information')
            ->assertSee('name="date_of_birth"', false)
            ->assertSee('name="gender_option_id"', false)
            ->assertSee('Female');

        $payload = [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'full_name' => 'Incomplete Guest Patient',
            'phone' => '0910000050',
            'email' => 'incomplete.guest@example.test',
            'gender_option_id' => $this->genderOption->id,
            'idempotency_key' => bin2hex(random_bytes(32)),
        ];

        $this->postJson(route('guest.appointments.booking.submit'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_of_birth');

        $payload['date_of_birth'] = '1990-01-01';
        unset($payload['gender_option_id']);
        $payload['idempotency_key'] = bin2hex(random_bytes(32));

        $this->postJson(route('guest.appointments.booking.submit'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gender_option_id');

        $this->assertDatabaseCount('guest_appointment_pending_bookings', 0);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_public_home_guest_booking_modal_shows_required_demographics_and_active_gender_options(): void
    {
        $inactiveGender = MasterDataItem::create([
            'master_data_category_id' => $this->genderOption->master_data_category_id,
            'key' => 'inactive-gender',
            'value' => 'Inactive Gender',
            'label' => 'Inactive Gender',
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<form id="bookingForm"', false)
            ->assertSee('id="bkDateOfBirth" name="date_of_birth" type="date"', false)
            ->assertSee('id="bkGender" name="gender_option_id"', false)
            ->assertSee('autocomplete="bday" class="field mt-1.5" required', false)
            ->assertSee('id="bkGender" name="gender_option_id" class="field mt-1.5" required', false)
            ->assertSee('Female')
            ->assertDontSee('value="'.$inactiveGender->id.'">Inactive Gender', false)
            ->assertSee('chk(bkDateOfBirth, !bkDateOfBirth.value', false)
            ->assertSee('chk(bkGender, !bkGender.value', false)
            ->assertSee('date_of_birth: bkDateOfBirth.value', false)
            ->assertSee('gender_option_id: Number(bkGender.value)', false);
    }

    public function test_multiple_patients_with_verified_email_are_left_for_manual_review(): void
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
                'match_status' => 'manual_review',
            ]);

        $this->assertDatabaseCount('appointments', 0);
        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertTrue($pending->manual_verification_required);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->created_patient_id);
        $this->assertDatabaseCount('patients', 2);
    }

    public function test_incorrect_otp_blocks_matching_and_conflicting_email_uses_manual_review(): void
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

        $conflictingUser = User::factory()->create(['email' => 'manual2.guest@example.test']);
        Patient::create([
            'patient_code' => 'PT-MANUAL',
            'full_name' => 'Manual Review Patient',
            'phone' => '0910000008',
            'email' => 'different@example.test',
            'user_id' => $conflictingUser->id,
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

    public function test_unverified_guest_pending_request_reserves_slot_after_page_refresh(): void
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
                    $slot['start_time'] === '09:00:00'
                    && $slot['end_time'] === '09:30:00'
                    && ! $slot['available']
                    && $slot['status'] === 'booked'
                );
            });
    }

    public function test_guest_slot_is_reserved_before_otp_verification_and_rejects_competing_submission(): void
    {
        [$pendingId] = $this->submitGuestBooking('first-reservation@example.test', '0910000086');
        $pending = GuestAppointmentPendingBooking::query()->findOrFail($pendingId);

        $this->assertNull($pending->otp_verified_at);

        $this->postJson(route('guest.appointments.booking.submit'), [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Competing request',
            'full_name' => 'Second Guest',
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
            'phone' => '0910000085',
            'email' => 'second-reservation@example.test',
            'idempotency_key' => bin2hex(random_bytes(32)),
        ])->assertUnprocessable()->assertJsonPath('reason_code', 'selected_slot_unavailable');

        $this->assertDatabaseCount('guest_appointment_pending_bookings', 1);
    }

    public function test_guest_options_response_includes_all_slots_and_availability_status(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-GUEST-OPTIONS',
            'full_name' => 'Options Patient',
        ]);
        Appointment::create([
            'appointment_code' => 'APT-GUEST-OPTIONS',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['confirmed']->id,
            'booking_channel' => 'patient',
        ]);

        $this->getJson(route('guest.appointments.options', [
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
        ]))
            ->assertOk()
            ->assertJsonPath('slots.0', [
                'start' => '09:00:00',
                'end' => '09:30:00',
                'available' => false,
                'status' => 'booked',
                'reason' => 'doctor_conflict',
            ])
            ->assertJsonPath('slots.1.available', true)
            ->assertJsonPath('slots.1.status', 'available');

        $this->get(route('guest.appointments.create').'?'.http_build_query([
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
        ]))
            ->assertOk()
            ->assertSee('Booked')
            ->assertSee('line-through', false)
            ->assertSee('name="slot" value="09:00:00|09:30:00" class="peer sr-only" required disabled', false);
    }

    public function test_guest_modal_keeps_selected_date_and_does_not_auto_select_another_date(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 1, 0, 0, 'UTC'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 12, 14, 1, 0, 0, 'UTC'));
        DoctorSchedule::create([
            'doctor_profile_id' => $this->doctor->id,
            'day_of_week' => 2,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);

        $options = [
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
        ];
        $dates = $this->getJson(route('guest.appointments.options', $options))
            ->assertOk()
            ->json('dates');

        $this->assertSame(self::DATE, $dates[0]);
        $this->assertSame('2026-12-15', $dates[1]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('const preferredDate =', false)
            ->assertDontSee('bkDate.value = preferredDate;', false)
            ->assertSee('No appointments are available for this doctor on the selected date. Please choose another date.', false);

        $todaySlots = $this->getJson(route('guest.appointments.options', $options + [
            'appointment_date' => self::DATE,
        ]))->assertOk()->json('slots');
        $tomorrowSlots = $this->getJson(route('guest.appointments.options', $options + [
            'appointment_date' => '2026-12-15',
        ]))->assertOk()->json('slots');
        $todaySlotsAfterReturn = $this->getJson(route('guest.appointments.options', $options + [
            'appointment_date' => self::DATE,
        ]))->assertOk()->json('slots');

        $this->assertCount(2, $todaySlots);
        $this->assertCount(2, $tomorrowSlots);
        $this->assertSame($todaySlots, $todaySlotsAfterReturn);
        $this->assertTrue($todaySlots[0]['available']);
        $this->assertTrue($tomorrowSlots[0]['available']);
    }

    public function test_otp_verified_guest_pending_request_shows_disabled_slot_after_page_refresh(): void
    {
        [$pendingId] = $this->submitGuestBooking('reserved.guest@example.test', '0910000087');
        $pending = GuestAppointmentPendingBooking::query()->findOrFail($pendingId);
        $pending->forceFill(['otp_verified_at' => now()])->save();

        $this->get(route('guest.appointments.create').'?'.http_build_query([
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
        ]))
            ->assertOk()
            ->assertViewHas('availableSlots', function ($slots): bool {
                return collect($slots)->contains(fn (array $slot): bool =>
                    $slot['start_time'] === '09:00:00'
                    && $slot['end_time'] === '09:30:00'
                    && ! $slot['available']
                    && $slot['status'] === 'booked'
                );
            })
            ->assertSee('Booked')
            ->assertSee('disabled', false)
            ->assertSee('line-through', false);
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
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
            'phone' => '0910000999',
            'email' => 'blocked.guest@example.test',
            'idempotency_key' => bin2hex(random_bytes(32)),
        ])->assertUnprocessable();

        $this->assertDatabaseCount('guest_appointment_pending_bookings', 0);
    }

    public function test_none_match_after_otp_creates_guest_patient_but_no_appointment(): void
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

        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 0);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame([
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
        ], json_decode(Crypt::decryptString($pending->submitted_demographics_encrypted), true, flags: JSON_THROW_ON_ERROR));
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING, $pending->review_status);
        $this->assertNotNull($pending->otp_verified_at);
        $this->assertNotNull($pending->created_patient_id);
        $this->assertNull($pending->matched_patient_id);
        $this->assertNull($pending->appointment_id);
        $patient = Patient::query()->findOrFail($pending->created_patient_id);
        $this->assertSame('1990-01-01', $patient->date_of_birth?->format('Y-m-d'));
        $this->assertSame($this->genderOption->id, $patient->gender_option_id);
    }

    public function test_otp_completion_does_not_create_appointment_when_slot_conflicts(): void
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

        $this->assertDatabaseCount('patients', 2);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseHas('patients', ['email' => 'rollback.guest@example.test']);
    }

    public function test_linked_existing_patient_needs_no_login_after_email_otp(): void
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
                'reason_code' => 'request_submitted',
                'match_status' => 'verified',
            ])
            ->assertJsonMissingPath('login_url');

        $this->assertDatabaseCount('appointments', 0);

        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertSame($patient->id, $pending->matched_patient_id);
        $this->assertSame(GuestAppointmentPendingBooking::MATCH_STATUS_VERIFIED, $pending->match_status);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING, $pending->review_status);
        $this->assertNull($pending->reviewed_at);
        $this->assertNull($pending->reviewed_by);
        $this->assertNull($pending->appointment_id);
        $this->assertNull($pending->consumed_at);

        $this->assertNull(session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY));
    }

    public function test_guest_email_match_does_not_require_patient_login(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $linkedUser = User::factory()->create(['is_active' => true, 'email_verified_at' => now(), 'email' => 'linked-owner@example.test']);
        $linkedUser->assignRole($role);

        $patient = Patient::create([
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
        ])->assertOk()->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'verified']);

        $this->assertSame($patient->id, GuestAppointmentPendingBooking::findOrFail($pendingId)->matched_patient_id);
        $this->assertNull(session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY));
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_guest_booking_submission_rejects_a_slot_already_booked_for_another_patient(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-GUEST-SLOT-TAKEN',
            'full_name' => 'Existing Appointment Patient',
        ]);
        Appointment::create([
            'appointment_code' => 'APT-GUEST-SLOT-TAKEN',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['confirmed']->id,
            'booking_channel' => 'patient',
        ]);

        $this->postJson(route('guest.appointments.booking.submit'), [
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Duplicate guest slot attempt',
            'full_name' => 'Guest Integration Patient',
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
            'phone' => '0910000098',
            'email' => 'duplicate-slot@example.test',
            'idempotency_key' => bin2hex(random_bytes(32)),
        ])
            ->assertUnprocessable()
            ->assertJson([
                'reason_code' => 'selected_slot_unavailable',
                'message' => 'The selected time slot is no longer available. Please select another slot.',
            ]);

        $this->assertDatabaseCount('guest_appointment_pending_bookings', 0);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_logged_in_patient_cannot_book_a_slot_that_another_patient_already_reserved(): void
    {
        $role = Role::create(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::create([
            'first_name' => 'Booking',
            'last_name' => 'Patient',
            'email' => 'booking.patient@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        $patient = Patient::create([
            'patient_code' => 'PT-BOOKING-OWNER',
            'full_name' => 'Booking Patient',
            'user_id' => $user->id,
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
        ]);
        $otherPatient = Patient::create([
            'patient_code' => 'PT-BOOKING-OTHER',
            'full_name' => 'Another Patient',
        ]);

        Appointment::create([
            'appointment_code' => 'APT-PATIENT-BOOKED',
            'patient_id' => $otherPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'guest',
        ]);

        $this->actingAs($user)
            ->getJson(route('profile.booking.options', [
                'department_id' => $this->department->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
            ]))
            ->assertOk()
            ->assertJsonPath('slots.0', [
                'start' => '09:00:00',
                'end' => '09:30:00',
                'available' => false,
                'status' => 'booked',
                'reason' => 'doctor_conflict',
            ])
            ->assertJsonPath('slots.1', [
                'start' => '09:30:00',
                'end' => '10:00:00',
                'available' => true,
                'status' => 'available',
                'reason' => null,
            ]);

        $this->actingAs($user)
            ->postJson(route('profile.booking.store'), [
                'department_id' => $this->department->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'reason' => 'Duplicate slot attempt',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_time')
            ->assertJsonPath('errors.start_time.0', 'The selected time slot is no longer available. Please select another slot.');

        $this->assertDatabaseCount('appointments', 1);
        $this->assertSame(0, $patient->appointments()->count());
    }

    public function test_guest_existing_patient_match_returns_no_login_invitation(): void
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
        ])->assertOk()->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'verified'])
            ->assertJsonMissingPath('login_url');

        $this->assertNull(session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY));
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_availability_change_after_email_otp_still_does_not_create_appointment(): void
    {
        $role = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create(['is_active' => true, 'email_verified_at' => now(), 'email' => 'availability@example.test']);
        $user->assignRole($role);
        $patient = Patient::create([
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
        ])->assertOk()->assertJson(['reason_code' => 'request_submitted', 'match_status' => 'verified']);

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

        $this->assertDatabaseCount('appointments', 1);
        $pending = GuestAppointmentPendingBooking::findOrFail($pendingId);
        $this->assertNull($pending->appointment_id);
        $this->assertSame($patient->id, $pending->matched_patient_id);
        $this->assertNull(session(GuestBookingService::LOGIN_INVITATION_SESSION_KEY));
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
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $this->genderOption->id,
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
