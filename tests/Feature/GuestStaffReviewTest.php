<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use App\Services\Appointment\GuestStaffReviewService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Tests\TestCase;

class GuestStaffReviewTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;
    private User $reviewer;
    private MasterDataItem $genderOption;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));

        $activeCategory = MasterDataCategory::create(['key' => 'status', 'name' => 'Status', 'sort_order' => 1, 'is_active' => true]);
        $active = MasterDataItem::create(['master_data_category_id' => $activeCategory->id, 'key' => 'active', 'value' => 'Active', 'label' => 'Active', 'sort_order' => 1, 'is_active' => true]);

        $genderCategory = MasterDataCategory::create(['key' => 'gender', 'name' => 'Gender', 'sort_order' => 2, 'is_active' => true]);
        $this->genderOption = MasterDataItem::create(['master_data_category_id' => $genderCategory->id, 'key' => 'female', 'value' => 'Female', 'label' => 'Female', 'sort_order' => 1, 'is_active' => true]);

        $appointmentCategory = MasterDataCategory::create(['key' => 'appointment-status', 'name' => 'Appointment Status', 'sort_order' => 3, 'is_active' => true]);
        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            MasterDataItem::create(['master_data_category_id' => $appointmentCategory->id, 'key' => $key, 'value' => ucfirst($key), 'label' => ucfirst($key), 'sort_order' => $index + 1, 'is_active' => true]);
        }

        $department = Department::create(['department_code' => 'DEP-STAFF-GUEST', 'name' => 'Staff Guest', 'status_option_id' => $active->id]);
        $staff = Staff::create(['employee_code' => 'EMP-STAFF-GUEST', 'full_name' => 'Staff Guest Doctor', 'department_id' => $department->id, 'employment_status_option_id' => $active->id]);
        $this->doctor = DoctorProfile::create(['staff_id' => $staff->id, 'license_number' => 'LIC-STAFF-GUEST']);
        DoctorSchedule::create(['doctor_profile_id' => $this->doctor->id, 'day_of_week' => 1, 'start_time' => '09:00:00', 'end_time' => '10:30:00', 'slot_duration_minutes' => 30, 'is_active' => true]);

        $role = Role::create(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['appointments.view', 'appointments.create', 'appointments.update', 'patients.view', 'patients.create'] as $name) {
            $permission = Permission::create(['name' => $name, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $this->reviewer = User::create(['first_name' => 'Staff', 'last_name' => 'Reviewer', 'email' => 'reviewer@example.test', 'password' => bcrypt('password'), 'is_active' => true]);
        $this->reviewer->assignRole($role);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();
        parent::tearDown();
    }

    public function test_confirm_creates_one_new_patient_and_confirmed_appointment(): void
    {
        $pending = $this->pending('none');

        $result = app(GuestStaffReviewService::class)->confirm($pending->id, [
            'patient_mode' => 'new',
            'full_name' => 'New Confirmed Patient',
            'phone' => '0911111111',
            'email' => 'confirmed@example.test',
        ], $this->reviewer);

        $this->assertTrue($result->success, $result->message);
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertSame('confirmed', $result->appointment->statusOption->key);
        $this->assertSame($result->appointment->id, $pending->fresh()->appointment_id);
        $this->assertSame('approved', $pending->fresh()->review_status);
        $this->assertDatabaseHas('appointment_status_histories', ['appointment_id' => $result->appointment->id, 'action' => 'created']);
    }

    public function test_existing_patient_selection_creates_no_new_patient(): void
    {
        $patient = Patient::create(['patient_code' => 'PT-EXISTING-GUEST', 'full_name' => 'Existing Guest Patient', 'email' => 'existing@example.test']);
        $pending = $this->pending('matched');
        $pending->forceFill([
            'submitted_email_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('existing@example.test'),
        ])->save();

        $result = app(GuestStaffReviewService::class)->confirm($pending->id, ['patient_mode' => 'existing', 'patient_id' => $patient->id], $this->reviewer);

        $this->assertTrue($result->success, $result->message);
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertSame($patient->id, $pending->fresh()->matched_patient_id);

        $unrelatedPatient = Patient::create(['patient_code' => 'PT-UNRELATED-GUEST', 'full_name' => 'Unrelated Guest Patient', 'email' => 'unrelated@example.test']);
        $otherPending = $this->pending('matched');
        $otherPending->forceFill([
            'submitted_email_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('existing@example.test'),
        ])->save();

        $rejected = app(GuestStaffReviewService::class)->confirm($otherPending->id, ['patient_mode' => 'existing', 'patient_id' => $unrelatedPatient->id], $this->reviewer);

        $this->assertFalse($rejected->success);
        $this->assertSame('patient_not_identity_candidate', $rejected->reasonCode);
        $this->assertDatabaseCount('patients', 2);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_staff_can_resolve_manual_review_and_expired_requests_remain_blocked(): void
    {
        $manual = $this->pending('manual_review');
        $manualResult = app(GuestStaffReviewService::class)->confirm($manual->id, ['patient_mode' => 'new', 'full_name' => 'Blocked Patient'], $this->reviewer);
        $this->assertTrue($manualResult->success, $manualResult->message);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_APPROVED, $manual->fresh()->review_status);
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 1);

        $expired = $this->pending('none');
        $expired->forceFill(['review_expires_at' => now()->subMinute()])->save();
        $this->assertTrue($expired->fresh()->review_expires_at->isPast());
        $expiredResult = app(GuestStaffReviewService::class)->confirm($expired->id, ['patient_mode' => 'new', 'full_name' => 'Expired Patient'], $this->reviewer);
        $this->assertFalse($expiredResult->success);
        $this->assertSame('review_expired', $expiredResult->reasonCode);
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_confirmation_reuses_guest_patient_created_after_otp(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-OTP-CREATED-ONCE',
            'full_name' => 'OTP Created Guest',
            'email' => 'otp-created@example.test',
        ]);
        $pending = $this->pending('none');
        $pending->forceFill(['created_patient_id' => $patient->id])->save();

        $result = app(GuestStaffReviewService::class)->confirm($pending->id, [
            'patient_mode' => 'new',
            'full_name' => 'Do Not Create Another Patient',
            'email' => 'otp-created@example.test',
        ], $this->reviewer);

        $this->assertTrue($result->success, $result->message);
        $this->assertSame(1, Patient::count());
        $this->assertSame($patient->id, $result->appointment->patient_id);
        $this->assertSame($patient->id, $pending->fresh()->created_patient_id);
        $this->assertNull($pending->fresh()->matched_patient_id);
    }

    public function test_confirmation_reuses_automatically_matched_existing_patient(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-OTP-MATCHED-ONCE',
            'full_name' => 'OTP Matched Existing',
            'email' => 'otp-matched@example.test',
        ]);
        $pending = $this->pending('verified');
        $pending->forceFill(['matched_patient_id' => $patient->id])->save();

        $result = app(GuestStaffReviewService::class)->confirm($pending->id, [
            'patient_mode' => 'new',
            'full_name' => 'Do Not Create Duplicate',
            'email' => 'otp-matched@example.test',
        ], $this->reviewer);

        $this->assertTrue($result->success, $result->message);
        $this->assertSame(1, Patient::count());
        $this->assertSame($patient->id, $result->appointment->patient_id);
        $this->assertSame($patient->id, $pending->fresh()->matched_patient_id);
    }

    public function test_rejection_records_reason_without_patient_or_appointment(): void
    {
        $pending = $this->pending('none');

        $result = app(GuestStaffReviewService::class)->reject($pending->id, 'Not enough information', $this->reviewer);

        $this->assertTrue($result->success);
        $this->assertSame('rejected', $pending->fresh()->review_status);
        $this->assertSame('Not enough information', $pending->fresh()->rejection_reason);
        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_availability_conflict_blocks_confirmation(): void
    {
        $patient = Patient::create(['patient_code' => 'PT-CONFLICT-GUEST', 'full_name' => 'Conflict Patient']);
        Appointment::create([
            'appointment_code' => 'APT-CONFLICT-GUEST', 'patient_id' => $patient->id, 'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-14', 'start_time' => '09:00:00', 'end_time' => '09:30:00',
            'status_option_id' => MasterDataItem::query()->where('key', 'pending')->firstOrFail()->id,
            'booking_channel' => 'receptionist',
        ]);

        $pending = $this->pending('none');
        $result = app(GuestStaffReviewService::class)->confirm($pending->id, ['patient_mode' => 'new', 'full_name' => 'Conflict New Patient'], $this->reviewer);

        $this->assertFalse($result->success);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('patients', 1);
    }

    public function test_only_one_of_two_guest_requests_for_the_same_doctor_slot_can_be_confirmed(): void
    {
        $firstPending = $this->pending('none');
        $secondPending = $this->pending('none');
        $reviews = app(GuestStaffReviewService::class);

        $blocked = $reviews->confirm($firstPending->id, [
            'patient_mode' => 'new',
            'full_name' => 'First Guest Patient',
        ], $this->reviewer);
        $this->assertFalse($blocked->success, 'Both manually inserted active holds must block confirmation.');
        $this->assertSame('doctor_conflict', $blocked->reasonCode);

        $released = $reviews->reject($secondPending->id, 'Duplicate request; please use the earlier request.', $this->reviewer);
        $this->assertTrue($released->success);

        $first = $reviews->confirm($firstPending->id, [
            'patient_mode' => 'new',
            'full_name' => 'First Guest Patient',
        ], $this->reviewer);

        $this->assertTrue($first->success);
        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseCount('patients', 1);
        $this->assertNull($secondPending->fresh()->appointment_id);
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED, $secondPending->fresh()->review_status);
    }

    public function test_repeated_confirmation_has_no_duplicate_records(): void
    {
        $pending = $this->pending('none');

        $first = app(GuestStaffReviewService::class)->confirm($pending->id, [
            'patient_mode' => 'new',
            'full_name' => 'Duplicate Guard Patient',
        ], $this->reviewer);

        $second = app(GuestStaffReviewService::class)->confirm($pending->id, [
            'patient_mode' => 'new',
            'full_name' => 'Duplicate Guard Patient',
        ], $this->reviewer);

        $this->assertTrue($first->success);
        $this->assertFalse($second->success);
        $this->assertSame('pending_already_reviewed', $second->reasonCode);
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_unauthorized_user_cannot_access_staff_queue(): void
    {
        $user = User::create([
            'first_name' => 'No',
            'last_name' => 'Access',
            'email' => 'no-access@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/hospital-admin/guest-pending-bookings')
            ->assertStatus(403);
    }

    public function test_queue_is_visible_to_hospital_admin_including_manual_review(): void
    {
        $visible = $this->pending('none');
        $manual = $this->pending('manual_review');

        $response = $this->actingAs($this->reviewer)
            ->get(route('role.guest-pending-bookings.index', ['roleSlug' => 'hospital-admin']));

        $response->assertOk()
            ->assertSee('Guest Appointment Requests')
            ->assertSee($visible->submitted_full_name)
            ->assertSeeText($manual->submitted_full_name);

        $this->assertEqualsCanonicalizing(
            [$visible->id, $manual->id],
            app(GuestStaffReviewService::class)->queue()->getCollection()->modelKeys(),
        );
    }

    public function test_hospital_admin_dashboard_shows_real_guest_pending_booking_before_confirmation(): void
    {
        $pending = $this->pending('none');
        $pending->forceFill([
            'submitted_full_name' => 'Dashboard Guest Patient',
            'submitted_phone_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('0912345678'),
            'submitted_email_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('dashboard-guest@example.test'),
        ])->save();

        $this->actingAs($this->reviewer)
            ->get(route('role.dashboard', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('Guest Appointment Requests')
            ->assertSeeText('Dashboard Guest Patient')
            ->assertSeeText('0912345678')
            ->assertSeeText('dashboard-guest@example.test')
            ->assertSeeText('Staff Guest Doctor')
            ->assertSeeText('Staff Guest')
            ->assertSeeText('Dec 14, 2026')
            ->assertSeeText('Verified')
            ->assertSeeText('Pending')
            ->assertSee(route('role.guest-pending-bookings.show', ['roleSlug' => 'hospital-admin', 'pending' => $pending->id]));

        $this->assertDatabaseCount('appointments', 0);
        $this->assertNull($pending->fresh()->appointment_id);
    }

    public function test_hospital_admin_dashboard_includes_otp_verified_manual_review_request(): void
    {
        $pending = $this->pending('manual_review');
        $pending->forceFill(['submitted_full_name' => 'Manual Review Dashboard Guest'])->save();

        $this->actingAs($this->reviewer)
            ->get(route('role.dashboard', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('Guest Appointment Requests')
            ->assertSeeText('Manual Review Dashboard Guest')
            ->assertSeeText('Pending · Manual review required')
            ->assertSee(route('role.guest-pending-bookings.show', ['roleSlug' => 'hospital-admin', 'pending' => $pending->id]));

        $this->assertDatabaseCount('appointments', 0);
        $this->assertNull($pending->fresh()->appointment_id);
        $this->assertNotNull($pending->fresh()->otp_verified_at);
    }

    public function test_receptionist_can_access_guest_queue_when_granted_appointment_permission(): void
    {
        $role = Role::create(['name' => 'Receptionist', 'guard_name' => 'web']);
        foreach (['appointments.view', 'appointments.create', 'appointments.update', 'patients.view', 'patients.create'] as $name) {
            $permission = Permission::query()->where('name', $name)->where('guard_name', 'web')->firstOrFail();
            $role->givePermissionTo($permission);
        }

        $receptionist = User::create([
            'first_name' => 'Guest',
            'last_name' => 'Receptionist',
            'email' => 'receptionist-guest@example.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $receptionist->assignRole($role);

        $this->actingAs($receptionist)
            ->get(route('role.guest-pending-bookings.index', ['roleSlug' => 'receptionist']))
            ->assertOk();
    }

    public function test_navigation_links_guest_queue_for_staff(): void
    {
        $this->actingAs($this->reviewer)
            ->get(route('role.guest-pending-bookings.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('Guest Appointments');
    }

    public function test_patient_resumed_request_remains_pending_and_staff_can_approve(): void
    {
        $patient = Patient::create([
            'patient_code' => 'PT-RESUMED-GUEST',
            'full_name' => 'Resumed Guest Patient',
            'email' => 'resumed@example.test',
        ]);

        $pending = $this->pending('verified');
        $pending->forceFill([
            'matched_patient_id' => $patient->id,
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'reviewed_at' => null,
            'reviewed_by' => null,
        ])->save();

        $queue = app(GuestStaffReviewService::class)->queue();
        $this->assertContains($pending->id, $queue->getCollection()->modelKeys());

        $result = app(GuestStaffReviewService::class)->confirm($pending->id, [
            'patient_mode' => 'existing',
            'patient_id' => $patient->id,
        ], $this->reviewer);

        $this->assertTrue($result->success, $result->message);
        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_APPROVED, $pending->review_status);
        $this->assertSame($this->reviewer->id, $pending->reviewed_by);
        $this->assertNotNull($pending->reviewed_at);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_patient_resumed_request_can_be_rejected_by_staff(): void
    {
        $pending = $this->pending('verified');
        $pending->forceFill([
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'reviewed_at' => null,
            'reviewed_by' => null,
        ])->save();

        $result = app(GuestStaffReviewService::class)->reject($pending->id, 'Staff rejected resumed guest request', $this->reviewer);

        $this->assertTrue($result->success);
        $pending->refresh();
        $this->assertSame(GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED, $pending->review_status);
        $this->assertSame($this->reviewer->id, $pending->reviewed_by);
        $this->assertNotNull($pending->reviewed_at);
        $this->assertDatabaseCount('appointments', 0);
    }

    private function pending(string $matchStatus): GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::create([
            'idempotency_key' => bin2hex(random_bytes(32)),
            'public_token_hash' => bin2hex(random_bytes(32)),
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Staff review test',
            'submitted_full_name' => $matchStatus === 'manual_review' ? 'Manual Review Hidden Patient' : 'Guest Review Patient',
            'submitted_demographics_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString(json_encode([
                'date_of_birth' => '1990-01-01',
                'gender_option_id' => $this->genderOption->id,
            ], JSON_THROW_ON_ERROR)),
            'submitted_phone_encrypted' => null,
            'submitted_email_encrypted' => null,
            'normalized_phone_hmac' => null,
            'normalized_email_hmac' => null,
            'match_status' => $matchStatus,
            'manual_verification_required' => $matchStatus === 'manual_review',
            'otp_verified_at' => now(),
            'expires_at' => now()->subMinute(),
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'review_expires_at' => now()->addDays(30),
        ]);
    }
}
