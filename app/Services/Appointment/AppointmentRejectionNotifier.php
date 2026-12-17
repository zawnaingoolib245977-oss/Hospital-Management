<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\GuestAppointmentOtp;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\User;
use App\Notifications\AppointmentRejectedNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AppointmentRejectionNotifier
{
    public function afterCommit(callable $callback): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }

    public function appointmentRejected(Appointment $appointment, string $reason): void
    {
        try {
            $appointment->loadMissing([
                'statusOption',
                'patient.user',
                'doctorProfile.staff.user',
            ]);

            if ($appointment->statusOption?->key !== 'rejected') {
                return;
            }

            $patient = $appointment->patient;
            if ($patient === null) {
                return;
            }

            $user = $patient->user;
            $email = $this->validEmail($patient->email) ?? $this->validEmail($user?->email);
            $details = $this->appointmentDetails(
                (int) $appointment->getKey(),
                $patient->full_name,
                $appointment->doctorProfile?->staff?->user?->name
                    ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Doctor'),
                $appointment->appointment_date?->format('M j, Y') ?? '',
                $appointment->start_time,
                $appointment->end_time,
                $reason,
            );

            if ($user !== null && in_array($appointment->booking_channel, ['patient', 'receptionist'], true)) {
                $this->sendDatabaseNotification($user, $details);
            }

            if ($email !== null) {
                $this->sendEmail($email, $details);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function guestRequestRejected(GuestAppointmentPendingBooking $pending): void
    {
        try {
            $otp = $pending->otp;
            if ($otp === null
                || $otp->delivery_channel !== GuestAppointmentOtp::DELIVERY_CHANNEL_EMAIL
                || $otp->verified_at === null
                || $pending->normalized_email_hmac === null
                || ! hash_equals((string) $pending->normalized_email_hmac, (string) $otp->delivery_target_hmac)
            ) {
                return;
            }

            $email = $this->validEmail(Crypt::decryptString($otp->delivery_target_encrypted));
            if ($email === null) {
                return;
            }

            $pending->loadMissing('doctorProfile.staff.user');
            $details = $this->appointmentDetails(
                null,
                (string) $pending->submitted_full_name,
                $pending->doctorProfile?->staff?->user?->name
                    ?: ($pending->doctorProfile?->staff?->full_name ?: 'Doctor'),
                $pending->appointment_date?->format('M j, Y') ?? '',
                $pending->start_time,
                $pending->end_time,
                (string) $pending->rejection_reason,
                (int) $pending->getKey(),
            );

            $this->sendEmail($email, $details);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function sendDatabaseNotification(User $user, array $details): void
    {
        try {
            $alreadySent = $user->notifications()
                ->where('type', AppointmentRejectedNotification::class)
                ->where('data->dedupe_key', $details['dedupe_key'])
                ->exists();

            if (! $alreadySent) {
                $user->notify(new AppointmentRejectedNotification($details));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function sendEmail(string $email, array $details): void
    {
        try {
            Notification::route('mail', $email)
                ->notify(new AppointmentRejectedNotification($details, true));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function appointmentDetails(
        ?int $appointmentId,
        string $patientName,
        string $doctorName,
        string $date,
        string $start,
        string $end,
        string $reason,
        ?int $guestRequestId = null,
    ): array {
        return [
            'appointment_id' => $appointmentId,
            'guest_request_id' => $guestRequestId,
            'dedupe_key' => $appointmentId !== null
                ? 'appointment:'.$appointmentId.':rejected'
                : 'guest-request:'.$guestRequestId.':rejected',
            'patient_name' => $patientName,
            'doctor_name' => $doctorName,
            'appointment_at' => trim($date.' '.$this->formatTime($start).' - '.$this->formatTime($end)),
            'rejection_reason' => $reason,
        ];
    }

    private function formatTime(string $value): string
    {
        return \Illuminate\Support\Carbon::parse($value)->format('g:i A');
    }

    private function validEmail(?string $email): ?string
    {
        $email = trim((string) $email);

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }
}
