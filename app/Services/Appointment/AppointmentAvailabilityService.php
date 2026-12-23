<?php

namespace App\Services\Appointment;

use App\Models\DoctorProfile;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use InvalidArgumentException;

class AppointmentAvailabilityService
{
    private DoctorAvailabilityService $availabilityService;

    private AppointmentSlotConflictChecker $conflictChecker;

    public function __construct(
        ?DoctorAvailabilityService $availabilityService = null,
        ?AppointmentSlotConflictChecker $conflictChecker = null,
    ) {
        $this->availabilityService = $availabilityService ?? new DoctorAvailabilityService;
        $this->conflictChecker = $conflictChecker ?? new AppointmentSlotConflictChecker;
    }

    /**
     * @return array<int, string>
     */
    public function availableDates(
        DoctorProfile $doctor,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?int $patientId = null,
        bool $includeUnavailable = false,
    ): array {
        $timezone = $this->hospitalTimezone();
        $start = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $startDate->format('Y-m-d'),
            $timezone,
        );
        $end = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $endDate->format('Y-m-d'),
            $timezone,
        );

        if ($start === false || $end === false) {
            throw new InvalidArgumentException('The available date range is invalid.');
        }

        if ($start->greaterThan($end)) {
            throw new InvalidArgumentException('The available date range start must be before or equal to its end.');
        }

        $dates = [];

        for ($date = $start; $date->lessThanOrEqualTo($end); $date = $date->addDay()) {
            $slots = $this->availableSlots($doctor, $date, $patientId, null, $includeUnavailable);
            if ($slots !== []) {
                $dates[] = $date->format('Y-m-d');
            }
        }

        return $dates;
    }

    /**
     * @return array<int, array{start_time: string, end_time: string}>
     */
    public function availableSlots(
        DoctorProfile $doctor,
        CarbonInterface $appointmentDate,
        ?int $patientId = null,
        ?int $excludeGuestPendingBookingId = null,
        bool $includeUnavailable = false,
    ): array {
        $timezone = $this->hospitalTimezone();
        $date = $appointmentDate->format('Y-m-d');
        $schedules = $this->availabilityService->schedulesForDate($doctor, $appointmentDate);

        $slots = [];
        $today = CarbonImmutable::now($timezone)->toDateString();
        $now = CarbonImmutable::now($timezone);

        foreach ($schedules as $schedule) {
            $slotDuration = (int) $schedule->slot_duration_minutes;

            if ($slotDuration <= 0) {
                continue;
            }

            try {
                $scheduleStart = $this->parseTimeToSeconds((string) $schedule->start_time, 'schedule start');
                $scheduleEnd = $this->parseTimeToSeconds((string) $schedule->end_time, 'schedule end');
            } catch (InvalidArgumentException) {
                continue;
            }

            if ($scheduleStart >= $scheduleEnd) {
                continue;
            }

            $slotSeconds = $slotDuration * 60;

            for (
                $candidateStart = $scheduleStart;
                $candidateStart + $slotSeconds <= $scheduleEnd;
                $candidateStart += $slotSeconds
            ) {
                $candidateEnd = $candidateStart + $slotSeconds;
                $startTime = $this->secondsToTime($candidateStart);
                $endTime = $this->secondsToTime($candidateEnd);

                $isPast = (
                    $date === $today
                    && $this->wallClockDateTime($date, $candidateStart, $timezone)->lessThanOrEqualTo($now)
                );

                if ($isPast && ! $includeUnavailable) {
                    continue;
                }

                $status = $isPast ? 'past' : 'available';
                $reason = $isPast ? 'past_appointment_time' : null;

                $availability = $isPast ? null : $this->availabilityService->check(
                    $doctor,
                    $appointmentDate,
                    $startTime,
                    $endTime,
                );

                if ($availability !== null && ! $availability->available) {
                    if (! $includeUnavailable) {
                        continue;
                    }
                    $status = 'unavailable';
                    $reason = $availability->reasonCode;
                }

                $conflict = $status === 'available' ? $this->conflictChecker->check(
                    $doctor,
                    $appointmentDate,
                    $startTime,
                    $endTime,
                    $patientId,
                    null,
                    $excludeGuestPendingBookingId,
                ) : null;

                if ($conflict?->hasConflict) {
                    if (! $includeUnavailable) {
                        continue;
                    }
                    $status = 'booked';
                    $reason = $conflict->reasonCode;
                }

                $overlapsGeneratedSlot = collect($slots)->contains(function (array $slot) use ($candidateStart, $candidateEnd): bool {
                    $existingStart = $this->parseTimeToSeconds($slot['start_time'], 'existing slot start');
                    $existingEnd = $this->parseTimeToSeconds($slot['end_time'], 'existing slot end');

                    return $candidateStart < $existingEnd && $candidateEnd > $existingStart;
                });
                if ($overlapsGeneratedSlot) {
                    continue;
                }

                if (! $includeUnavailable && $status !== 'available') {
                    continue;
                }

                $slots[$startTime.'|'.$endTime] = [
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    ...($includeUnavailable ? [
                        'available' => $status === 'available',
                        'status' => $status,
                        'reason' => $reason,
                    ] : []),
                ];
            }
        }

        ksort($slots);

        return array_values($slots);
    }

    private function parseTimeToSeconds(string $value, string $label): int
    {
        $value = trim($value);

        foreach (['H:i:s', 'H:i'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat('!'.$format, $value);

            if ($parsed === false) {
                continue;
            }

            $errors = DateTimeImmutable::getLastErrors();

            if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
                continue;
            }

            return ((int) $parsed->format('H')) * 3600
                + ((int) $parsed->format('i')) * 60
                + (int) $parsed->format('s');
        }

        throw new InvalidArgumentException(
            "Invalid {$label} time [{$value}]. Expected H:i or H:i:s."
        );
    }

    private function secondsToTime(int $seconds): string
    {
        return sprintf(
            '%02d:%02d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60),
            $seconds % 60,
        );
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }

    private function wallClockDateTime(string $date, int $secondsOfDay, string $timezone): CarbonImmutable
    {
        $value = CarbonImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $date.' '.$this->secondsToTime($secondsOfDay),
            $timezone,
        );

        if ($value === false) {
            throw new InvalidArgumentException('Unable to build the appointment date and time.');
        }

        return $value;
    }
}
