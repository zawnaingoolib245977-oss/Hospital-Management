<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GuestAppointmentOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $otp)
    {
    }

    public function build(): self
    {
        $websiteName = app(\App\Services\WebsiteSettings::class)->current()['website_name'];
        return $this->subject('Your '.$websiteName.' appointment verification code')
            ->markdown('emails.guest-appointment-otp');
    }
}
