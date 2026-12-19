<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\User;
use App\Services\InAppNotifications;

class AppointmentInAppNotifier
{
    public function __construct(private InAppNotifications $notifications) {}

    public function created(Appointment $appointment): void
    {
        $appointment->loadMissing(['patient.user', 'doctorProfile.staff.user', 'statusOption']);
        $this->notifyDoctor($appointment, 'assigned', 'New appointment assigned', 'A new appointment has been assigned to you.');
        if ($appointment->statusOption?->key === 'pending') {
            $this->notifyRoles($appointment, ['Hospital Admin', 'Receptionist'], 'review', 'Appointment request needs review', 'A new appointment request is awaiting review.');
        } elseif ($appointment->statusOption?->key === 'confirmed') {
            $this->notifyRoles($appointment, ['Hospital Admin', 'Receptionist'], 'confirmed', 'Appointment confirmed', 'A new appointment has been confirmed.');
        }
    }

    public function changed(Appointment $appointment, string $status, ?string $reason = null): void
    {
        $appointment->loadMissing(['patient.user', 'doctorProfile.staff.user', 'statusOption']);
        $message = match ($status) {
            'confirmed' => 'The appointment has been confirmed.',
            'rejected' => 'The appointment was rejected. Reason: '.($reason ?? ''),
            'cancelled' => 'The appointment was cancelled. Reason: '.($reason ?? ''),
            default => 'The appointment status changed to '.$status.'.',
        };
        $this->notifyDoctor($appointment, $status, 'Appointment '.$status, $message);
        $this->notifyRoles($appointment, ['Hospital Admin', 'Receptionist'], $status, 'Appointment '.$status, $message);

        if ($status === 'cancelled' && $appointment->patient?->user) {
            $this->send($appointment, $appointment->patient->user, 'patient-cancelled', 'Appointment cancelled', $message);
        }
    }

    public function guestRequestSubmitted(GuestAppointmentPendingBooking $pending): void
    {
        $pending->loadMissing('doctorProfile.staff.user');
        $title = 'Guest appointment request needs review';
        $message = 'A verified guest appointment request is awaiting review.';
        $key = 'guest-request:'.$pending->getKey().':review';
        $date = $pending->appointment_date?->format('M j, Y') ?? '';
        $time = substr((string) $pending->start_time, 0, 5);
        $recipients = User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', ['Hospital Admin', 'Receptionist']))->get();
        $doctor = $pending->doctorProfile?->staff?->user;
        if ($doctor) $recipients->push($doctor);
        foreach ($recipients->unique('id') as $user) {
            $this->notifications->send($user, $key, $title, $message.' '.$date.' at '.$time.'.');
        }
    }

    private function notifyDoctor(Appointment $appointment, string $event, string $title, string $message): void
    {
        $user = $appointment->doctorProfile?->staff?->user;
        if ($user) $this->send($appointment, $user, 'doctor-'.$event, $title, $message);
    }

    private function notifyRoles(Appointment $appointment, array $roles, string $event, string $title, string $message): void
    {
        User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->get()->each(fn (User $user) => $this->send($appointment, $user, 'staff-'.$event, $title, $message));
    }

    private function send(Appointment $appointment, User $user, string $event, string $title, string $message): void
    {
        $key = 'appointment:'.$appointment->getKey().':'.$event;
        $date = $appointment->appointment_date?->format('M j, Y') ?? '';
        $time = substr((string) $appointment->start_time, 0, 5);
        $this->notifications->send($user, $key, $title, $message.' '.$date.' at '.$time.'.');
    }
}
