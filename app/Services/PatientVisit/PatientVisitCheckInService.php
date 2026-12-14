<?php

namespace App\Services\PatientVisit;

use App\Contracts\PatientVisitInterface;
use App\Models\User;
use App\Services\AppointmentStatusResolver;
use App\Services\VisitStatusResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Check-in workflow for confirmed appointments.
 *
 * The appointment row is locked first, so concurrent check-ins for the same
 * appointment serialize: the first creates the visit, later attempts observe
 * the existing visit and are rejected. The doctor profile row is then locked
 * before MAX(queue_number) + 1 is calculated, serializing queue assignment per
 * doctor. The patient_visits unique constraints remain the final safety net.
 *
 * Authorization (ensuring the actor is a receptionist who may check patients
 * in) belongs to the caller. This service only records the authenticated user
 * as the visit creator.
 */
class PatientVisitCheckInService
{
    private const CONFIRMED_STATUS_KEY = 'confirmed';

    public function __construct(
        private PatientVisitInterface $patientVisits,
        private AppointmentStatusResolver $appointmentStatusResolver,
        private VisitStatusResolver $visitStatusResolver,
    ) {}

    public function checkIn(int $appointmentId, ?User $receptionist = null): PatientVisitCheckInResult
    {
        $receptionist ??= Auth::user();

        if (! $receptionist instanceof User) {
            return PatientVisitCheckInResult::failed(
                'unauthenticated',
                'An authenticated receptionist is required to check in an appointment.'
            );
        }

        $confirmedStatus = $this->appointmentStatusResolver->resolveStatus(
            self::CONFIRMED_STATUS_KEY
        );
        $waitingStatus = $this->visitStatusResolver->resolveWaiting();

        return $this->patientVisits->transaction(function () use (
            $appointmentId,
            $receptionist,
            $confirmedStatus,
            $waitingStatus
        ): PatientVisitCheckInResult {
            $appointment = $this->patientVisits->lockAppointmentForCheckIn($appointmentId);

            if ($appointment === null) {
                return PatientVisitCheckInResult::failed(
                    'appointment_not_found',
                    'The appointment no longer exists.'
                );
            }

            if ((int) $appointment->status_option_id !== (int) $confirmedStatus->getKey()) {
                return PatientVisitCheckInResult::failed(
                    'invalid_appointment_status',
                    'Only confirmed appointments can be checked in.'
                );
            }

            $doctor = $this->patientVisits->lockDoctorProfile(
                (int) $appointment->doctor_profile_id
            );

            if ($doctor === null) {
                return PatientVisitCheckInResult::failed(
                    'doctor_missing',
                    'The doctor for this appointment no longer exists.'
                );
            }

            // This is intentionally the first non-locking read in the
            // transaction. It runs after the doctor lock, so a concurrent
            // check-in that committed while we waited is visible to the
            // queue-number query below on repeatable-read databases.
            if ($this->patientVisits->findVisitByAppointment($appointment->getKey()) !== null) {
                return PatientVisitCheckInResult::failed(
                    'visit_already_exists',
                    'A patient visit already exists for this appointment.'
                );
            }

            $checkedInAt = now();
            $visitDate = $appointment->appointment_date->toDateString();

            $queueNumber = $this->patientVisits->nextQueueNumber(
                (int) $doctor->getKey(),
                $visitDate
            );

            $visit = $this->patientVisits->createVisit([
                'visit_code' => $this->generateVisitCode(),
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->getKey(),
                'doctor_profile_id' => $doctor->getKey(),
                'visit_date' => $visitDate,
                'queue_number' => $queueNumber,
                'status_option_id' => $waitingStatus->getKey(),
                'checked_in_at' => $checkedInAt,
                'created_by' => $receptionist->getKey(),
            ]);

            $this->patientVisits->markAppointmentCheckedIn($appointment, $checkedInAt);

            return PatientVisitCheckInResult::checkedIn($visit->load('statusOption'));
        });
    }

    private function generateVisitCode(): string
    {
        do {
            $code = 'VIS-'.Str::upper(Str::random(10));
        } while ($this->patientVisits->query()->where('visit_code', $code)->exists());

        return $code;
    }
}
