<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentCancelledNotification extends Notification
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
        $mail = (new MailMessage)
            ->subject('Appointment Cancelled')
            ->greeting('Hello '.$this->details['patient_name'].',')
            ->line('Your appointment has been cancelled.')
            ->line('Appointment reference: '.$this->details['appointment_code'])
            ->line('Doctor: '.$this->details['doctor_name'])
            ->line('Date and time: '.$this->details['appointment_at']);

        $reason = trim((string) ($this->details['cancellation_reason'] ?? ''));
        if ($reason !== '') {
            $mail->line('Cancellation reason: '.$reason);
        }

        return $mail->salutation($websiteName);
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            ...$this->details,
            'title' => 'Appointment Cancelled',
            'message' => 'Your appointment has been cancelled.',
        ];
    }
}
