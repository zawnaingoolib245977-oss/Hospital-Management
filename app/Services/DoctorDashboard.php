<?php

namespace App\Services;

use App\Contracts\AppointmentInterface;
use App\Contracts\ConsultationInterface;
use App\Contracts\DoctorProfileInterface;
use App\Contracts\PatientVisitInterface;
use App\Models\DoctorProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DoctorDashboard extends Common
{
    public function __construct(
        protected DoctorProfileInterface $doctorProfiles,
        protected PatientVisitInterface $patientVisits,
        protected AppointmentInterface $appointments,
        protected ConsultationInterface $consultations,
        protected VisitStatusResolver $visitStatusResolver,
    ) {
        parent::__construct($doctorProfiles);
    }

    public function resolveDoctorProfile(?User $user = null): ?DoctorProfile
    {
        $user ??= Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return $this->doctorProfiles->findByUserId((int) $user->getKey());
    }

    public function getDashboardData(?User $user = null): array
    {
        $doctor = $this->resolveDoctorProfile($user);

        if ($doctor === null) {
            return $this->emptyDashboardData();
        }

        $doctor->loadMissing('staff.department');

        $today = CarbonImmutable::now($this->hospitalTimezone())->toDateString();
        $doctorProfileId = (int) $doctor->getKey();

        $waitingStatus = $this->visitStatusResolver->resolveWaiting();
        $inConsultationStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::IN_CONSULTATION_KEY
        );
        $completedStatus = $this->visitStatusResolver->resolve(
            VisitStatusResolver::COMPLETED_KEY
        );

        $waitingQueue = $this->patientVisits->waitingVisitsForDoctorOnDate(
            $doctorProfileId,
            $today,
            (int) $waitingStatus->getKey()
        );

        $visitCounts = $this->patientVisits->visitCountsForDoctorOnDate(
            $doctorProfileId,
            $today,
            (int) $waitingStatus->getKey(),
            (int) $inConsultationStatus->getKey(),
            (int) $completedStatus->getKey()
        );

        return [
            'doctor' => $doctor,
            'weeklySchedules' => $doctor->schedules()->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time')->get(),
            'todayWaitingQueue' => $waitingQueue,
            'waitingQueue' => $waitingQueue,
            'todayAppointmentSummary' => $this->appointments->doctorAppointmentSummaryOnDate(
                $doctorProfileId,
                $today
            ),
            'upcomingAppointments' => $this->appointments->doctorUpcomingAppointments(
                $doctorProfileId,
                $today,
                5
            ),
            'visitCounts' => $visitCounts,
            'waitingCount' => (int) ($visitCounts['waiting'] ?? 0),
            'inConsultationCount' => (int) ($visitCounts['in_consultation'] ?? 0),
            'completedTodayCount' => (int) ($visitCounts['completed'] ?? 0),
            'recentConsultations' => $this->consultations->recentConsultationsForDoctor(
                $doctorProfileId,
                5
            ),
        ];
    }

    public function getData(?User $user = null): array
    {
        return $this->getDashboardData($user);
    }

    private function emptyDashboardData(): array
    {
        return [
            'doctor' => null,
            'weeklySchedules' => collect(),
            'todayWaitingQueue' => collect(),
            'waitingQueue' => collect(),
            'todayAppointmentSummary' => [
                'total' => 0,
                'pending' => 0,
                'confirmed' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'no_show' => 0,
                'expired' => 0,
            ],
            'upcomingAppointments' => collect(),
            'visitCounts' => [
                'waiting' => 0,
                'in_consultation' => 0,
                'completed' => 0,
            ],
            'waitingCount' => 0,
            'inConsultationCount' => 0,
            'completedTodayCount' => 0,
            'recentConsultations' => collect(),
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
