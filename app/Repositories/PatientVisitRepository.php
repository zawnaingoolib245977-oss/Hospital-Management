<?php

namespace App\Repositories;

use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\MasterDataItem;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;
use App\Services\VisitStatusResolver;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientVisitRepository extends BaseRepository implements PatientVisitInterface
{
    private const QUEUE_LIST_RELATIONS = [
        'patient:id,patient_code,full_name,phone,email',
        'doctorProfile:id,staff_id,license_number,specialization',
        'doctorProfile.staff:id,user_id,full_name,employee_code,department_id',
        'doctorProfile.staff.user:id,first_name,middle_name,last_name,email',
        'doctorProfile.staff.department:id,name',
        'statusOption:id,key,value,label,is_active',
        'appointment:id,appointment_code,appointment_date,start_time,end_time,status_option_id',
        'consultation:id,consultation_code,patient_visit_id,consulted_at,vitals_recorded_at',
    ];

    private const QUEUE_DETAIL_RELATIONS = [
        'patient.genderOption',
        'patient.residentialAddress',
        'appointment.statusOption',
        'doctorProfile.staff.user',
        'doctorProfile.staff.department',
        'statusOption',
        'creator',
        'consultation',
    ];

    private const DOCTOR_FILTER_RELATIONS = [
        'staff:id,user_id,full_name,employee_code,department_id,employment_status_option_id',
        'staff.user:id,first_name,middle_name,last_name,email',
        'staff.department:id,name',
        'staff.employmentStatusOption:id,key,value,label,is_active',
    ];

    private VisitStatusResolver $visitStatusResolver;

    private DoctorProfileInterface $doctorProfiles;

    public function __construct(
        ?VisitStatusResolver $visitStatusResolver = null,
        ?DoctorProfileInterface $doctorProfiles = null,
    ) {
        parent::__construct('PatientVisit');
        $this->visitStatusResolver = $visitStatusResolver ?? app(VisitStatusResolver::class);
        $this->doctorProfiles = $doctorProfiles ?? app(DoctorProfileInterface::class);
    }

    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function lockAppointmentForCheckIn(int $appointmentId): ?Appointment
    {
        return Appointment::query()
            ->whereKey($appointmentId)
            ->lockForUpdate()
            ->first();
    }

    public function lockDoctorProfile(int $doctorProfileId): ?DoctorProfile
    {
        return DoctorProfile::query()
            ->whereKey($doctorProfileId)
            ->lockForUpdate()
            ->first();
    }

    public function lockVisitForConsultation(int $patientVisitId): ?PatientVisit
    {
        return PatientVisit::query()
            ->with(['statusOption', 'appointment.statusOption'])
            ->whereKey($patientVisitId)
            ->lockForUpdate()
            ->first();
    }

    public function findVisitByAppointment(int $appointmentId): ?PatientVisit
    {
        return PatientVisit::query()
            ->where('appointment_id', $appointmentId)
            ->first();
    }

    public function nextQueueNumber(int $doctorProfileId, string $visitDate): int
    {
        $maxQueueNumber = PatientVisit::query()
            ->where('doctor_profile_id', $doctorProfileId)
            ->whereDate('visit_date', $visitDate)
            ->max('queue_number');

        return ((int) $maxQueueNumber) + 1;
    }

    public function waitingVisitsForDoctorOnDate(
        int $doctorProfileId,
        string $visitDate,
        int $waitingStatusOptionId
    ): Collection {
        return $this->eligibleWaitingVisitsForDate(
            $visitDate,
            $waitingStatusOptionId,
            $doctorProfileId,
        );
    }

    public function eligibleWaitingVisitsForDate(
        string $visitDate,
        int $waitingStatusOptionId,
        ?int $doctorProfileId = null,
        bool $includeAppointment = true
    ): Collection {
        $query = PatientVisit::query()
            ->with($includeAppointment ? ['patient', 'appointment'] : ['patient'])
            ->whereDate('patient_visits.visit_date', $visitDate)
            ->where('patient_visits.status_option_id', $waitingStatusOptionId);

        if ($doctorProfileId !== null) {
            $query->where('patient_visits.doctor_profile_id', $doctorProfileId);
        }

        $this->applyEligibleWaitingVisitConditions($query);
        $this->applyAppointmentTimePriorityOrdering($query);

        return $query->get();
    }

    public function createVisit(array $attributes): PatientVisit
    {
        return PatientVisit::query()->create($attributes);
    }

    public function updateVisitStatus(PatientVisit $visit, int $statusOptionId): PatientVisit
    {
        $visit->update([
            'status_option_id' => $statusOptionId,
        ]);

        return $visit->refresh()->load('statusOption');
    }

    public function markAppointmentCheckedIn(
        Appointment $appointment,
        CarbonInterface $checkedInAt
    ): Appointment {
        $appointment->update([
            'checked_in_at' => $checkedInAt,
        ]);

        return $appointment->refresh()->load('statusOption');
    }

    public function visitCountsForDoctorOnDate(
        int $doctorProfileId,
        string $visitDate,
        int $waitingStatusOptionId,
        int $inConsultationStatusOptionId,
        int $completedStatusOptionId
    ): array {
        $baseQuery = PatientVisit::query()
            ->where('doctor_profile_id', $doctorProfileId)
            ->whereDate('visit_date', $visitDate)
            ->where(function (Builder $query): void {
                $query->whereNull('appointment_id')
                    ->orWhereHas('appointment', fn (Builder $appointment) => $appointment
                        ->whereDoesntHave('statusOption', fn (Builder $status) => $status->whereIn('key', ['no_show', 'expired'])));
            });

        return [
            'waiting' => $this->eligibleWaitingVisitsForDate(
                $visitDate,
                $waitingStatusOptionId,
                $doctorProfileId,
                false,
            )->count(),
            'in_consultation' => (clone $baseQuery)->where('status_option_id', $inConsultationStatusOptionId)->count(),
            'completed' => (clone $baseQuery)->where('status_option_id', $completedStatusOptionId)->count(),
        ];
    }

    public function todayQueueCountsByStatus(?User $actor = null, ?int $doctorProfileId = null): array
    {
        $summary = $this->emptyQueueCounts();
        $scope = $this->resolveQueueScope($actor);

        if (! $scope['allowed']) {
            return $summary;
        }

        if ($doctorProfileId !== null && $doctorProfileId <= 0) {
            return $summary;
        }

        $statuses = $this->resolvedVisitStatuses();
        $query = PatientVisit::query()->whereDate('visit_date', $this->todayDate());
        $this->applyDoctorScope($query, $scope, $doctorProfileId);
        $this->excludeNoShowAppointments($query);

        $totalQuery = clone $query;
        $this->restrictIneligibleWaitingVisits(
            $totalQuery,
            (int) $statuses->get(VisitStatusResolver::WAITING_KEY)->getKey(),
        );

        $countsByStatusId = $query
            ->selectRaw('status_option_id, COUNT(*) as total')
            ->groupBy('status_option_id')
            ->pluck('total', 'status_option_id');

        $summary['total'] = (int) $totalQuery->count();

        foreach (VisitStatusResolver::REQUIRED_KEYS as $key) {
            $statusId = (int) $statuses->get($key)->getKey();
            $summary[$key] = (int) ($countsByStatusId[$statusId] ?? 0);
        }

        $summary[VisitStatusResolver::WAITING_KEY] = $this->eligibleWaitingVisitsForDate(
            $this->todayDate(),
            (int) $statuses->get(VisitStatusResolver::WAITING_KEY)->getKey(),
            $scope['doctorProfileId'] ?? $doctorProfileId,
            false,
        )->count();

        return $summary;
    }

    public function paginatedQueue(
        array $filters = [],
        ?User $actor = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $perPage = max(1, $perPage);
        $scope = $this->resolveQueueScope($actor);
        $query = PatientVisit::query()->with(self::QUEUE_LIST_RELATIONS);

        if (! $scope['allowed']) {
            return $query->whereRaw('1 = 0')->paginate($perPage)->withQueryString();
        }

        $doctorFilter = $filters['doctor_profile_id'] ?? null;
        $requestedDoctorId = $this->parsePositiveIntFilter($doctorFilter);

        if ($doctorFilter !== null && $doctorFilter !== '' && $requestedDoctorId === null) {
            return $query->whereRaw('1 = 0')->paginate($perPage)->withQueryString();
        }

        $this->applyDoctorScope($query, $scope, $requestedDoctorId);
        $this->excludeNoShowAppointments($query);

        $visitDate = trim((string) ($filters['visit_date'] ?? ''));
        $query->whereDate('patient_visits.visit_date', $visitDate !== '' ? $visitDate : $this->todayDate());

        $statusKey = trim((string) ($filters['status'] ?? ''));

        if ($statusKey !== '') {
            if (! in_array($statusKey, VisitStatusResolver::REQUIRED_KEYS, true)) {
                return $query->whereRaw('1 = 0')->paginate($perPage)->withQueryString();
            }

            $statusOption = $this->visitStatusResolver->resolve($statusKey);
            $query->where('patient_visits.status_option_id', (int) $statusOption->getKey());
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $visitQuery) use ($search): void {
                $visitQuery
                    ->where('visit_code', 'like', '%'.$search.'%')
                    ->orWhereHas('patient', function (Builder $patientQuery) use ($search): void {
                        $patientQuery
                            ->where('full_name', 'like', '%'.$search.'%')
                            ->orWhere('patient_code', 'like', '%'.$search.'%');
                    });
            });
        }

        $this->restrictIneligibleWaitingVisits($query, (int) $this->visitStatusResolver->resolveWaiting()->getKey());
        $this->applyAppointmentTimePriorityOrdering($query);

        return $query
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findQueueVisitDetails(int $patientVisitId, ?User $actor = null): ?PatientVisit
    {
        $scope = $this->resolveQueueScope($actor);

        if (! $scope['allowed']) {
            return null;
        }

        $query = PatientVisit::query()->with(self::QUEUE_DETAIL_RELATIONS);
        $this->applyDoctorScope($query, $scope);

        return $query->find($patientVisitId);
    }

    public function visitStatusOptions(): Collection
    {
        return $this->resolvedVisitStatuses()->values();
    }

    public function queueDoctorFilterOptions(?User $actor = null): Collection
    {
        $scope = $this->resolveQueueScope($actor);

        if (! $scope['allowed']) {
            return new Collection();
        }

        $query = DoctorProfile::query()->with(self::DOCTOR_FILTER_RELATIONS);

        if ($scope['doctorProfileId'] !== null) {
            return $query
                ->whereKey($scope['doctorProfileId'])
                ->get();
        }

        return $query
            ->whereHas('staff', function (Builder $staffQuery): void {
                $staffQuery
                    ->whereHas('employmentStatusOption.category', fn (Builder $category) => $category->where('key', 'status'))
                    ->whereHas('employmentStatusOption', fn (Builder $status) => $status
                        ->where('key', 'active')
                        ->where('is_active', true))
                    ->where(function (Builder $userScope): void {
                        $userScope->whereNull('user_id')
                            ->orWhereHas('user', fn (Builder $user) => $user->where('is_active', true));
                    });
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{allowed: bool, doctorProfileId: ?int}
     */
    private function resolveQueueScope(?User $actor = null): array
    {
        $actor ??= Auth::user();

        if (! $actor instanceof User || ! $actor->can('visits.view')) {
            return ['allowed' => false, 'doctorProfileId' => null];
        }

        $activeRole = request()?->attributes?->get('activeRole');

        if ($activeRole instanceof Role) {
            $activeRoleName = Str::lower((string) $activeRole->name);

            if ($activeRoleName === 'doctor') {
                return $this->doctorScopeForUser($actor);
            }

            if ($activeRoleName === 'receptionist') {
                return ['allowed' => true, 'doctorProfileId' => null];
            }
        }

        if ($actor->hasRole('Receptionist') && ! $actor->hasRole('Doctor')) {
            return ['allowed' => true, 'doctorProfileId' => null];
        }

        if ($actor->hasRole('Doctor')) {
            return $this->doctorScopeForUser($actor);
        }

        if (! $actor->hasRole(['Receptionist', 'Hospital Admin', 'super-admin'])) {
            $doctorProfile = $this->doctorProfiles->findByUserId((int) $actor->getKey());

            if ($doctorProfile !== null) {
                return ['allowed' => true, 'doctorProfileId' => (int) $doctorProfile->getKey()];
            }
        }

        return ['allowed' => true, 'doctorProfileId' => null];
    }

    /**
     * @return array{allowed: bool, doctorProfileId: ?int}
     */
    private function doctorScopeForUser(User $user): array
    {
        $doctorProfile = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctorProfile === null) {
            return ['allowed' => false, 'doctorProfileId' => null];
        }

        return ['allowed' => true, 'doctorProfileId' => (int) $doctorProfile->getKey()];
    }

    /**
     * @param  array{allowed: bool, doctorProfileId: ?int}  $scope
     */
    private function applyDoctorScope(
        Builder $query,
        array $scope,
        ?int $requestedDoctorProfileId = null
    ): void {
        if ($scope['doctorProfileId'] !== null) {
            $query->where('patient_visits.doctor_profile_id', $scope['doctorProfileId']);
        }

        if ($requestedDoctorProfileId !== null) {
            $query->where('patient_visits.doctor_profile_id', $requestedDoctorProfileId);
        }
    }

    private function excludeNoShowAppointments(Builder $query): void
    {
        $query->where(function (Builder $visitQuery): void {
            $visitQuery->whereNull('appointment_id')
                ->orWhereHas('appointment', fn (Builder $appointmentQuery) => $appointmentQuery
                    ->whereDoesntHave('statusOption', fn (Builder $statusQuery) => $statusQuery->whereIn('key', ['no_show', 'expired'])));
        });
    }

    private function restrictIneligibleWaitingVisits(Builder $query, int $waitingStatusOptionId): void
    {
        $query->where(function (Builder $visits) use ($waitingStatusOptionId): void {
            $visits->where('patient_visits.status_option_id', '!=', $waitingStatusOptionId)
                ->orWhere(function (Builder $waitingVisits): void {
                    $this->applyEligibleWaitingVisitConditions($waitingVisits);
                });
        });
    }

    private function applyEligibleWaitingVisitConditions(Builder $query): void
    {
        $query->whereNotNull('patient_visits.checked_in_at')
            ->where(function (Builder $eligible): void {
                $eligible->whereNull('patient_visits.appointment_id')
                    ->orWhereHas('appointment', fn (Builder $appointment) => $appointment
                        ->whereColumn('appointments.appointment_date', 'patient_visits.visit_date')
                        ->whereHas('statusOption', fn (Builder $status) => $status->where('key', 'confirmed')));
            });
    }

    private function applyAppointmentTimePriorityOrdering(Builder $query): void
    {
        $query->leftJoin('appointments as queue_appointments', 'queue_appointments.id', '=', 'patient_visits.appointment_id')
            ->select('patient_visits.*')
            ->orderByRaw('CASE WHEN patient_visits.appointment_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('queue_appointments.appointment_date')
            ->orderBy('queue_appointments.start_time')
            ->orderBy('patient_visits.checked_in_at')
            ->orderBy('patient_visits.id');
    }

    private function parsePositiveIntFilter(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $parsed = (int) $value;

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }

    private function resolvedVisitStatuses(): Collection
    {
        $resolved = [];

        foreach (VisitStatusResolver::REQUIRED_KEYS as $key) {
            $resolved[$key] = $this->visitStatusResolver->resolve($key);
        }

        return collect($resolved);
    }

    private function emptyQueueCounts(): array
    {
        $counts = ['total' => 0];

        foreach (VisitStatusResolver::REQUIRED_KEYS as $key) {
            $counts[$key] = 0;
        }

        return $counts;
    }

    private function todayDate(): string
    {
        return CarbonImmutable::now($this->hospitalTimezone())->toDateString();
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== ''
            ? $timezone
            : 'Asia/Yangon';
    }
}
