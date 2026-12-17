<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\GuestAppointmentOtp;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\User;
use App\Notifications\AppointmentConfirmedNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AppointmentConfirmationNotifier
{
    public function afterCommit(callable $callback): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }

    public function appointmentConfirmed(Appointment $appointment): void
    {
        $this->notifyConfirmedAppointment($appointment);
    }

    public function guestRequestConfirmed(
        Appointment $appointment,
        GuestAppointmentPendingBooking $pending,
    ): void {
        try {
            $otp = $pending->otp;
            if ($otp === null
                || $otp->delivery_channel !== GuestAppointmentOtp::DELIVERY_CHANNEL_EMAIL
                || $otp->verified_at === null
                || $pending->normalized_email_hmac === null
                || ! hash_equals((string) $pending->normalized_email_hmac, (string) $otp->delivery_target_hmac)
            ) {
                $this->notifyConfirmedAppointment($appointment, [], false);

                return;
            }

            $guestEmail = $this->validEmail(Crypt::decryptString($otp->delivery_target_encrypted));
            $this->notifyConfirmedAppointment($appointment, $guestEmail ? [$guestEmail] : [], false);
        } catch (Throwable $exception) {
            report($exception);
            $this->notifyConfirmedAppointment($appointment, [], false);
        }
    }

    /**
     * @param array<int, string> $additionalEmails
     */
    private function notifyConfirmedAppointment(
        Appointment $appointment,
        array $additionalEmails = [],
        bool $allowPatientEmail = true,
    ): void
    {
        try {
            $appointment->loadMissing(['statusOption', 'patient.user', 'doctorProfile.staff.user']);

            if ($appointment->statusOption?->key !== 'confirmed' || $appointment->patient === null) {
                return;
            }

            $patient = $appointment->patient;
            $user = $patient->user;
            $details = [
                'appointment_id' => (int) $appointment->getKey(),
                'guest_request_id' => null,
                'dedupe_key' => 'appointment:'.$appointment->getKey().':confirmed',
                'patient_name' => (string) $patient->full_name,
                'doctor_name' => $appointment->doctorProfile?->staff?->user?->name
                    ?: ($appointment->doctorProfile?->staff?->full_name ?: 'Doctor'),
                'appointment_at' => trim(
                    ($appointment->appointment_date?->format('M j, Y') ?? '')
                    .' '.$this->formatTime($appointment->start_time)
                    .' - '.$this->formatTime($appointment->end_time),
                ),
                'appointment_code' => (string) $appointment->appointment_code,
            ];

            if ($user !== null) {
                $this->sendDatabaseNotification($user, $details);
            }

            $emailTargets = $additionalEmails;
            $accountEmail = $this->validEmail($user?->email)
                ?? ($allowPatientEmail ? $this->validEmail($patient->email) : null);
            if ($accountEmail !== null) {
                $emailTargets[] = $accountEmail;
            }

            foreach (array_unique(array_map('strtolower', $emailTargets)) as $email) {
                $this->sendEmail($email, $details);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function sendDatabaseNotification(User $user, array $details): void
    {
        try {
            $alreadySent = $user->notifications()
                ->where('type', AppointmentConfirmedNotification::class)
                ->where('data->dedupe_key', $details['dedupe_key'])
                ->exists();

            if (! $alreadySent) {
                $user->notify(new AppointmentConfirmedNotification($details));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function sendEmail(string $email, array $details): void
    {
        try {
            Notification::route('mail', $email)
                ->notify(new AppointmentConfirmedNotification($details, true));
        } catch (Throwable $exception) {
            report($exception);
        }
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
