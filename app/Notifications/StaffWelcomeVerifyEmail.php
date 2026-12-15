<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class StaffWelcomeVerifyEmail extends VerifyEmail
{
    public function __construct(private string $temporaryPassword) {}

    public function toMail($notifiable): MailMessage
    {
        if ($notifiable->hasRole('Doctor')) {
            return (new MailMessage)
                ->subject('Welcome to ZENVORA — Your Temporary Password')
                ->greeting('Welcome to ZENVORA')
                ->line('Your doctor account has been created.')
                ->line('Temporary password: '.$this->temporaryPassword)
                ->line('Use this temporary password for your first login.')
                ->line('You will be required to change the temporary password after login.');
        }

        return (new MailMessage)
            ->subject('Welcome to ZENVORA — Verify Your Account')
            ->greeting('Welcome to ZENVORA')
            ->line('Your staff account has been created.')
            ->line('Temporary password: '.$this->temporaryPassword)
            ->line('Verify your email address and use this temporary password for your first login.')
            ->line('You will be required to change the temporary password after login.')
            ->action('Verify Email Address', $this->verificationUrl($notifiable));
    }
}
