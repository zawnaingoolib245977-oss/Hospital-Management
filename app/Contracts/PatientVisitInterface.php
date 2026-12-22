<?php

namespace App\Contracts;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\PatientVisit;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PatientVisitInterface extends BaseInterface
{
    public function transaction(callable $callback): mixed;

    public function lockAppointmentForCheckIn(int $appointmentId): ?Appointment;

    public function lockDoctorProfile(int $doctorProfileId): ?DoctorProfile;

    public function lockVisitForConsultation(int $patientVisitId): ?PatientVisit;

    public function findVisitByAppointment(int $appointmentId): ?PatientVisit;

    public function nextQueueNumber(int $doctorProfileId, string $visitDate): int;

    public function waitingVisitsForDoctorOnDate(
        int $doctorProfileId,
        string $visitDate,
        int $waitingStatusOptionId
    ): Collection;

    public function eligibleWaitingVisitsForDate(
        string $visitDate,
        int $waitingStatusOptionId,
        ?int $doctorProfileId = null,
        bool $includeAppointment = true
    ): Collection;

    public function visitCountsForDoctorOnDate(
        int $doctorProfileId,
        string $visitDate,
        int $waitingStatusOptionId,
        int $inConsultationStatusOptionId,
        int $completedStatusOptionId
    ): array;

    public function createVisit(array $attributes): PatientVisit;

    public function updateVisitStatus(PatientVisit $visit, int $statusOptionId): PatientVisit;

    public function markAppointmentCheckedIn(
        Appointment $appointment,
        CarbonInterface $checkedInAt
    ): Appointment;

    public function todayQueueCountsByStatus(?User $actor = null, ?int $doctorProfileId = null): array;

    public function paginatedQueue(
        array $filters = [],
        ?User $actor = null,
        int $perPage = 10
    ): LengthAwarePaginator;

    public function findQueueVisitDetails(int $patientVisitId, ?User $actor = null): ?PatientVisit;

    public function visitStatusOptions(): Collection;

    public function queueDoctorFilterOptions(?User $actor = null): Collection;
}
