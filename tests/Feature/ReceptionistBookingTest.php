<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleBreak;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\InAppAlert;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Tests\TestCase;

class ReceptionistBookingTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-12-14';

    private MasterDataItem $activeStatus;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    private Department $department;

    private DoctorProfile $doctor;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));
        LaravelCarbon::setTestNow(LaravelCarbon::create(2026, 12, 9, 15, 0, 0, 'Asia/Yangon'));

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
            'department_code' => 'DEP-BOOK',
            'name' => 'Booking Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $staff = Staff::create([
            'user_id' => null,
            'full_name' => 'Booking Doctor',
            'employee_code' => 'EMP-BOOK',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-BOOK',
            'consultation_fee' => 100,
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

    public function test_receptionist_can_render_booking_page(): void
    {
        $user = $this->makeReceptionist();

        $this->actingAs($user)
            ->get(route('role.appointments.create', ['roleSlug' => 'receptionist']).'?department_id='.$this->department->id)
            ->assertOk()
            ->assertSee('Create Appointment')
            ->assertSee('Booking Department')
            ->assertSee('Booking Doctor');
    }

    public function test_user_without_appointment_permission_is_forbidden(): void
    {
        $role = $this->makeRole('No Booking');
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.appointments.create', ['roleSlug' => 'no-booking']))
            ->assertForbidden();
    }

    public function test_existing_patient_booking_creates_receptionist_appointment(): void
    {
        $user = $this->makeReceptionist();
        $admin = User::factory()->create();
        $admin->assignRole($this->makeRole('Hospital Admin'));
        $doctorUser = User::factory()->create();
        $this->doctor->staff()->update(['user_id' => $doctorUser->id]);
        $patient = $this->makePatient('Existing Patient');

        $this->actingAs($user)
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
            ]))
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $appointment = Appointment::query()->firstOrFail();

        $this->assertSame($patient->id, $appointment->patient_id);
        $this->assertSame($this->doctor->id, $appointment->doctor_profile_id);
        $this->assertSame('receptionist', $appointment->booking_channel);
        $this->assertSame($user->id, (int) $appointment->created_by);
        $this->assertSame($this->appointmentStatuses['pending']->id, $appointment->status_option_id);
        foreach ([$user, $admin, $doctorUser] as $recipient) {
            $alert = $recipient->notifications()->where('type', InAppAlert::class)->firstOrFail();
            $this->assertSame('appointment:'.$appointment->id.($recipient->is($doctorUser) ? ':doctor-assigned' : ':staff-review'), $alert->data['event_key']);
        }

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSee($appointment->appointment_code)
            ->assertSee($patient->full_name);
    }

    public function test_patient_login_booking_notifies_only_the_assigned_doctor_and_review_staff(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole($this->makeRole('Hospital Admin'));
        $receptionist = User::factory()->create();
        $receptionist->assignRole($this->makeRole('Receptionist'));
        $doctorUser = User::factory()->create();
        $this->doctor->staff()->update(['user_id' => $doctorUser->id]);
        $patientUser = User::factory()->create(['is_active' => true]);
        $patientUser->assignRole($this->makeRole('Patient'));
        $gender = $this->makeGenderOption();
        Patient::create([
            'user_id' => $patientUser->id,
            'patient_code' => 'PT-LOGIN-BOOKING',
            'full_name' => 'Patient Login Booking',
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $gender->id,
        ]);

        $response = $this->actingAs($patientUser)->postJson(route('profile.booking.store'), [
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Patient login test',
        ])->assertCreated();

        $appointment = Appointment::query()->where('appointment_code', $response->json('appointment_code'))->firstOrFail();
        foreach ([$admin, $receptionist] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$appointment->id.':staff-review')->count());
        }
        $this->assertSame(1, $doctorUser->notifications()->where('type', InAppAlert::class)->where('data->event_key', 'appointment:'.$appointment->id.':doctor-assigned')->count());
        $this->assertSame(0, $patientUser->notifications()->where('type', InAppAlert::class)->count());
    }

    public function test_patient_booking_requires_and_saves_missing_profile_identity_fields_for_future_bookings(): void
    {
        $patientUser = User::factory()->create(['is_active' => true]);
        $patientUser->assignRole($this->makeRole('Patient'));
        $patient = Patient::create([
            'user_id' => $patientUser->id,
            'patient_code' => 'PT-IDENTITY-BOOKING',
            'full_name' => 'Patient Identity Booking',
        ]);
        $gender = $this->makeGenderOption();
        $payload = [
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Profile data test',
        ];

        $this->actingAs($patientUser)
            ->postJson(route('profile.booking.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_of_birth', 'gender_option_id']);

        $this->assertDatabaseCount('appointments', 0);
        $this->assertNull($patient->fresh()->date_of_birth);
        $this->assertNull($patient->fresh()->gender_option_id);

        $this->postJson(route('profile.booking.store'), $payload + [
            'date_of_birth' => '1990-01-01',
            'gender_option_id' => $gender->id,
        ])->assertCreated();

        $this->assertSame('1990-01-01', $patient->fresh()->date_of_birth?->format('Y-m-d'));
        $this->assertSame($gender->id, $patient->fresh()->gender_option_id);
        $this->assertSame(1, Patient::where('user_id', $patientUser->id)->count());

        $this->postJson(route('profile.booking.store'), array_merge($payload, [
            'start_time' => '09:30:00',
            'end_time' => '10:00:00',
        ]))->assertCreated();

        $this->assertDatabaseCount('appointments', 2);
        $this->assertSame('1990-01-01', $patient->fresh()->date_of_birth?->format('Y-m-d'));
        $this->assertSame($gender->id, $patient->fresh()->gender_option_id);
    }

    public function test_new_patient_booking_creates_patient_without_user_account(): void
    {
        $user = $this->makeReceptionist();
        $beforeUsers = User::count();

        $this->actingAs($user)
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'new',
                'full_name' => 'New Booking Patient',
                'phone' => '0912345678',
                'email' => 'new.booking@example.test',
            ]))
            ->assertRedirect(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $patient = Patient::where('email', 'new.booking@example.test')->firstOrFail();

        $this->assertNull($patient->user_id);
        $this->assertSame($beforeUsers, User::count());
        $this->assertDatabaseHas('appointments', [
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'booking_channel' => 'receptionist',
        ]);
    }

    public function test_receptionist_booking_rejects_a_slot_blocked_in_doctor_schedule(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Blocked Schedule Patient');
        $schedule = DoctorSchedule::query()->where('doctor_profile_id', $this->doctor->id)->firstOrFail();
        DoctorScheduleBreak::create([
            'doctor_schedule_id' => $schedule->id,
            'break_start_time' => '09:00:00',
            'break_end_time' => '09:30:00',
            'label' => 'Doctor unavailable',
        ]);

        $this->actingAs($user)
            ->from(route('role.appointments.create', ['roleSlug' => 'receptionist']))
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_appointment_conflict_rolls_back_new_patient(): void
    {
        $user = $this->makeReceptionist();
        $existingPatient = $this->makePatient('Blocking Patient');

        Appointment::create([
            'appointment_code' => 'APT-BLOCK',
            'patient_id' => $existingPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $user->id,
        ]);

        $beforePatients = Patient::count();
        $beforeAppointments = Appointment::count();

        $this->actingAs($user)
            ->from(route('role.appointments.create', ['roleSlug' => 'receptionist']))
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'new',
                'full_name' => 'Must Roll Back',
                'phone' => '0999999999',
                'email' => 'rollback.booking@example.test',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors(['start_time']);

        $this->assertSame($beforePatients, Patient::count());
        $this->assertSame($beforeAppointments, Appointment::count());
        $this->assertDatabaseMissing('patients', ['email' => 'rollback.booking@example.test']);
    }

    public function test_past_slot_submission_is_rejected(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Past Slot Patient');

        $this->actingAs($user)
            ->from(route('role.appointments.create', ['roleSlug' => 'receptionist']))
            ->post(route('role.appointments.store', ['roleSlug' => 'receptionist']), $this->bookingPayload([
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
                'appointment_date' => '2026-12-09',
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'start_time' => 'The selected time slot is no longer available. Please select another slot.',
            ]);

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_appointment_index_lists_saved_appointments_and_links_to_create(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Listed Patient');

        Appointment::create([
            'appointment_code' => 'APT-LIST-001',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSee('Appointment Management')
            ->assertSee('APT-LIST-001')
            ->assertSee('Listed Patient')
            ->assertSee('Create Appointment');
    }

    public function test_appointment_search_matches_patient_phone_and_email(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Contact Search Patient');
        $patient->update(['phone' => '0912345678', 'email' => 'contact-search@example.test']);

        Appointment::create([
            'appointment_code' => 'APT-CONTACT-SEARCH',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?search=0912345678')
            ->assertOk()
            ->assertSee('APT-CONTACT-SEARCH')
            ->assertSee('Contact Search Patient');

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?search=contact-search@example.test')
            ->assertOk()
            ->assertSee('APT-CONTACT-SEARCH');
    }

    public function test_appointment_status_filter_uses_dynamic_status_key(): void
    {
        $user = $this->makeReceptionist();
        $pendingPatient = $this->makePatient('Pending Filter Patient');
        $confirmedPatient = $this->makePatient('Confirmed Filter Patient');

        Appointment::create([
            'appointment_code' => 'APT-PENDING-FILTER',
            'patient_id' => $pendingPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
        ]);

        Appointment::create([
            'appointment_code' => 'APT-CONFIRMED-FILTER',
            'patient_id' => $confirmedPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status_option_id' => $this->appointmentStatuses['confirmed']->id,
            'booking_channel' => 'receptionist',
        ]);

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?status=confirmed')
            ->assertOk()
            ->assertSee('APT-CONFIRMED-FILTER')
            ->assertDontSee('APT-PENDING-FILTER');
    }

    public function test_appointment_date_filter_scenarios(): void
    {
        $user = $this->makeReceptionist();

        foreach ([['APT-DATE-10', '2026-12-10'], ['APT-DATE-12', '2026-12-12'], ['APT-DATE-15', '2026-12-15']] as [$code, $date]) {
            $patient = $this->makePatient($code.' Patient');
            Appointment::create([
                'appointment_code' => $code,
                'patient_id' => $patient->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => $date,
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'status_option_id' => $this->appointmentStatuses['pending']->id,
                'booking_channel' => 'receptionist',
            ]);
        }

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertSee('APT-DATE-10')
            ->assertSee('APT-DATE-12')
            ->assertSee('APT-DATE-15');

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?date_from=2026-12-12')
            ->assertOk()
            ->assertSee('APT-DATE-12')
            ->assertDontSee('APT-DATE-10')
            ->assertDontSee('APT-DATE-15');

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?date_to=2026-12-12')
            ->assertOk()
            ->assertSee('APT-DATE-12')
            ->assertDontSee('APT-DATE-10')
            ->assertDontSee('APT-DATE-15');

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?date_from=2026-12-11&date_to=2026-12-15')
            ->assertOk()
            ->assertSee('APT-DATE-12')
            ->assertSee('APT-DATE-15')
            ->assertDontSee('APT-DATE-10');

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?date_from=2026-12-15&date_to=2026-12-10')
            ->assertSessionHasErrors(['date_from']);
    }

    public function test_appointment_combined_filters(): void
    {
        $user = $this->makeReceptionist();
        $matchPatient = $this->makePatient('Combined Match');
        $wrongStatusPatient = $this->makePatient('Combined Wrong Status');

        Appointment::create([
            'appointment_code' => 'APT-COMBINED-MATCH',
            'patient_id' => $matchPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-12',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['confirmed']->id,
            'booking_channel' => 'receptionist',
        ]);

        Appointment::create([
            'appointment_code' => 'APT-COMBINED-WRONG',
            'patient_id' => $wrongStatusPatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => '2026-12-12',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status_option_id' => $this->appointmentStatuses['pending']->id,
            'booking_channel' => 'receptionist',
        ]);

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?search=Combined&status=confirmed&date_from=2026-12-12&date_to=2026-12-12')
            ->assertOk()
            ->assertSee('APT-COMBINED-MATCH')
            ->assertDontSee('APT-COMBINED-WRONG');
    }

    public function test_appointment_pagination_preserves_active_filters(): void
    {
        $user = $this->makeReceptionist();

        for ($index = 1; $index <= 11; $index++) {
            $patient = $this->makePatient('Paginated Patient '.$index);
            Appointment::create([
                'appointment_code' => 'APT-PAGE-'.$index,
                'patient_id' => $patient->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
                'start_time' => '09:00:00',
                'end_time' => '09:30:00',
                'status_option_id' => $this->appointmentStatuses['pending']->id,
                'booking_channel' => 'receptionist',
            ]);
        }

        $response = $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?search=Paginated&status=pending&date_from=2026-12-14&date_to=2026-12-14');

        $response->assertOk()
            ->assertViewHas('appointments', function ($appointments): bool {
                $nextUrl = $appointments->nextPageUrl();

                return $nextUrl !== null
                    && str_contains($nextUrl, 'search=Paginated')
                    && str_contains($nextUrl, 'status=pending')
                    && str_contains($nextUrl, 'date_from=2026-12-14')
                    && str_contains($nextUrl, 'date_to=2026-12-14');
            });
    }

    public function test_rejected_filter_includes_patient_appointments_and_guest_requests_across_pages(): void
    {
        $user = $this->makeReceptionist();
        $patient = $this->makePatient('Rejected Registered Patient');
        $appointment = Appointment::create([
            'appointment_code' => 'APT-REJECTED-PATIENT',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status_option_id' => $this->appointmentStatuses['rejected']->id,
            'booking_channel' => 'receptionist',
        ]);

        for ($index = 1; $index <= 11; $index++) {
            GuestAppointmentPendingBooking::create([
                'idempotency_key' => hash('sha256', 'rejected-guest-idempotency-'.$index),
                'public_token_hash' => hash('sha256', 'rejected-guest-token-'.$index),
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
                'start_time' => sprintf('09:%02d:00', $index),
                'end_time' => sprintf('09:%02d:30', $index),
                'reason' => 'Rejected guest search match',
                'submitted_full_name' => 'Rejected Guest '.$index,
                'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
                'expires_at' => now()->addDay(),
                'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED,
            ]);
        }

        $baseUrl = route('role.appointments.index', ['roleSlug' => 'receptionist']);
        $firstPageResponse = $this->actingAs($user)
            ->get($baseUrl.'?search=Rejected&status=rejected&date_from='.self::DATE.'&date_to='.self::DATE)
            ->assertOk()
            ->assertSeeText('APT-REJECTED-PATIENT')
            ->assertSeeText('Rejected Registered Patient')
            ->assertSeeText('Rejected Guest 1')
            ->assertSeeText('Guest')
            ->assertViewHas('appointmentSummaryCounts', [
                'total_matching' => 12,
                'pending' => 0,
                'confirmed' => 0,
                'completed' => 0,
                'closed' => 12,
            ]);

        $firstPage = $firstPageResponse->viewData('appointments');
        $this->assertSame(12, $firstPage->total());
        $this->assertSame(10, $firstPage->count());
        $this->assertTrue($firstPage->getCollection()->contains(fn ($record) => $record->listing_type === 'patient'));
        $this->assertTrue($firstPage->getCollection()->contains(fn ($record) => $record->listing_type === 'guest'));

        $nextUrl = $firstPage->nextPageUrl();
        $this->assertNotNull($nextUrl);
        $this->assertStringContainsString('search=Rejected', $nextUrl);
        $this->assertStringContainsString('status=rejected', $nextUrl);
        $this->assertStringContainsString('date_from='.self::DATE, $nextUrl);
        $this->assertStringContainsString('date_to='.self::DATE, $nextUrl);

        $secondPage = $this->get($nextUrl)
            ->assertOk()
            ->viewData('appointments');
        $this->assertSame(2, $secondPage->count());
        $this->assertSame(['guest'], $secondPage->getCollection()->pluck('listing_type')->unique()->values()->all());
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'appointment_code' => 'APT-REJECTED-PATIENT']);
        $this->assertSame(11, GuestAppointmentPendingBooking::query()->where('review_status', 'rejected')->count());

        $adminRole = $this->makeRole('Hospital Admin', ['appointments.view']);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $this->actingAs($admin)
            ->get(route('role.appointments.index', ['roleSlug' => 'hospital-admin']).'?status=rejected&search=Rejected')
            ->assertOk()
            ->assertSeeText('APT-REJECTED-PATIENT')
            ->assertSeeText('Rejected Guest 1');
    }

    public function test_appointment_summary_counts_use_the_complete_filtered_set_on_every_page(): void
    {
        $user = $this->makeReceptionist();
        $matchingStatuses = [
            'pending', 'pending', 'pending', 'pending',
            'confirmed', 'confirmed', 'confirmed',
            'completed', 'completed',
            'rejected', 'cancelled', 'no_show',
        ];

        foreach ($matchingStatuses as $index => $status) {
            $patient = $this->makePatient('Summary Match Patient '.$index);
            Appointment::create([
                'appointment_code' => 'APT-SUMMARY-'.$index,
                'patient_id' => $patient->id,
                'doctor_profile_id' => $this->doctor->id,
                'appointment_date' => self::DATE,
                'start_time' => sprintf('%02d:%02d:00', 8 + intdiv($index, 60), $index % 60),
                'end_time' => sprintf('%02d:%02d:00', 8 + intdiv($index, 60), ($index % 60) + 1),
                'status_option_id' => $this->appointmentStatuses[$status]->id,
                'booking_channel' => 'receptionist',
            ]);
        }

        $outsidePatient = $this->makePatient('Outside Summary Search');
        Appointment::create([
            'appointment_code' => 'APT-SUMMARY-OUTSIDE',
            'patient_id' => $outsidePatient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses['confirmed']->id,
            'booking_channel' => 'receptionist',
        ]);

        $baseUrl = route('role.appointments.index', ['roleSlug' => 'receptionist']);
        $firstPage = $this->actingAs($user)
            ->get($baseUrl.'?search=Summary+Match')
            ->assertOk()
            ->assertViewHas('appointmentSummaryCounts', [
                'total_matching' => 12,
                'pending' => 4,
                'confirmed' => 3,
                'completed' => 2,
                'closed' => 3,
            ])
            ->viewData('appointments');

        $this->assertSame(10, $firstPage->count());

        $secondPageResponse = $this->get($baseUrl.'?search=Summary+Match&page=2')
            ->assertOk()
            ->assertViewHas('appointmentSummaryCounts', [
                'total_matching' => 12,
                'pending' => 4,
                'confirmed' => 3,
                'completed' => 2,
                'closed' => 3,
            ]);
        $this->assertSame(2, $secondPageResponse->viewData('appointments')->count());

        $this->get($baseUrl.'?search=Summary+Match&status=confirmed&page=2')
            ->assertOk()
            ->assertViewHas('appointmentSummaryCounts', [
                'total_matching' => 3,
                'pending' => 0,
                'confirmed' => 3,
                'completed' => 0,
                'closed' => 0,
            ])
            ->assertViewHas('appointments', fn ($appointments) => $appointments->total() === 3
                && $appointments->currentPage() === 2
                && $appointments->count() === 0);
    }

    public function test_appointment_empty_results_show_empty_state(): void
    {
        $user = $this->makeReceptionist();

        $this->actingAs($user)
            ->get(route('role.appointments.index', ['roleSlug' => 'receptionist']).'?search=NoSuchAppointment')
            ->assertOk()
            ->assertSeeText('No appointments found')
            ->assertSeeText('Create an appointment or adjust the filters');
    }

    private function makeReceptionist(): User
    {
        $role = $this->makeRole('Receptionist', [
            'appointments.create',
            'appointments.view',
            'patients.view',
            'patients.create',
        ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeGenderOption(): MasterDataItem
    {
        $category = MasterDataCategory::create([
            'key' => 'gender',
            'name' => 'Gender',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function makeRole(string $name, array $permissions = []): Role
    {
        $role = Role::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        return $role;
    }

    private function makePatient(string $name): Patient
    {
        return Patient::create([
            'user_id' => null,
            'patient_code' => 'PT-'.strtoupper(str()->random(8)),
            'full_name' => $name,
            'phone' => '0900000000',
            'email' => strtolower(str()->slug($name)).'@example.test',
        ]);
    }

    private function bookingPayload(array $overrides = []): array
    {
        return array_merge([
            'patient_mode' => 'existing',
            'department_id' => $this->department->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => self::DATE,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'reason' => 'Routine checkup',
        ], $overrides);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();

        parent::tearDown();
    }
}
