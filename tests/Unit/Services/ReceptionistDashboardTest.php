<?php

namespace Tests\Unit\Services;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use App\Services\ReceptionistDashboard;
use App\Services\VisitStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ReceptionistDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private MasterDataItem $activeStatus;

    private DoctorProfile $doctorOne;

    private DoctorProfile $doctorTwo;

    private Role $receptionistRole;

    private User $receptionist;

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

        config(['hospital.timezone' => 'Asia/Yangon']);

        // 2026-12-13 10:00:00 Asia/Yangon = 2026-12-13 03:30:00 UTC.
        $now = CarbonImmutable::create(2026, 12, 13, 10, 0, 0, 'Asia/Yangon');
        CarbonImmutable::setTestNow($now);
        LaravelCarbon::setTestNow(LaravelCarbon::instance($now));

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

        $this->department = Department::create([
            'department_code' => 'DEP-RECEPT-DASH',
            'name' => 'General Medicine',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->doctorOne = $this->makeDoctor('Doctor One', 'EMP-RECEPT-1', 'LIC-RECEPT-1');
        $this->doctorTwo = $this->makeDoctor('Doctor Two', 'EMP-RECEPT-2', 'LIC-RECEPT-2');

        $this->receptionistRole = Role::create([
            'name' => 'Receptionist',
            'guard_name' => 'web',
        ]);

        foreach ([
            'dashboard.view',
            'patients.view',
            'patients.create',
            'patients.update',
            'appointments.view',
            'appointments.create',
            'appointments.update',
            'appointments.cancel',
            'visits.view',
            'visits.create',
            'visits.update',
        ] as $permissionName) {
            $this->receptionistRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->receptionist = User::factory()->create();
        $this->receptionist->assignRole($this->receptionistRole);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        LaravelCarbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_provides_hospital_wide_appointment_status_and_check_in_counts(): void
    {
        $today = '2026-12-13';

        // 1 pending today
        $this->makeAppointment($this->doctorOne, $today, 'pending');

        // 1 confirmed awaiting check-in today
        $awaiting = $this->makeAppointment($this->doctorOne, $today, 'confirmed');

        // 1 confirmed checked-in today via checked_in_at + waiting visit
        $checkedInConfirmed = $this->makeAppointment($this->doctorTwo, $today, 'confirmed', now());
        $this->makeVisitForAppointment($checkedInConfirmed, VisitStatusResolver::WAITING_KEY, 1);

        // 1 confirmed with a visit row even if checked_in_at was not stamped directly
        $visitLinkedConfirmed = $this->makeAppointment($this->doctorOne, $today, 'confirmed');
        $this->makeVisitForAppointment($visitLinkedConfirmed, VisitStatusResolver::IN_CONSULTATION_KEY, 1);

        // 1 completed today (previously checked in)
        $completedCheckedIn = $this->makeAppointment($this->doctorTwo, $today, 'completed', now()->subHour());
        $this->makeVisitForAppointment($completedCheckedIn, VisitStatusResolver::COMPLETED_KEY, 2);

        // 1 cancelled, 1 no_show, and 1 expired appointment today
        $this->makeAppointment($this->doctorOne, $today, 'cancelled');
        $this->makeAppointment($this->doctorTwo, $today, 'no_show');
        $this->makeAppointment($this->doctorTwo, $today, 'expired');

        // Appointments outside today must not affect today's summary or check-in counts
        $this->makeAppointment($this->doctorOne, '2026-12-12', 'confirmed');
        $tomorrowConfirmed = $this->makeAppointment($this->doctorOne, '2026-12-14', 'confirmed');

        $data = app(ReceptionistDashboard::class)->getDashboardData($this->receptionist);

        $this->assertSame('2026-12-13', $data['today']);
        $this->assertSame('Asia/Yangon', $data['timezone']);
        $this->assertSame([
            'total' => 8,
            'pending' => 1,
            'confirmed' => 3,
            'completed' => 1,
            'cancelled' => 1,
            'no_show' => 1,
            'expired' => 1,
            'rejected' => 0,
        ], $data['todayAppointmentSummary']);
        $this->assertSame(1, $data['awaitingCheckInCount']);
        $this->assertSame(3, $data['checkedInCount']);
        $this->assertCount(8, $data['todayAppointments']);
        $this->assertTrue($data['todayAppointments']->contains('id', $awaiting->id));
        $this->assertSame([$tomorrowConfirmed->id], $data['upcomingAppointments']->pluck('id')->all());
        $this->assertSame(1, $data['upcomingAppointmentsCount']);
    }

    public function test_dashboard_provides_today_waiting_and_in_consultation_visits_across_doctors(): void
    {
        $today = '2026-12-13';

        $waitingFirst = $this->makeVisitForAppointment(
            $this->makeAppointment($this->doctorOne, $today, 'confirmed', now()->subMinutes(20)),
            VisitStatusResolver::WAITING_KEY,
            1,
            now()->subMinutes(20)
        );

        $waitingSecond = $this->makeVisitForAppointment(
            $this->makeAppointment($this->doctorTwo, $today, 'confirmed', now()->subMinutes(10)),
            VisitStatusResolver::WAITING_KEY,
            1,
            now()->subMinutes(10)
        );

        $inConsultation = $this->makeVisitForAppointment(
            $this->makeAppointment($this->doctorTwo, $today, 'confirmed', now()->subMinutes(30)),
            VisitStatusResolver::IN_CONSULTATION_KEY,
            2,
            now()->subMinutes(30)
        );

        // Completed, cancelled, and non-today visits must be excluded
        $this->makeVisitForAppointment(
            $this->makeAppointment($this->doctorOne, $today, 'completed', now()->subHour()),
            VisitStatusResolver::COMPLETED_KEY,
            2,
            now()->subHour()
        );
        $this->makeVisitForAppointment(
            $this->makeAppointment($this->doctorOne, $today, 'cancelled'),
            VisitStatusResolver::CANCELLED_KEY,
            3,
            now()->subMinutes(40)
        );
        $this->makeVisitForAppointment(
            $this->makeAppointment($this->doctorOne, '2026-12-12', 'confirmed', now()->subDay()),
            VisitStatusResolver::WAITING_KEY,
            1,
            now()->subDay()
        );

        $data = app(ReceptionistDashboard::class)->getDashboardData($this->receptionist);

        $this->assertSame([$waitingFirst->id, $waitingSecond->id], $data['todayWaitingVisits']->pluck('id')->all());
        $this->assertSame([$inConsultation->id], $data['todayInConsultationVisits']->pluck('id')->all());
        $this->assertSame(2, $data['waitingCount']);
        $this->assertSame(1, $data['inConsultationCount']);
        $this->assertSame(['waiting' => 2, 'in_consultation' => 1], $data['visitCounts']);

        $loadedVisit = $data['todayWaitingVisits']->first();
        $this->assertTrue($loadedVisit->relationLoaded('patient'));
        $this->assertTrue($loadedVisit->relationLoaded('doctorProfile'));
        $this->assertTrue($loadedVisit->doctorProfile->relationLoaded('staff'));
        $this->assertTrue($loadedVisit->doctorProfile->staff->relationLoaded('department'));
        $this->assertTrue($loadedVisit->relationLoaded('appointment'));
        $this->assertTrue($loadedVisit->relationLoaded('statusOption'));
    }

    public function test_dashboard_reuses_pending_guest_booking_review_criteria_for_count_and_preview(): void
    {
        $validPendingIds = [];

        // Create 6 valid pending guest bookings; preview should return newest 5 by otp_verified_at, total 6.
        for ($i = 1; $i <= 6; $i++) {
            $pending = $this->makeGuestPendingBooking([
                'submitted_full_name' => "Valid Guest {$i}",
                'otp_verified_at' => now()->subMinutes(20 - $i),
            ]);
            $validPendingIds[] = $pending->id;
        }

        // Excluded: OTP not verified
        $this->makeGuestPendingBooking([
            'submitted_full_name' => 'Unverified Guest',
            'otp_verified_at' => null,
        ]);

        // Excluded: manual_review
        $this->makeGuestPendingBooking([
            'submitted_full_name' => 'Manual Review Guest',
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_MANUAL_REVIEW,
            'manual_verification_required' => true,
        ]);

        // Excluded: expired review window
        $this->makeGuestPendingBooking([
            'submitted_full_name' => 'Expired Review Guest',
            'review_expires_at' => now()->subMinute(),
        ]);

        // Excluded: already rejected
        $this->makeGuestPendingBooking([
            'submitted_full_name' => 'Rejected Guest',
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_REJECTED,
        ]);

        // Excluded: already approved / consumed
        $linkedAppointment = $this->makeAppointment($this->doctorOne, '2026-12-14', 'confirmed');
        $this->makeGuestPendingBooking([
            'submitted_full_name' => 'Approved Guest',
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_APPROVED,
            'appointment_id' => $linkedAppointment->id,
            'consumed_at' => now(),
        ]);

        $data = app(ReceptionistDashboard::class)->getDashboardData($this->receptionist);

        $this->assertSame(6, $data['pendingGuestBookingCount']);
        $this->assertCount(5, $data['pendingGuestBookings']);
        $this->assertSame(
            array_reverse(array_slice($validPendingIds, 1)),
            $data['pendingGuestBookings']->pluck('id')->all()
        );
        $this->assertTrue($data['pendingGuestBookings']->first()->doctorProfile->staff->relationLoaded('user'));
    }

    public function test_dashboard_provides_seven_day_appointment_trend_and_recent_patients(): void
    {
        // Day 0 (today: 2026-12-13) -> 2 appointments
        $this->makeAppointment($this->doctorOne, '2026-12-13', 'pending');
        $this->makeAppointment($this->doctorTwo, '2026-12-13', 'confirmed');

        // Day 2 (2026-12-15) -> 1 appointment
        $this->makeAppointment($this->doctorOne, '2026-12-15', 'confirmed');

        // Day 6 (2026-12-19, last day in 7-day range) -> 3 appointments
        $this->makeAppointment($this->doctorOne, '2026-12-19', 'pending');
        $this->makeAppointment($this->doctorOne, '2026-12-19', 'confirmed');
        $this->makeAppointment($this->doctorTwo, '2026-12-19', 'confirmed');

        // Outside 7-day window (yesterday & day 7) -> excluded
        $this->makeAppointment($this->doctorOne, '2026-12-12', 'confirmed');
        $this->makeAppointment($this->doctorOne, '2026-12-20', 'confirmed');

        // Notice 7 appointments above each create a patient -> let's assert counts relative to created patients.
        $extraPatient = Patient::create([
            'patient_code' => 'PT-NEWEST',
            'full_name' => 'Newest Patient',
        ]);
        $extraPatient->forceFill(['created_at' => now()->addSecond()])->save();

        $data = app(ReceptionistDashboard::class)->getDashboardData($this->receptionist);

        $trend = $data['appointmentTrend'];
        $this->assertCount(7, $trend);
        $this->assertSame('2026-12-13', $trend->first()->date);
        $this->assertSame('2026-12-19', $trend->last()->date);
        $this->assertSame([2, 0, 1, 0, 0, 0, 3], $trend->pluck('total')->all());

        $this->assertSame(9, $data['totalPatients']);
        $this->assertSame(9, $data['todayRegisteredPatientsCount']);
        $this->assertCount(6, $data['recentPatients']);
        $this->assertSame($extraPatient->id, $data['recentPatients']->first()->id);
    }

    public function test_dashboard_uses_configured_hospital_timezone_across_utc_midnight(): void
    {
        // 2026-12-13 20:00:00 UTC is 2026-12-14 02:30:00 in Asia/Yangon (+06:30).
        $utcTime = CarbonImmutable::create(2026, 12, 13, 20, 0, 0, 'UTC');
        CarbonImmutable::setTestNow($utcTime);
        LaravelCarbon::setTestNow(LaravelCarbon::instance($utcTime));

        // Appointment on 2026-12-14 (today in Asia/Yangon, tomorrow in UTC)
        $this->makeAppointment($this->doctorOne, '2026-12-14', 'confirmed');
        // Appointment on 2026-12-13 (yesterday in Asia/Yangon, today in UTC)
        $this->makeAppointment($this->doctorOne, '2026-12-13', 'pending');

        // Patient registered at 2026-12-13 17:00:00 UTC = 2026-12-13 23:30:00 Asia/Yangon (yesterday in hospital tz)
        $yesterdayPatient = Patient::create([
            'patient_code' => 'PT-YESTERDAY-MMT',
            'full_name' => 'Yesterday Yangon Patient',
        ]);
        $yesterdayPatient->forceFill([
            'created_at' => CarbonImmutable::create(2026, 12, 13, 17, 0, 0, 'UTC'),
        ])->save();

        // Patient registered at 2026-12-13 18:00:00 UTC = 2026-12-14 00:30:00 Asia/Yangon (today in hospital tz)
        $todayPatient = Patient::create([
            'patient_code' => 'PT-TODAY-MMT',
            'full_name' => 'Today Yangon Patient',
        ]);
        $todayPatient->forceFill([
            'created_at' => CarbonImmutable::create(2026, 12, 13, 18, 0, 0, 'UTC'),
        ])->save();

        $data = app(ReceptionistDashboard::class)->getDashboardData($this->receptionist);

        $this->assertSame('2026-12-14', $data['today']);
        $this->assertSame(1, $data['todayAppointmentSummary']['total']);
        $this->assertSame(1, $data['todayAppointmentSummary']['confirmed']);
        $this->assertSame(0, $data['todayAppointmentSummary']['pending']);
        $this->assertSame(1, $data['awaitingCheckInCount']);
        $this->assertSame('2026-12-14', $data['appointmentTrend']->first()->date);
        // 2 patients created by makeAppointment + 1 todayPatient (all created at 2026-12-13 20:00 UTC or 18:00 UTC) vs 1 yesterdayPatient
        $this->assertSame(4, $data['totalPatients']);
        $this->assertSame(3, $data['todayRegisteredPatientsCount']);
    }

    public function test_dashboard_respects_effective_permissions_and_unauthenticated_state(): void
    {
        $today = '2026-12-13';

        $appointment = $this->makeAppointment($this->doctorOne, $today, 'confirmed', now());
        $this->makeVisitForAppointment($appointment, VisitStatusResolver::WAITING_KEY, 1);
        $this->makeGuestPendingBooking(['submitted_full_name' => 'Queued Guest']);

        $service = app(ReceptionistDashboard::class);

        // Unauthenticated
        Auth::logout();
        $unauthenticated = $service->getDashboardData();
        $this->assertSame(0, $unauthenticated['todayAppointmentSummary']['total']);
        $this->assertSame(0, $unauthenticated['waitingCount']);
        $this->assertSame(0, $unauthenticated['pendingGuestBookingCount']);
        $this->assertSame(0, $unauthenticated['totalPatients']);
        $this->assertTrue($unauthenticated['appointmentTrend']->isEmpty());
        $this->assertTrue($unauthenticated['recentPatients']->isEmpty());

        // User with patients.view only
        $patientsOnlyRole = Role::create(['name' => 'Patients Viewer', 'guard_name' => 'web']);
        $patientsOnlyRole->givePermissionTo('patients.view');
        $patientsOnlyUser = User::factory()->create();
        $patientsOnlyUser->assignRole($patientsOnlyRole);

        $patientsOnlyData = $service->getDashboardData($patientsOnlyUser);
        $this->assertTrue($patientsOnlyData['permissions']['patients_view']);
        $this->assertFalse($patientsOnlyData['permissions']['appointments_view']);
        $this->assertFalse($patientsOnlyData['permissions']['visits_view']);
        $this->assertSame(1, $patientsOnlyData['totalPatients']);
        $this->assertCount(1, $patientsOnlyData['recentPatients']);
        $this->assertSame(0, $patientsOnlyData['todayAppointmentSummary']['total']);
        $this->assertSame(0, $patientsOnlyData['awaitingCheckInCount']);
        $this->assertSame(0, $patientsOnlyData['checkedInCount']);
        $this->assertSame(0, $patientsOnlyData['pendingGuestBookingCount']);
        $this->assertTrue($patientsOnlyData['appointmentTrend']->isEmpty());
        $this->assertTrue($patientsOnlyData['todayWaitingVisits']->isEmpty());

        // User with visits.view only
        $visitsOnlyRole = Role::create(['name' => 'Visits Viewer', 'guard_name' => 'web']);
        $visitsOnlyRole->givePermissionTo('visits.view');
        $visitsOnlyUser = User::factory()->create();
        $visitsOnlyUser->assignRole($visitsOnlyRole);

        $visitsOnlyData = $service->getDashboardData($visitsOnlyUser);
        $this->assertTrue($visitsOnlyData['permissions']['visits_view']);
        $this->assertFalse($visitsOnlyData['permissions']['appointments_view']);
        $this->assertFalse($visitsOnlyData['permissions']['patients_view']);
        $this->assertSame(1, $visitsOnlyData['waitingCount']);
        $this->assertCount(1, $visitsOnlyData['todayWaitingVisits']);
        $this->assertFalse($visitsOnlyData['todayWaitingVisits']->first()->relationLoaded('appointment'));
        $this->assertSame(0, $visitsOnlyData['todayAppointmentSummary']['total']);
        $this->assertSame(0, $visitsOnlyData['totalPatients']);
        $this->assertTrue($visitsOnlyData['recentPatients']->isEmpty());

        // User with appointments.view only
        $appointmentsOnlyRole = Role::create(['name' => 'Appointments Viewer', 'guard_name' => 'web']);
        $appointmentsOnlyRole->givePermissionTo('appointments.view');
        $appointmentsOnlyUser = User::factory()->create();
        $appointmentsOnlyUser->assignRole($appointmentsOnlyRole);

        $appointmentsOnlyData = $service->getDashboardData($appointmentsOnlyUser);
        $this->assertTrue($appointmentsOnlyData['permissions']['appointments_view']);
        $this->assertFalse($appointmentsOnlyData['permissions']['visits_view']);
        $this->assertSame(1, $appointmentsOnlyData['todayAppointmentSummary']['total']);
        $this->assertSame(1, $appointmentsOnlyData['checkedInCount']);
        $this->assertSame(1, $appointmentsOnlyData['pendingGuestBookingCount']);
        $this->assertCount(7, $appointmentsOnlyData['appointmentTrend']);
        $this->assertSame(0, $appointmentsOnlyData['waitingCount']);
        $this->assertTrue($appointmentsOnlyData['todayWaitingVisits']->isEmpty());
        $this->assertSame(0, $appointmentsOnlyData['totalPatients']);

        // getData() alias and Auth::user() fallback match getDashboardData($user)
        Auth::login($this->receptionist);
        $this->assertSame(
            $service->getDashboardData($this->receptionist)['todayAppointmentSummary'],
            $service->getData()['todayAppointmentSummary']
        );
    }

    public function test_dashboard_handles_doctors_without_user_accounts(): void
    {
        $staffOnly = Staff::create([
            'user_id' => null,
            'full_name' => 'Visiting Specialist',
            'employee_code' => 'EMP-RECEPT-NOUSER',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $doctorWithoutUser = DoctorProfile::create([
            'staff_id' => $staffOnly->id,
            'license_number' => 'LIC-RECEPT-NOUSER',
            'consultation_fee' => 150,
        ]);

        $appointment = $this->makeAppointment($doctorWithoutUser, '2026-12-13', 'confirmed', now());
        $visit = $this->makeVisitForAppointment($appointment, VisitStatusResolver::WAITING_KEY, 1);

        $data = app(ReceptionistDashboard::class)->getDashboardData($this->receptionist);

        $this->assertSame('Visiting Specialist', $data['todayAppointments']->firstWhere('id', $appointment->id)->doctorProfile->staff->name);
        $this->assertSame('Visiting Specialist', $data['todayWaitingVisits']->firstWhere('id', $visit->id)->doctorProfile->staff->name);
    }

    private function makeDoctor(string $fullName, string $employeeCode, string $licenseNumber): DoctorProfile
    {
        $user = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $fullName,
            'employee_code' => $employeeCode,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $licenseNumber,
            'consultation_fee' => 100,
        ]);
    }

    private function makeAppointment(
        DoctorProfile $doctor,
        string $appointmentDate,
        string $statusKey,
        mixed $checkedInAt = null,
    ): Appointment {
        $patient = Patient::create([
            'patient_code' => 'PT-RECEPT-'.str()->random(8),
            'full_name' => 'Patient '.str()->random(5),
        ]);

        return Appointment::create([
            'appointment_code' => 'APT-RECEPT-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $appointmentDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => $this->appointmentStatuses[$statusKey]->id,
            'checked_in_at' => $checkedInAt,
            'booking_channel' => 'receptionist',
            'created_by' => $this->receptionist->id,
        ]);
    }

    private function makeVisitForAppointment(
        Appointment $appointment,
        string $visitStatusKey,
        int $queueNumber,
        mixed $checkedInAt = null,
    ): PatientVisit {
        return PatientVisit::create([
            'visit_code' => 'VIS-RECEPT-'.str()->random(10),
            'patient_id' => $appointment->patient_id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $appointment->doctor_profile_id,
            'visit_date' => $appointment->appointment_date->toDateString(),
            'queue_number' => $queueNumber,
            'status_option_id' => $this->visitStatuses[$visitStatusKey]->id,
            'checked_in_at' => $checkedInAt ?? now(),
            'created_by' => $this->receptionist->id,
        ]);
    }

    private function makeGuestPendingBooking(array $overrides = []): GuestAppointmentPendingBooking
    {
        return GuestAppointmentPendingBooking::create(array_merge([
            'idempotency_key' => bin2hex(random_bytes(32)),
            'public_token_hash' => bin2hex(random_bytes(32)),
            'doctor_profile_id' => $this->doctorOne->id,
            'appointment_date' => '2026-12-14',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'reason' => 'Guest checkup',
            'submitted_full_name' => 'Guest Patient',
            'submitted_phone_encrypted' => null,
            'submitted_email_encrypted' => null,
            'normalized_phone_hmac' => null,
            'normalized_email_hmac' => null,
            'match_status' => GuestAppointmentPendingBooking::MATCH_STATUS_NONE,
            'manual_verification_required' => false,
            'otp_verified_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'review_status' => GuestAppointmentPendingBooking::REVIEW_STATUS_PENDING,
            'review_expires_at' => now()->addDays(30),
        ], $overrides));
    }
}
