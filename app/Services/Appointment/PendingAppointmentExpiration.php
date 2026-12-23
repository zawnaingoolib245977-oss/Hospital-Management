<?php

namespace App\Services\Appointment;

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Shared cutoff rules for scheduled expiration and slot availability. */
class PendingAppointmentExpiration
{
    public function hasScheduledEndPassed(Appointment $appointment, ?CarbonInterface $currentTime = null): bool
    {
        $timezone = $this->hospitalTimezone();
        $now = $currentTime !== null
            ? CarbonImmutable::instance($currentTime)->setTimezone($timezone)
            : CarbonImmutable::now($timezone);

        try {
            $scheduledEnd = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $appointment->appointment_date->format('Y-m-d').' '.(string) $appointment->end_time,
                $timezone,
            );
        } catch (\Throwable) {
            return false;
        }

        return $scheduledEnd !== false && $now->greaterThanOrEqualTo($scheduledEnd);
    }

    public function isExpired(Appointment $appointment, ?CarbonInterface $currentTime = null): bool
    {
        $timezone = $this->hospitalTimezone();
        $now = $currentTime !== null
            ? CarbonImmutable::instance($currentTime)->setTimezone($timezone)
            : CarbonImmutable::now($timezone);

        $createdAt = $appointment->created_at;
        if ($createdAt !== null) {
            $createdAt = CarbonImmutable::instance($createdAt)->setTimezone($timezone);

            if ($now->greaterThanOrEqualTo($createdAt->addHours(24))) {
                return true;
            }
        }

        try {
            $scheduledEnd = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $appointment->appointment_date->format('Y-m-d').' '.(string) $appointment->end_time,
                $timezone,
            );
        } catch (\Throwable) {
            return false;
        }

        return $scheduledEnd !== false && $now->greaterThanOrEqualTo($scheduledEnd);
    }

    public function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }
}
