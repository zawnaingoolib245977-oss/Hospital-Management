<?php

namespace App\Services\Appointment;

use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\DoctorUnavailability;
use App\Models\HospitalHoliday;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

class DoctorAvailabilityService
{
    /**
     * Reason codes ordered by how specific the failure is for a candidate schedule.
     *
     * @var array<string, int>
     */
    private const SCHEDULE_FAILURE_PRIORITY = [
        'outside_schedule' => 1,
        'invalid_slot_duration' => 2,
        'slot_misaligned' => 3,
        'break' => 4,
    ];

    public function check(
        DoctorProfile $doctor,
        CarbonInterface $appointmentDate,
        string $startTime,
        string $endTime
    ): DoctorAvailabilityResult {
        $timezone = $this->hospitalTimezone();

        $startSeconds = $this->parseTimeToSeconds($startTime, 'start');
        $endSeconds = $this->parseTimeToSeconds($endTime, 'end');

        if ($startSeconds >= $endSeconds) {
            throw new InvalidArgumentException(
                'Appointment start time must be before the appointment end time.'
            );
        }

        // Keep the supplied calendar date as a hospital-local date. Building the
        // datetime in the hospital timezone must not shift the date component.
        $date = $appointmentDate->format('Y-m-d');

        $requestedStart = $this->wallClockDateTime($date, $startSeconds, $timezone);
        $requestedEnd = $this->wallClockDateTime($date, $endSeconds, $timezone);

        $eligibilityFailure = $this->checkEligibility($doctor);

        if ($eligibilityFailure !== null) {
            return $this->unavailable($eligibilityFailure);
        }

        if ($this->hasActiveHoliday($date)) {
            return $this->unavailable('holiday');
        }

        $dayOfWeek = CarbonImmutable::parse($date, $timezone)->dayOfWeek;

        $overrides = DoctorScheduleOverride::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->whereDate('date', $date)
            ->orderBy('start_time')
            ->get();
        $weeklySchedules = $this->weeklySchedules($doctor, $dayOfWeek);
        $schedules = $weeklySchedules->concat($this->overridesAsSchedules($overrides));

        if ($schedules->isEmpty()) {
            return $this->unavailable('no_schedule');
        }

        $scheduleFailure = $this->evaluateSchedules($schedules, $startSeconds, $endSeconds);

        // Recurring breaks remain restrictions on their associated weekly slots,
        // even when the date's working hours are overridden.
        if ($scheduleFailure === null && $overrides->isNotEmpty()) {
            $weeklyFailure = $this->evaluateSchedules($weeklySchedules, $startSeconds, $endSeconds);
            if ($weeklyFailure === 'break') {
                $scheduleFailure = 'break';
            }
        }

        if ($scheduleFailure !== null) {
            return $this->unavailable($scheduleFailure);
        }

        foreach ($this->activeUnavailabilities($doctor) as $unavailability) {
            try {
                $unavailableStart = $this->fromStoredDateTime($unavailability->start_datetime, $timezone);
                $unavailableEnd = $this->fromStoredDateTime($unavailability->end_datetime, $timezone);
            } catch (InvalidArgumentException) {
                continue;
            }

            if ($unavailableEnd <= $unavailableStart) {
                continue;
            }

            if ($requestedStart < $unavailableEnd && $requestedEnd > $unavailableStart) {
                return $this->unavailable('unavailability');
            }
        }

        return DoctorAvailabilityResult::available();
    }

    /** @return Collection<int, DoctorSchedule> */
    public function schedulesForDate(DoctorProfile $doctor, CarbonInterface $date): Collection
    {
        $dateString = $date->format('Y-m-d');
        $overrides = DoctorScheduleOverride::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->whereDate('date', $dateString)
            ->orderBy('start_time')
            ->get();

        $weeklySchedules = $this->weeklySchedules(
            $doctor,
            CarbonImmutable::parse($dateString, $this->hospitalTimezone())->dayOfWeek,
        );

        return $weeklySchedules->concat($this->overridesAsSchedules($overrides));
    }

    private function weeklySchedules(DoctorProfile $doctor, int $dayOfWeek): Collection
    {
        return DoctorSchedule::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->with('breaks')
            ->get();
    }

    /** @return Collection<int, DoctorSchedule> */
    private function overridesAsSchedules(Collection $overrides): Collection
    {
        return $overrides->map(function (DoctorScheduleOverride $override): DoctorSchedule {
            $schedule = new DoctorSchedule([
                'start_time' => $override->start_time,
                'end_time' => $override->end_time,
                'slot_duration_minutes' => $override->slot_duration_minutes,
                'is_active' => true,
            ]);
            $schedule->setRelation('breaks', new Collection);

            return $schedule;
        });
    }

    private function checkEligibility(DoctorProfile $doctor): ?string
    {
        $doctor->loadMissing([
            'staff.user',
            'staff.employmentStatusOption.category',
            'staff.department.statusOption.category',
        ]);

        $staff = $doctor->staff;

        if ($staff === null) {
            return 'staff_missing';
        }

        $employmentStatus = $staff->employmentStatusOption;

        if ($employmentStatus === null) {
            return 'staff_status_missing';
        }

        if (
            $employmentStatus->category?->key !== 'status'
            || $employmentStatus->key !== 'active'
            || ! $employmentStatus->is_active
        ) {
            return 'staff_inactive';
        }

        $department = $staff->department;

        if ($department === null) {
            return 'department_missing';
        }

        $departmentStatus = $department->statusOption;

        if (
            $departmentStatus === null
            || $departmentStatus->category?->key !== 'status'
            || $departmentStatus->key !== 'active'
            || ! $departmentStatus->is_active
        ) {
            return 'department_inactive';
        }

        if ($staff->user_id !== null) {
            $user = $staff->user;

            if ($user === null || ! $user->is_active) {
                return 'user_inactive';
            }
        }

        return null;
    }

    private function hasActiveHoliday(string $date): bool
    {
        return HospitalHoliday::query()
            ->whereDate('holiday_date', $date)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @param  Collection<int, DoctorSchedule>  $schedules
     */
    private function evaluateSchedules(Collection $schedules, int $startSeconds, int $endSeconds): ?string
    {
        $failure = null;

        foreach ($schedules as $schedule) {
            $candidateFailure = $this->evaluateSchedule($schedule, $startSeconds, $endSeconds);

            if ($candidateFailure === null) {
                return null;
            }

            if (
                $failure === null
                || self::SCHEDULE_FAILURE_PRIORITY[$candidateFailure] > self::SCHEDULE_FAILURE_PRIORITY[$failure]
            ) {
                $failure = $candidateFailure;
            }
        }

        return $failure;
    }

    private function evaluateSchedule(DoctorSchedule $schedule, int $startSeconds, int $endSeconds): ?string
    {
        $slotDuration = (int) $schedule->slot_duration_minutes;

        if ($slotDuration <= 0) {
            return 'invalid_slot_duration';
        }

        try {
            $scheduleStart = $this->parseTimeToSeconds((string) $schedule->start_time, 'schedule start');
            $scheduleEnd = $this->parseTimeToSeconds((string) $schedule->end_time, 'schedule end');
        } catch (InvalidArgumentException) {
            return 'outside_schedule';
        }

        if ($startSeconds < $scheduleStart || $endSeconds > $scheduleEnd) {
            return 'outside_schedule';
        }

        $slotSeconds = $slotDuration * 60;

        if (($endSeconds - $startSeconds) !== $slotSeconds) {
            return 'slot_misaligned';
        }

        if (($startSeconds - $scheduleStart) % $slotSeconds !== 0) {
            return 'slot_misaligned';
        }

        foreach ($schedule->breaks as $break) {
            try {
                $breakStart = $this->parseTimeToSeconds((string) $break->break_start_time, 'break start');
                $breakEnd = $this->parseTimeToSeconds((string) $break->break_end_time, 'break end');
            } catch (InvalidArgumentException) {
                continue;
            }

            if ($breakEnd <= $breakStart) {
                continue;
            }

            // Half-open overlap: touched boundaries are allowed.
            if ($startSeconds < $breakEnd && $endSeconds > $breakStart) {
                return 'break';
            }
        }

        return null;
    }

    /**
     * @return Collection<int, DoctorUnavailability>
     */
    private function activeUnavailabilities(DoctorProfile $doctor): Collection
    {
        return DoctorUnavailability::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->where('is_active', true)
            ->get();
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

    private function wallClockDateTime(string $date, int $secondsOfDay, string $timezone): CarbonImmutable
    {
        $value = CarbonImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $date.' '.$this->secondsToTime($secondsOfDay),
            $timezone
        );

        if ($value === false) {
            throw new InvalidArgumentException('Unable to build the appointment date and time.');
        }

        return $value;
    }

    private function fromStoredDateTime(mixed $value, string $timezone): CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            // The stored value is a hospital-local wall-clock value. Formatting it
            // in its own timezone preserves the wall clock without converting it.
            $wallClock = $value->format('Y-m-d H:i:s');
        } else {
            $wallClock = (string) $value;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d H:i:s', $wallClock, $timezone);

        if ($parsed === false) {
            throw new InvalidArgumentException('Invalid stored datetime value.');
        }

        return $parsed;
    }

    private function secondsToTime(int $seconds): string
    {
        return sprintf(
            '%02d:%02d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60),
            $seconds % 60
        );
    }

    private function unavailable(string $reasonCode): DoctorAvailabilityResult
    {
        return DoctorAvailabilityResult::unavailable(
            $reasonCode,
            $this->messageFor($reasonCode)
        );
    }

    private function messageFor(string $reasonCode): string
    {
        return match ($reasonCode) {
            'staff_missing' => 'The doctor is not linked to a staff record.',
            'staff_status_missing' => 'The doctor staff record has no employment status.',
            'staff_inactive' => 'The doctor is not active.',
            'department_missing' => 'The doctor is not assigned to a department.',
            'department_inactive' => 'The doctor department is not active.',
            'user_inactive' => 'The linked user account is not active.',
            'holiday' => 'The hospital is closed on the requested date.',
            'no_schedule' => 'The doctor has no active schedule for the requested weekday.',
            'outside_schedule' => 'The requested time is outside the doctor schedule.',
            'slot_misaligned' => 'The requested time does not match an available slot.',
            'invalid_slot_duration' => 'The doctor schedule has an invalid slot duration.',
            'break' => 'The requested time overlaps a doctor schedule break.',
            'unavailability' => 'The doctor is unavailable at the requested time.',
            default => 'The doctor is not available.',
        };
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }
}
