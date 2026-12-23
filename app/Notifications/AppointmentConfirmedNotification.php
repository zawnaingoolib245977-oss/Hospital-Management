<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly array $details,
        private readonly bool $emailOnly = false,
    ) {
    }

    public function via(object $notifiable): array
    {
        return $this->emailOnly ? ['mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $websiteName = app(\App\Services\WebsiteSettings::class)->current()['website_name'];
        return (new MailMessage)
            ->subject('Appointment Confirmed')
            ->greeting('Hello '.$this->details['patient_name'].',')
            ->line('Your appointment has been confirmed.')
            ->line('Doctor: '.$this->details['doctor_name'])
            ->line('Date and time: '.$this->details['appointment_at'])
            ->line('Appointment reference: '.$this->details['appointment_code'])
            ->salutation($websiteName);
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            ...$this->details,
            'title' => 'Appointment Confirmed',
            'message' => 'Your appointment has been confirmed.',
        ];
    }
}
