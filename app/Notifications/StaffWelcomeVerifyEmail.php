<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffWelcomeVerifyEmail extends Notification
{
    public function __construct(private string $temporaryPassword) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to ZENVORA — Your Temporary Password')
            ->greeting('Welcome to ZENVORA')
            ->line('Your staff account has been created.')
            ->line('Temporary password: '.$this->temporaryPassword)
            ->line('Log in to ZENVORA using your email address and temporary password.')
            ->line('You will be required to change the temporary password after login.')
            ->action('Log in to ZENVORA', route('login'));
    }
}
