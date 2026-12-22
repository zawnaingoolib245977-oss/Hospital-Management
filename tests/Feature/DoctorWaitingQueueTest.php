<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use App\Services\VisitStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DoctorWaitingQueueTest extends TestCase
{
    use RefreshDatabase;

    private const DOCTOR_ROLE_NAME = 'Queue Doctor';

    private const DOCTOR_SLUG = 'queue-doctor';

    private const RECEPTIONIST_ROLE_NAME = 'Queue Receptionist';

    private const RECEPTIONIST_SLUG = 'queue-receptionist';

    private User $doctorUser;

    private DoctorProfile $doctor;

    private User $otherDoctorUser;

    private DoctorProfile $otherDoctor;

    private User $receptionist;

    /** @var array<string, MasterDataItem> */
    private array $appointmentStatuses = [];

    private MasterDataItem $waitingStatus;

    private MasterDataItem $completedVisitStatus;

    private string $today;

    private string $yesterday;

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

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
            $status = MasterDataItem::create([
                'master_data_category_id' => $visitCategory->id,
                'key' => $key,
                'value' => ucfirst(str_replace('_', ' ', $key)),
                'label' => ucfirst(str_replace('_', ' ', $key)),
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);

            if ($key === VisitStatusResolver::WAITING_KEY) {
                $this->waitingStatus = $status;
            } elseif ($key === VisitStatusResolver::COMPLETED_KEY) {
                $this->completedVisitStatus = $status;
            }
        }

        $department = Department::create([
            'department_code' => 'DEP-QUEUE-FEATURE',
            'name' => 'Queue Feature Department',
            'status_option_id' => $activeStatus->id,
        ]);

        $this->doctorUser = User::factory()->create();
        $this->doctor = $this->makeDoctor(
            $this->doctorUser,
            $department,
            $activeStatus,
            'EMP-QUEUE-DOCTOR',
            'LIC-QUEUE-DOCTOR',
        );

        $this->otherDoctorUser = User::factory()->create();
        $this->otherDoctor = $this->makeDoctor(
            $this->otherDoctorUser,
            $department,
            $activeStatus,
            'EMP-QUEUE-OTHER-DOCTOR',
            'LIC-QUEUE-OTHER-DOCTOR',
        );

        $doctorRole = Role::firstOrCreate([
            'name' => self::DOCTOR_ROLE_NAME,
            'guard_name' => 'web',
        ]);
        foreach (['appointments.view', 'visits.view'] as $permissionName) {
            $doctorRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->doctorUser->assignRole($doctorRole);
        $this->otherDoctorUser->assignRole($doctorRole);

        $receptionistRole = Role::firstOrCreate([
            'name' => self::RECEPTIONIST_ROLE_NAME,
            'guard_name' => 'web',
        ]);
        $receptionistRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'appointments.view',
            'guard_name' => 'web',
        ]));

        $this->receptionist = User::factory()->create();
        $this->receptionist->assignRole($receptionistRole);

        $timezone = (string) config('hospital.timezone', 'Asia/Yangon');
        $this->today = CarbonImmutable::now($timezone)->toDateString();
        $this->yesterday = CarbonImmutable::now($timezone)->subDay()->toDateString();
    }

    public function test_doctor_sees_only_their_own_waiting_visits_today(): void
    {
        $ownVisit = $this->makeVisit($this->doctor, $this->waitingStatus, 1, $this->today);
        $otherVisit = $this->makeVisit($this->otherDoctor, $this->waitingStatus, 1, $this->today);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertSeeText('Waiting Queue')
            ->assertViewHas('doctorWaitingQueue', function (Collection $queue) use ($ownVisit, $otherVisit): bool {
                $visit = $queue->first();

                return $queue->pluck('id')->all() === [$ownVisit->id]
                    && ! $queue->contains('id', $otherVisit->id)
                    && $visit->relationLoaded('patient')
                    && $visit->relationLoaded('appointment');
            });
    }

    public function test_another_doctors_waiting_visits_are_excluded(): void
    {
        $ownVisit = $this->makeVisit($this->doctor, $this->waitingStatus, 1, $this->today);
        $this->makeVisit($this->otherDoctor, $this->waitingStatus, 1, $this->today);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertViewHas('doctorWaitingQueue', function (Collection $queue) use ($ownVisit): bool {
                return $queue->pluck('id')->all() === [$ownVisit->id];
            });
    }

    public function test_non_waiting_visits_are_excluded(): void
    {
        $waitingVisit = $this->makeVisit($this->doctor, $this->waitingStatus, 1, $this->today);
        $completedVisit = $this->makeVisit($this->doctor, $this->completedVisitStatus, 2, $this->today);
        $yesterdayVisit = $this->makeVisit($this->doctor, $this->waitingStatus, 3, $this->yesterday);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertViewHas('doctorWaitingQueue', function (Collection $queue) use (
                $waitingVisit,
                $completedVisit,
                $yesterdayVisit
            ): bool {
                return $queue->pluck('id')->all() === [$waitingVisit->id]
                    && ! $queue->contains('id', $completedVisit->id)
                    && ! $queue->contains('id', $yesterdayVisit->id);
            });
    }

    public function test_cancelled_expired_and_no_show_appointments_are_excluded_from_active_waiting_queues(): void
    {
        $activeVisit = $this->makeVisit($this->doctor, $this->waitingStatus, 1, $this->today);
        $noShowVisit = $this->makeVisit(
            $this->doctor,
            $this->waitingStatus,
            2,
            $this->today,
            $this->appointmentStatuses['no_show'],
        );
        $expiredVisit = $this->makeVisit(
            $this->doctor,
            $this->waitingStatus,
            3,
            $this->today,
            $this->appointmentStatuses['expired'],
        );
        $cancelledVisit = $this->makeVisit(
            $this->doctor,
            $this->waitingStatus,
            4,
            $this->today,
            $this->appointmentStatuses['cancelled'],
        );
        $uncheckedInVisit = $this->makeVisit($this->doctor, $this->waitingStatus, 5, $this->today);
        $uncheckedInVisit->update(['checked_in_at' => null]);

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertViewHas('doctorWaitingQueue', fn (Collection $queue): bool => $queue->modelKeys() === [$activeVisit->id]);

        $this->get(route('role.patient-visits.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertSeeText($activeVisit->patient->full_name)
            ->assertDontSeeText($noShowVisit->patient->full_name)
            ->assertDontSeeText($expiredVisit->patient->full_name)
            ->assertDontSeeText($cancelledVisit->patient->full_name)
            ->assertDontSeeText($uncheckedInVisit->patient->full_name)
            ->assertViewHas('patientqueues', fn ($queue): bool => $queue->getCollection()->modelKeys() === [$activeVisit->id])
            ->assertViewHas('queueSummary', fn (array $summary): bool => $summary['total'] === 1 && $summary['waiting'] === 1);
    }

    public function test_queue_orders_appointments_by_time_then_walk_ins_by_check_in_time_across_views(): void
    {
        $lateArrivalEarlyAppointment = $this->makeVisit($this->doctor, $this->waitingStatus, 1, $this->today);
        $earlyArrivalLateAppointment = $this->makeVisit($this->doctor, $this->waitingStatus, 2, $this->today);
        $middleAppointment = $this->makeVisit($this->doctor, $this->waitingStatus, 3, $this->today);
        $lateArrivalEarlyAppointment->appointment->update(['start_time' => '09:00:00']);
        $earlyArrivalLateAppointment->appointment->update(['start_time' => '11:00:00']);
        $middleAppointment->appointment->update(['start_time' => '10:00:00']);
        $lateArrivalEarlyAppointment->update(['checked_in_at' => $this->today.' 11:30:00']);
        $earlyArrivalLateAppointment->update(['checked_in_at' => $this->today.' 08:00:00']);
        $middleAppointment->update(['checked_in_at' => $this->today.' 07:00:00']);

        $lateWalkIn = $this->makeWalkInVisit(5, $this->today, $this->today.' 12:00:00');
        $earlyWalkIn = $this->makeWalkInVisit(4, $this->today, $this->today.' 07:30:00');

        $expectedIds = [
            $lateArrivalEarlyAppointment->id,
            $middleAppointment->id,
            $earlyArrivalLateAppointment->id,
            $earlyWalkIn->id,
            $lateWalkIn->id,
        ];

        $this->actingAs($this->doctorUser)
            ->get(route('role.appointments.index', ['roleSlug' => self::DOCTOR_SLUG]))
            ->assertOk()
            ->assertViewHas('doctorWaitingQueue', fn (Collection $queue): bool => $queue->modelKeys() === $expectedIds);

        $this->actingAs($this->doctorUser)
            ->get(route('role.patient-visits.index', ['roleSlug' => self::DOCTOR_SLUG, 'status' => 'waiting']))
            ->assertOk()
            ->assertViewHas('patientqueues', fn ($queue): bool => $queue->getCollection()->modelKeys() === $expectedIds);

        $receptionistRole = Role::firstOrCreate(['name' => 'Receptionist', 'guard_name' => 'web']);
        $receptionistRole->givePermissionTo([
            Permission::firstOrCreate(['name' => 'visits.view', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'appointments.view', 'guard_name' => 'web']),
        ]);
        $receptionist = User::factory()->create();
        $receptionist->assignRole($receptionistRole);

        $this->actingAs($receptionist)
            ->get(route('role.dashboard', ['roleSlug' => 'receptionist']))
            ->assertOk()
            ->assertViewHas('receptionistDashboard', fn (array $dashboard): bool =>
                $dashboard['todayWaitingVisits']->modelKeys() === $expectedIds
            );
    }

    public function test_other_roles_keep_the_existing_appointment_screen_without_a_queue(): void
    {
        $visit = $this->makeVisit($this->doctor, $this->waitingStatus, 1, $this->today);

        $this->actingAs($this->receptionist)
            ->get(route('role.appointments.index', ['roleSlug' => self::RECEPTIONIST_SLUG]))
            ->assertOk()
            ->assertDontSeeText('Waiting Queue')
            ->assertSeeText($visit->appointment->appointment_code)
            ->assertViewHas('doctorWaitingQueue', fn ($queue): bool => $queue === null);
    }

    private function makeDoctor(
        User $user,
        Department $department,
        MasterDataItem $activeStatus,
        string $employeeCode,
        string $licenseNumber,
    ): DoctorProfile {
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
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

    private function makeVisit(
        DoctorProfile $doctor,
        MasterDataItem $visitStatus,
        int $queueNumber,
        string $visitDate,
        ?MasterDataItem $appointmentStatus = null,
    ): PatientVisit {
        $patient = Patient::create([
            'patient_code' => 'PT-QUEUE-'.str()->random(8),
            'full_name' => 'Queue Patient '.str()->random(6),
        ]);

        $appointment = Appointment::create([
            'appointment_code' => 'APT-QUEUE-'.str()->random(8),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'appointment_date' => $visitDate,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status_option_id' => ($appointmentStatus ?? $this->appointmentStatuses['confirmed'])->id,
            'booking_channel' => 'receptionist',
            'created_by' => $this->doctorUser->id,
        ]);

        return PatientVisit::create([
            'visit_code' => 'VIS-'.str()->random(10),
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => $visitDate,
            'queue_number' => $queueNumber,
            'status_option_id' => $visitStatus->id,
            'checked_in_at' => now(),
            'created_by' => $this->doctorUser->id,
        ]);
    }

    private function makeWalkInVisit(int $queueNumber, string $visitDate, string $checkedInAt): PatientVisit
    {
        $patient = Patient::create([
            'patient_code' => 'PT-WALKIN-'.str()->random(8),
            'full_name' => 'Walk-in Patient '.str()->random(6),
        ]);

        return PatientVisit::create([
            'visit_code' => 'VIS-WALKIN-'.str()->random(8),
            'patient_id' => $patient->id,
            'appointment_id' => null,
            'doctor_profile_id' => $this->doctor->id,
            'visit_date' => $visitDate,
            'queue_number' => $queueNumber,
            'status_option_id' => $this->waitingStatus->id,
            'checked_in_at' => $checkedInAt,
            'created_by' => $this->doctorUser->id,
        ]);
    }
}
