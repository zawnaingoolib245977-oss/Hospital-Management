<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use App\Services\Appointment\AppointmentExpirationService;
use App\Services\Appointment\AppointmentSlotConflictChecker;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AppointmentExpirationTest extends TestCase
{
    use RefreshDatabase;

    private DoctorProfile $doctor;

    private Patient $patient;

    /** @var array<string, MasterDataItem> */
    private array $statuses = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['hospital.timezone' => 'Asia/Yangon']);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-18 10:00:00', 'Asia/Yangon'));

        $statusCategory = MasterDataCategory::create([
            'key' => 'status', 'name' => 'Status', 'sort_order' => 1, 'is_active' => true,
        ]);
        $active = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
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
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }

        $department = Department::create([
            'department_code' => 'DEP-EXPIRATION', 'name' => 'Expiration Test', 'status_option_id' => $active->id,
        ]);
        $staff = Staff::create([
            'full_name' => 'Expiration Doctor', 'employee_code' => 'EMP-EXPIRATION',
            'department_id' => $department->id, 'employment_status_option_id' => $active->id,
        ]);
        $this->doctor = DoctorProfile::create([
            'staff_id' => $staff->id, 'license_number' => 'LIC-EXPIRATION', 'consultation_fee' => 100,
        ]);
        $this->patient = Patient::create([
            'patient_code' => 'PT-EXPIRATION', 'full_name' => 'Expiration Patient',
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_scheduler_expires_pending_appointments_by_either_cutoff_once_across_booking_channels(): void
    {
        $requestDeadline = $this->appointment('pending', 'patient', '2026-12-19', '11:00:00', '2026-12-17 10:00:00');
        $scheduledEnd = $this->appointment('pending', 'guest', '2026-12-18', '09:59:59', '2026-12-18 09:00:00', '09:00:00');
        $stillPending = $this->appointment('pending', 'receptionist', '2026-12-19', '11:00:00', '2026-12-18 09:00:00');
        $confirmed = $this->appointment('confirmed', 'receptionist', '2026-12-18', '09:00:00', '2026-12-16 09:00:00');
        $cancelled = $this->appointment('cancelled', 'receptionist', '2026-12-18', '09:00:00', '2026-12-16 09:00:00');
        $completed = $this->appointment('completed', 'receptionist', '2026-12-18', '09:00:00', '2026-12-16 09:00:00');
        $noShow = $this->appointment('no_show', 'receptionist', '2026-12-18', '09:00:00', '2026-12-16 09:00:00');
        $alreadyExpired = $this->appointment('expired', 'receptionist', '2026-12-18', '09:00:00', '2026-12-16 09:00:00');

        $this->artisan('appointments:expire-pending')
            ->expectsOutput('Expired 2 pending appointment(s).')
            ->assertExitCode(0);

        $this->assertSame('expired', $requestDeadline->fresh()->statusOption->key);
        $this->assertSame('expired', $scheduledEnd->fresh()->statusOption->key);
        $this->assertSame('pending', $stillPending->fresh()->statusOption->key);
        $this->assertSame('confirmed', $confirmed->fresh()->statusOption->key);
        $this->assertSame('cancelled', $cancelled->fresh()->statusOption->key);
        $this->assertSame('completed', $completed->fresh()->statusOption->key);
        $this->assertSame('no_show', $noShow->fresh()->statusOption->key);
        $this->assertSame('expired', $alreadyExpired->fresh()->statusOption->key);
        $this->assertSame(1, AppointmentStatusHistory::query()->where('appointment_id', $requestDeadline->id)->where('action', 'expired')->count());
        $this->assertSame(1, AppointmentStatusHistory::query()->where('appointment_id', $scheduledEnd->id)->where('action', 'expired')->count());

        $this->artisan('appointments:expire-pending')
            ->expectsOutput('Expired 0 pending appointment(s).')
            ->assertExitCode(0);
    }

    public function test_overdue_pending_appointment_does_not_block_availability_before_scheduler(): void
    {
        $this->appointment('pending', 'patient', '2026-12-19', '10:30:00', '2026-12-17 09:59:59');

        $result = app(AppointmentSlotConflictChecker::class)->check(
            $this->doctor,
            CarbonImmutable::parse('2026-12-19', 'Asia/Yangon'),
            '10:00:00',
            '10:30:00',
            null,
        );

        $this->assertFalse($result->hasConflict);
    }

    public function test_overdue_pending_cannot_be_confirmed_and_is_expired_during_the_attempt(): void
    {
        $appointment = $this->appointment('pending', 'receptionist', '2026-12-19', '11:00:00', '2026-12-17 10:00:00');
        $role = Role::create(['name' => 'Receptionist', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate([
            'name' => 'appointments.update', 'guard_name' => 'web',
        ]));
        $actor = User::factory()->create();
        $actor->assignRole($role);

        $this->actingAs($actor)
            ->patch(route('role.appointments.confirm', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
                'appointment' => $appointment->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error', 'This pending appointment has expired and cannot be confirmed.');

        $this->assertSame('expired', $appointment->fresh()->statusOption->key);
        $this->assertSame('expired', $appointment->statusHistories()->latest('id')->firstOrFail()->action);
    }

    private function appointment(
        string $status,
        string $channel,
        string $date,
        string $endTime,
        string $createdAt,
        string $startTime = '10:00:00',
    ): Appointment {
        static $sequence = 0;
        $sequence++;

        $appointment = Appointment::create([
            'appointment_code' => 'APT-EXP-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'patient_id' => $this->patient->id,
            'doctor_profile_id' => $this->doctor->id,
            'appointment_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status_option_id' => $this->statuses[$status]->id,
            'booking_channel' => $channel,
        ]);
        $appointment->forceFill(['created_at' => CarbonImmutable::parse($createdAt, 'Asia/Yangon')])->save();

        return $appointment->fresh();
    }
}
