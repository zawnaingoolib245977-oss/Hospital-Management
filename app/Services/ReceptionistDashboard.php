<?php

namespace App\Services;

use App\Contracts\AppointmentInterface;
use App\Contracts\GuestAppointmentInterface;
use App\Contracts\PatientInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Provides front-desk operational metrics and previews for the Receptionist Dashboard.
 */
class ReceptionistDashboard extends Common
{
    private const TODAY_APPOINTMENTS_LIMIT = 10;

    private const UPCOMING_APPOINTMENTS_LIMIT = 5;

    private const GUEST_PREVIEW_LIMIT = 5;

    private const RECENT_PATIENTS_LIMIT = 6;

    private const TREND_DAYS = 7;

    public function __construct(
        protected AppointmentInterface $appointments,
        protected PatientVisitInterface $patientVisits,
        protected PatientInterface $patients,
        protected GuestAppointmentInterface $guestAppointments,
        protected AppointmentStatusResolver $appointmentStatusResolver,
        protected VisitStatusResolver $visitStatusResolver,
    ) {
        parent::__construct($appointments);
    }

    /**
     * Gather receptionist dashboard data scoped to the user's effective permissions.
     */
    public function getDashboardData(?User $user = null): array
    {
        $user ??= Auth::user();

        $timezone = $this->hospitalTimezone();
        $now = CarbonImmutable::now($timezone);
        $today = $now->toDateString();

        if (! $user instanceof User) {
            return $this->emptyDashboardData($today, $timezone);
        }

        $permissions = $this->resolvePermissions($user);

        $appointmentData = $this->buildAppointmentData($now, $permissions['appointments_view']);
        $visitData = $this->buildVisitData($today, $permissions['visits_view'], $permissions['appointments_view']);
        $guestBookingData = $this->buildGuestBookingData($permissions['appointments_view']);
        $patientData = $this->buildPatientData($now, $permissions['patients_view']);

        return array_merge(
            [
                'today' => $today,
                'timezone' => $timezone,
                'permissions' => $permissions,
            ],
            $appointmentData,
            $visitData,
            $guestBookingData,
            $patientData,
        );
    }

    /**
     * Alias matching the dashboard service convention.
     */
    public function getData(?User $user = null): array
    {
        return $this->getDashboardData($user);
    }

    private function resolvePermissions(User $user): array
    {
        return [
            'appointments_view' => $user->can('appointments.view'),
            'appointments_create' => $user->can('appointments.create'),
            'appointments_update' => $user->can('appointments.update'),
            'appointments_cancel' => $user->can('appointments.cancel'),
            'visits_view' => $user->can('visits.view'),
            'visits_create' => $user->can('visits.create'),
            'patients_view' => $user->can('patients.view'),
            'patients_create' => $user->can('patients.create'),
            'patients_update' => $user->can('patients.update'),
        ];
    }

    private function buildAppointmentData(CarbonImmutable $now, bool $canViewAppointments): array
    {
        if (! $canViewAppointments) {
            return [
                'todayAppointmentSummary' => $this->emptyAppointmentSummary(),
                'awaitingCheckInCount' => 0,
                'checkedInCount' => 0,
                'todayAppointments' => collect(),
                'upcomingAppointments' => collect(),
                'upcomingAppointmentsCount' => 0,
                'appointmentTrend' => collect(),
            ];
        }

        $today = $now->toDateString();
        $statuses = $this->appointmentStatusResolver->resolveAll();

        $summary = $this->appointmentsByStatusSummary($today, $statuses);
        [$awaitingCheckInCount, $checkedInCount] = $this->checkInCountsForDate($today, $statuses);

        $upcomingQuery = $this->appointments->query()
            ->whereDate('appointment_date', '>', $today);

        return [
            'todayAppointmentSummary' => $summary,
            'awaitingCheckInCount' => $awaitingCheckInCount,
            'checkedInCount' => $checkedInCount,
            'todayAppointments' => $this->appointmentsQueryWithRelations()
                ->whereDate('appointment_date', $today)
                ->orderBy('start_time')
                ->orderBy('id')
                ->limit(self::TODAY_APPOINTMENTS_LIMIT)
                ->get(),
            'upcomingAppointments' => $this->appointmentsQueryWithRelations()
                ->whereDate('appointment_date', '>', $today)
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->orderBy('id')
                ->limit(self::UPCOMING_APPOINTMENTS_LIMIT)
                ->get(),
            'upcomingAppointmentsCount' => $upcomingQuery->count(),
            'appointmentTrend' => $this->appointmentTrendForRange($now->startOfDay()),
        ];
    }

    private function appointmentsByStatusSummary(string $today, Collection $statuses): array
    {
        $countsByStatusId = $this->appointments->query()
            ->whereDate('appointment_date', $today)
            ->selectRaw('status_option_id, COUNT(*) as total')
            ->groupBy('status_option_id')
            ->pluck('total', 'status_option_id');

        $summary = $this->emptyAppointmentSummary();
        $summary['total'] = (int) $countsByStatusId->sum();

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $key) {
            $statusId = (int) $statuses->get($key)->getKey();
            $summary[$key] = (int) ($countsByStatusId[$statusId] ?? 0);
        }

        return $summary;
    }

    /**
     * Count today's confirmed appointments awaiting check-in vs already checked in.
     *
     * @return array{0: int, 1: int}
     */
    private function checkInCountsForDate(string $today, Collection $statuses): array
    {
        $confirmedStatusId = (int) $statuses->get('confirmed')->getKey();
        $excludedStatusIds = [
            (int) $statuses->get('cancelled')->getKey(),
            (int) $statuses->get('no_show')->getKey(),
            (int) $statuses->get('expired')->getKey(),
        ];

        $awaitingCheckInCount = $this->appointments->query()
            ->whereDate('appointment_date', $today)
            ->where('status_option_id', $confirmedStatusId)
            ->whereNull('checked_in_at')
            ->whereDoesntHave('visit')
            ->count();

        $checkedInCount = $this->appointments->query()
            ->whereDate('appointment_date', $today)
            ->whereNotIn('status_option_id', $excludedStatusIds)
            ->where(function ($query): void {
                $query->whereNotNull('checked_in_at')
                    ->orWhereHas('visit');
            })
            ->count();

        return [$awaitingCheckInCount, $checkedInCount];
    }

    private function appointmentsQueryWithRelations()
    {
        return $this->appointments->query()->with([
            'patient:id,patient_code,full_name,phone,email',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'doctorProfile.staff.department:id,name',
            'statusOption:id,key,value,label',
            'visit:id,appointment_id,visit_code,queue_number,status_option_id,checked_in_at',
            'visit.statusOption:id,key,value,label',
        ]);
    }

    private function appointmentTrendForRange(CarbonImmutable $startDay): Collection
    {
        $endDay = $startDay->addDays(self::TREND_DAYS - 1);

        $dailyCounts = $this->appointments->query()
            ->selectRaw('DATE(appointment_date) as appointment_day, COUNT(*) as total')
            ->whereDate('appointment_date', '>=', $startDay->toDateString())
            ->whereDate('appointment_date', '<=', $endDay->toDateString())
            ->groupBy('appointment_day')
            ->pluck('total', 'appointment_day');

        $trend = collect();

        for ($i = 0; $i < self::TREND_DAYS; $i++) {
            $date = $startDay->addDays($i);
            $dateKey = $date->toDateString();

            $trend->push((object) [
                'date' => $dateKey,
                'label' => $date->format('D'),
                'total' => (int) ($dailyCounts[$dateKey] ?? 0),
            ]);
        }

        return $trend;
    }

    private function buildVisitData(string $today, bool $canViewVisits, bool $canViewAppointments): array
    {
        if (! $canViewVisits) {
            return [
                'todayWaitingVisits' => collect(),
                'todayInConsultationVisits' => collect(),
                'visitCounts' => [
                    'waiting' => 0,
                    'in_consultation' => 0,
                ],
                'waitingCount' => 0,
                'inConsultationCount' => 0,
            ];
        }

        $waitingStatus = $this->visitStatusResolver->resolveWaiting();
        $inConsultationStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::IN_CONSULTATION_KEY
        );

        $waitingVisits = $this->patientVisits->eligibleWaitingVisitsForDate(
            $today,
            (int) $waitingStatus->getKey(),
            includeAppointment: $canViewAppointments,
        );

        $inConsultationVisits = $this->visitsForDateAndStatus(
            $today,
            (int) $inConsultationStatus->getKey(),
            $canViewAppointments,
        );

        $waitingCount = $waitingVisits->count();
        $inConsultationCount = $inConsultationVisits->count();

        return [
            'todayWaitingVisits' => $waitingVisits,
            'todayInConsultationVisits' => $inConsultationVisits,
            'visitCounts' => [
                'waiting' => $waitingCount,
                'in_consultation' => $inConsultationCount,
            ],
            'waitingCount' => $waitingCount,
            'inConsultationCount' => $inConsultationCount,
        ];
    }

    private function visitsForDateAndStatus(
        string $visitDate,
        int $statusOptionId,
        bool $includeAppointment,
    ): Collection {
        $relations = [
            'patient:id,patient_code,full_name,phone',
            'doctorProfile:id,staff_id,license_number',
            'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
            'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
            'doctorProfile.staff.department:id,name',
            'statusOption:id,key,value,label',
        ];

        if ($includeAppointment) {
            $relations[] = 'appointment:id,appointment_code,appointment_date,start_time,end_time,status_option_id';
        }

        return $this->patientVisits->query()
            ->with($relations)
            ->whereDate('visit_date', $visitDate)
            ->where('status_option_id', $statusOptionId)
            ->where(function ($query): void {
                $query->whereNull('appointment_id')
                    ->orWhereHas('appointment', fn ($appointmentQuery) => $appointmentQuery
                        ->whereDoesntHave('statusOption', fn ($statusQuery) => $statusQuery->whereIn('key', ['no_show', 'expired'])));
            })
            ->orderBy('checked_in_at')
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get();
    }

    private function buildGuestBookingData(bool $canViewAppointments): array
    {
        if (! $canViewAppointments) {
            return [
                'pendingGuestBookingCount' => 0,
                'pendingGuestBookings' => collect(),
            ];
        }

        // Reuse the repository queue query so review_status, OTP verification,
        // expiry, and manual_review exclusions stay in a single place.
        $pendingRequests = $this->guestAppointments->paginatedPendingRequests();

        $preview = $pendingRequests->getCollection()->take(self::GUEST_PREVIEW_LIMIT)->values();

        if ($preview instanceof EloquentCollection && $preview->isNotEmpty()) {
            $preview->loadMissing('doctorProfile.staff.user');
        }

        return [
            'pendingGuestBookingCount' => (int) $pendingRequests->total(),
            'pendingGuestBookings' => $preview,
        ];
    }

    private function buildPatientData(CarbonImmutable $now, bool $canViewPatients): array
    {
        if (! $canViewPatients) {
            return [
                'totalPatients' => 0,
                'todayRegisteredPatientsCount' => 0,
                'recentPatients' => collect(),
            ];
        }

        $appTimezone = (string) config('app.timezone', 'UTC');
        $dayStartApp = $now->startOfDay()->setTimezone($appTimezone);
        $nextDayStartApp = $now->startOfDay()->addDay()->setTimezone($appTimezone);

        return [
            'totalPatients' => $this->patients->query()->count(),
            'todayRegisteredPatientsCount' => $this->patients->query()
                ->where('created_at', '>=', $dayStartApp)
                ->where('created_at', '<', $nextDayStartApp)
                ->count(),
            'recentPatients' => $this->patients->query()
                ->latest('created_at')
                ->latest('id')
                ->limit(self::RECENT_PATIENTS_LIMIT)
                ->get([
                    'id',
                    'user_id',
                    'patient_code',
                    'full_name',
                    'phone',
                    'email',
                    'created_at',
                ]),
        ];
    }

    private function emptyAppointmentSummary(): array
    {
        return [
            'total' => 0,
            'pending' => 0,
            'confirmed' => 0,
            'rejected' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'no_show' => 0,
            'expired' => 0,
        ];
    }

    private function emptyDashboardData(string $today, string $timezone): array
    {
        return [
            'today' => $today,
            'timezone' => $timezone,
            'todayAppointmentSummary' => $this->emptyAppointmentSummary(),
            'awaitingCheckInCount' => 0,
            'checkedInCount' => 0,
            'todayAppointments' => collect(),
            'upcomingAppointments' => collect(),
            'upcomingAppointmentsCount' => 0,
            'appointmentTrend' => collect(),
            'todayWaitingVisits' => collect(),
            'todayInConsultationVisits' => collect(),
            'visitCounts' => [
                'waiting' => 0,
                'in_consultation' => 0,
            ],
            'waitingCount' => 0,
            'inConsultationCount' => 0,
            'pendingGuestBookingCount' => 0,
            'pendingGuestBookings' => collect(),
            'totalPatients' => 0,
            'todayRegisteredPatientsCount' => 0,
            'recentPatients' => collect(),
            'permissions' => [
                'appointments_view' => false,
                'appointments_create' => false,
                'appointments_update' => false,
                'appointments_cancel' => false,
                'visits_view' => false,
                'visits_create' => false,
                'patients_view' => false,
                'patients_create' => false,
                'patients_update' => false,
            ],
        ];
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== ''
            ? $timezone
            : 'Asia/Yangon';
    }
}
