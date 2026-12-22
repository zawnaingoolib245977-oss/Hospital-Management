<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentCancelledNotification;
use App\Notifications\InAppAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AppointmentCancellationNotifier
{
    public function afterCommit(callable $callback): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }

    public function appointmentCancelledByPatient(Appointment $appointment, ?User $actor, ?string $reason = null): void
    {
        try {
            $appointment->loadMissing([
                'statusOption',
                'patient.user',
                'doctorProfile.staff.user',
            ]);

            if ($appointment->statusOption?->key !== 'cancelled') {
                return;
            }

            $patient = $appointment->patient;
            $patientUser = $patient?->user;
            if ($patient === null || $patientUser === null || $actor === null) {
                return;
            }

            // Only notify when the logged-in patient cancels their own appointment.
            if ((int) $patientUser->getKey() !== (int) $actor->getKey()) {
                return;
            }

            $email = $this->validEmail($patientUser->email) ?? $this->validEmail($patient->email);
            if ($email === null) {
                return;
            }

            $details = $this->details($appointment, $reason);

            $this->afterCommit(function () use ($appointment, $details, $email, $patientUser): void {
                $eventKey = "appointment:{$appointment->getKey()}:patient-cancelled";
                $emailDedupeKey = $this->dedupeKey((int) $appointment->getKey());

                $fresh = Appointment::query()
                    ->select(['id', 'status_option_id'])
                    ->with('statusOption:id,key')
                    ->find($appointment->getKey());

                if ($fresh?->statusOption?->key !== 'cancelled') {
                    return;
                }

                $patientAlerted = $this->sendInApp($patientUser, $eventKey, $details);
                if (! $patientAlerted) {
                    return;
                }

                $this->sendEmail($email, $emailDedupeKey, $details);
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function details(Appointment $appointment, ?string $reason): array
    {
        $date = $appointment->appointment_date?->format('M j, Y') ?? (string) $appointment->appointment_date;
        $start = substr((string) $appointment->start_time, 0, 5);
        $end = substr((string) $appointment->end_time, 0, 5);
        $appointmentAt = trim($date.' '.$start.($end !== '' ? ' - '.$end : ''));

        $reason = $reason !== null ? trim($reason) : '';
        if ($reason === '') {
            $reason = trim((string) ($appointment->cancellation_reason ?? ''));
        }

        return [
            'appointment_id' => (int) $appointment->getKey(),
            'appointment_code' => (string) $appointment->appointment_code,
            'guest_request_id' => null,
            'patient_name' => $appointment->patient?->full_name ?: 'Patient',
            'doctor_name' => $appointment->doctorProfile?->staff?->name
                ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Doctor'),
            'appointment_at' => $appointmentAt,
            'cancellation_reason' => $reason !== '' ? $reason : null,
        ];
    }

    private function sendInApp(User $user, string $eventKey, array $details): bool
    {
        $exists = $user->notifications()
            ->where('data->event_key', $eventKey)
            ->exists();

        if ($exists) {
            return false;
        }

        $user->notify(new InAppAlert(
            $eventKey,
            'Appointment cancelled',
            'Your appointment '.$details['appointment_code'].' was cancelled. '.
                'Doctor: '.$details['doctor_name'].'. '.
                'Date and time: '.$details['appointment_at'].'. '.
                ($details['cancellation_reason'] ? 'Reason: '.$details['cancellation_reason'].'.' : ''),
            '/profile?tab=overview',
        ));

        return true;
    }

    private function sendEmail(string $email, string $dedupeKey, array $details): void
    {
        $alreadySent = DB::table('notifications')
            ->where('type', AppointmentCancelledNotification::class)
            ->where('data->dedupe_key', $dedupeKey)
            ->exists();

        if ($alreadySent) {
            return;
        }

        Notification::route('mail', $email)->notify(new AppointmentCancelledNotification([
            ...$details,
            'dedupe_key' => $dedupeKey,
        ], emailOnly: true));
    }

    private function dedupeKey(int $appointmentId): string
    {
        return "appointment:{$appointmentId}:patient-cancelled-email";
    }

    private function validEmail(mixed $email): ?string
    {
        if (! is_string($email)) {
            return null;
        }

        $email = trim($email);

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }
}
