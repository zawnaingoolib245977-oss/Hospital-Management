<?php

namespace App\Services;

use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\PatientVisit;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Read-only service layer for the Patient Queue module.
 */
class PatientQueues extends Common
{
    public function __construct(
        protected PatientVisitInterface $patientVisits,
        protected DoctorProfileInterface $doctorProfiles,
        protected VisitStatusResolver $visitStatusResolver,
    ) {
        parent::__construct($patientVisits);
    }

    public function allByRole(?string $role = null): LengthAwarePaginator
    {
        $filters = $this->validatedRequestFilters();

        return $this->getPaginatedQueue($filters, Auth::user());
    }

    public function getIndexData(?User $actor = null): array
    {
        $actor ??= Auth::user();
        $scope = $this->resolveActorScope($actor);
        $filters = $this->rawRequestFilters();
        $selectedDoctorProfileId = $this->parsePositiveInt($filters['doctor_profile_id']);

        if ($scope['doctorScoped']) {
            $selectedDoctorProfileId = $scope['doctorProfileId'];
        }

        return [
            'todayDate' => $this->todayDate(),
            'timezone' => $this->hospitalTimezone(),
            'queueSummary' => $this->getTodayQueueSummary($actor, $selectedDoctorProfileId),
            'visitStatuses' => $this->getVisitStatusOptions($actor),
            'doctors' => $this->getDoctorFilterOptions($actor),
            'search' => $filters['search'],
            'selectedDoctorProfileId' => $selectedDoctorProfileId,
            'selectedStatus' => $filters['status'],
            'selectedVisitDate' => $filters['visit_date'],
            'isDoctorScoped' => $scope['doctorScoped'],
            'canViewVisits' => $scope['allowed'],
        ];
    }

    public function findById(int $id): ?PatientVisit
    {
        return $this->findVisitDetails($id);
    }

    /**
     * Get today's queue visit counts grouped by visit status key.
     *
     * @return array{total: int, waiting: int, in_consultation: int, completed: int, cancelled: int}
     */
    public function getTodayQueueSummary(?User $actor = null, ?int $doctorProfileId = null): array
    {
        $actor ??= Auth::user();
        $scope = $this->resolveActorScope($actor);

        if (! $scope['allowed']) {
            return $this->emptyQueueSummary();
        }

        if ($scope['doctorScoped']) {
            if ($doctorProfileId !== null && $doctorProfileId !== $scope['doctorProfileId']) {
                return $this->emptyQueueSummary();
            }

            $doctorProfileId = $scope['doctorProfileId'];
        }

        return $this->patientVisits->todayQueueCountsByStatus($actor, $doctorProfileId);
    }

    public function getPaginatedQueue(
        array $filters = [],
        ?User $actor = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $perPage = max(1, $perPage);
        $actor ??= Auth::user();
        $scope = $this->resolveActorScope($actor);

        if (! $scope['allowed']) {
            return $this->emptyPaginator($perPage);
        }

        if ($scope['doctorScoped']) {
            $requestedDoctorId = $this->parsePositiveInt($filters['doctor_profile_id'] ?? null);

            if (
                array_key_exists('doctor_profile_id', $filters)
                && $filters['doctor_profile_id'] !== null
                && $filters['doctor_profile_id'] !== ''
                && $requestedDoctorId !== $scope['doctorProfileId']
            ) {
                return $this->emptyPaginator($perPage);
            }

            $filters['doctor_profile_id'] = $scope['doctorProfileId'];
        }

        return $this->patientVisits->paginatedQueue($filters, $actor, $perPage);
    }

    public function findVisitDetails(int $patientVisitId, ?User $actor = null): ?PatientVisit
    {
        $actor ??= Auth::user();
        $scope = $this->resolveActorScope($actor);

        if (! $scope['allowed']) {
            return null;
        }

        $visit = $this->patientVisits->findQueueVisitDetails($patientVisitId, $actor);

        if ($visit === null) {
            return null;
        }

        if (
            $scope['doctorScoped']
            && (int) $visit->doctor_profile_id !== (int) $scope['doctorProfileId']
        ) {
            return null;
        }

        return $visit;
    }

    public function getVisitStatusOptions(?User $actor = null): Collection
    {
        $actor ??= Auth::user();
        $scope = $this->resolveActorScope($actor);

        if (! $scope['allowed']) {
            return collect();
        }

        return $this->patientVisits->visitStatusOptions();
    }

    public function getDoctorFilterOptions(?User $actor = null): Collection
    {
        $actor ??= Auth::user();
        $scope = $this->resolveActorScope($actor);

        if (! $scope['allowed']) {
            return collect();
        }

        $doctors = $this->patientVisits->queueDoctorFilterOptions($actor);

        if ($scope['doctorScoped']) {
            return $doctors
                ->filter(fn ($doctor): bool => (int) $doctor->getKey() === (int) $scope['doctorProfileId'])
                ->values();
        }

        return $doctors;
    }

    /**
     * @return array{allowed: bool, doctorScoped: bool, doctorProfileId: ?int}
     */
    private function resolveActorScope(?User $actor): array
    {
        if (! $actor instanceof User || ! $actor->can('visits.view')) {
            return [
                'allowed' => false,
                'doctorScoped' => false,
                'doctorProfileId' => null,
            ];
        }

        $activeRole = request()?->attributes?->get('activeRole');

        if ($activeRole instanceof Role) {
            $activeRoleName = Str::lower((string) $activeRole->name);

            if ($activeRoleName === 'doctor') {
                return $this->doctorScopeForUser($actor);
            }

            if ($activeRoleName === 'receptionist') {
                return [
                    'allowed' => true,
                    'doctorScoped' => false,
                    'doctorProfileId' => null,
                ];
            }

            if ($activeRoleName === 'nurse') {
                return [
                    'allowed' => $actor->hasRole('Nurse'),
                    'doctorScoped' => false,
                    'doctorProfileId' => null,
                ];
            }
        }

        if ($actor->hasRole('Receptionist') && ! $actor->hasRole('Doctor')) {
            return [
                'allowed' => true,
                'doctorScoped' => false,
                'doctorProfileId' => null,
            ];
        }

        if ($actor->hasRole('Doctor')) {
            return $this->doctorScopeForUser($actor);
        }

        if (! $actor->hasRole(['Receptionist', 'Hospital Admin', 'super-admin'])) {
            $doctorProfile = $this->doctorProfiles->findByUserId((int) $actor->getKey());

            if ($doctorProfile !== null) {
                return [
                    'allowed' => true,
                    'doctorScoped' => true,
                    'doctorProfileId' => (int) $doctorProfile->getKey(),
                ];
            }
        }

        return [
            'allowed' => true,
            'doctorScoped' => false,
            'doctorProfileId' => null,
        ];
    }

    /**
     * @return array{allowed: bool, doctorScoped: bool, doctorProfileId: ?int}
     */
    private function doctorScopeForUser(User $user): array
    {
        $doctorProfile = $this->doctorProfiles->findByUserId((int) $user->getKey());

        if ($doctorProfile === null) {
            return [
                'allowed' => false,
                'doctorScoped' => true,
                'doctorProfileId' => null,
            ];
        }

        return [
            'allowed' => true,
            'doctorScoped' => true,
            'doctorProfileId' => (int) $doctorProfile->getKey(),
        ];
    }

    /**
     * @return array{search: string, doctor_profile_id: ?string, status: string, visit_date: string}
     */
    private function rawRequestFilters(): array
    {
        $doctorProfileId = trim((string) request()->query('doctor_profile_id', ''));

        return [
            'search' => trim((string) request()->query('search', '')),
            'doctor_profile_id' => $doctorProfileId === '' ? null : $doctorProfileId,
            'status' => trim((string) request()->query('status', '')),
            'visit_date' => trim((string) request()->query('visit_date', '')),
        ];
    }

    /**
     * @return array{search: string, doctor_profile_id: ?string, status: string, visit_date: string}
     */
    private function validatedRequestFilters(): array
    {
        $filters = $this->rawRequestFilters();

        validator($filters, [
            'search' => ['nullable', 'string', 'max:255'],
            'doctor_profile_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::in(VisitStatusResolver::REQUIRED_KEYS)],
            'visit_date' => ['nullable', 'date_format:Y-m-d'],
        ])->validate();

        return $filters;
    }

    private function parsePositiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && ctype_digit($value)) {
            $parsed = (int) $value;

            return $parsed > 0 ? $parsed : null;
        }

        return null;
    }

    private function emptyPaginator(int $perPage): LengthAwarePaginator
    {
        return new ConcreteLengthAwarePaginator(
            [],
            0,
            $perPage,
            1,
            ['path' => request()?->url() ?? '/']
        );
    }

    /**
     * @return array{total: int, waiting: int, in_consultation: int, completed: int, cancelled: int}
     */
    private function emptyQueueSummary(): array
    {
        $summary = ['total' => 0];

        foreach ($this->visitStatusResolver::REQUIRED_KEYS as $key) {
            $summary[$key] = 0;
        }

        return $summary;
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
