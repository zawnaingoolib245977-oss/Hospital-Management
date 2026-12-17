<?php

namespace Tests\Feature;

use App\Mail\GuestAppointmentOtpMail;
use App\Mail\VerificationCodeMail;
use App\Notifications\AppointmentConfirmedNotification;
use App\Notifications\StaffWelcomeVerifyEmail;
use Tests\TestCase;

class EmailBrandingTest extends TestCase
{
    public function test_email_templates_use_the_shared_zenvora_branding(): void
    {
        config(['app.name' => 'Hospital Management System']);

        $guestOtpHtml = (new GuestAppointmentOtpMail('123456'))->render();
        $verificationHtml = (new VerificationCodeMail('654321'))->render();
        $welcomeMail = (new StaffWelcomeVerifyEmail('Temporary-Password'))
            ->toMail(new \stdClass);
        $welcomeHtml = $welcomeMail->render();
        $confirmationMail = (new AppointmentConfirmedNotification([
            'patient_name' => 'Test Patient',
            'doctor_name' => 'Dr. Test',
            'appointment_at' => 'Dec 17, 2026 9:00 AM - 9:30 AM',
            'appointment_code' => 'APT-TEST',
        ]))->toMail(new \stdClass);
        $confirmationHtml = $confirmationMail->render();

        foreach ([$guestOtpHtml, $verificationHtml, $welcomeHtml, $confirmationHtml] as $html) {
            $this->assertStringContainsString('ZENVORA', $html);
            $this->assertStringNotContainsString('Hospital Management System', $html);
        }

        $this->assertStringContainsString('123456', $guestOtpHtml);
        $this->assertStringContainsString('654321', $verificationHtml);
        $this->assertSame('ZENVORA', config('mail.from.name'));
        $this->assertSame('Appointment Confirmed', $confirmationMail->subject);
    }
}
