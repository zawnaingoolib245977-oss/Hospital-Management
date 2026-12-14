<?php

namespace App\Services;

use App\Contracts\DoctorScheduleInterface;
use App\Models\Appointment;
use App\Models\DoctorScheduleHistory;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleBreak;
use App\Models\DoctorUnavailability;
use App\Services\AppointmentStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorSchedules extends Common
{
    public function __construct(
        protected DoctorScheduleInterface $doctorSchedule,
        private AppointmentStatusResolver $appointmentStatuses,
    )
    {
        parent::__construct($doctorSchedule);
    }

    public function forDoctor(DoctorProfile $doctor)
    {
        return $this->doctorSchedule->query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->with('breaks')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    public function paginatedHistory(array $filters = []): LengthAwarePaginator
    {
        $query = DoctorScheduleHistory::query()
            ->with('changedBy')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');

        if (! empty($filters['record_type'])) {
            $query->where('record_type', $filters['record_type']);
        }

        if (! empty($filters['action'])) {
            $actions = match ($filters['action']) {
                'created' => ['created'],
                'updated' => ['updated', 'deactivated', 'reactivated'],
                'deleted' => ['removed', 'deleted'],
                default => [],
            };
            $query->whereIn('action', $actions);
        }

        if (! empty($filters['doctor_profile_id'])) {
            $this->filterHistoryByDoctor($query, (int) $filters['doctor_profile_id']);
        }

        $history = $query->paginate(25)->withQueryString();
        $history->getCollection()->each(function (DoctorScheduleHistory $entry): void {
            [$doctorName, $doctorId] = $this->resolveHistoryDoctor($entry);
            $entry->setAttribute('doctor_name', $doctorName);
            $entry->setAttribute('doctor_profile_id', $doctorId);
        });

        return $history;
    }

    public function historyDoctorOptions()
    {
        return DoctorProfile::query()
            ->with(['staff.user'])
            ->orderBy('id')
            ->get()
            ->map(fn (DoctorProfile $doctor): array => [
                'id' => $doctor->getKey(),
                'name' => $doctor->staff?->user?->name ?: ($doctor->staff?->full_name ?: 'Doctor '.$doctor->getKey()),
            ]);
    }

    private function filterHistoryByDoctor(Builder $query, int $doctorProfileId): void
    {
        $scheduleIds = DoctorSchedule::query()
            ->where('doctor_profile_id', $doctorProfileId)
            ->pluck('id');
        $breakIds = DoctorScheduleBreak::query()
            ->whereIn('doctor_schedule_id', $scheduleIds)
            ->pluck('id');
        $unavailabilityIds = DoctorUnavailability::query()
            ->where('doctor_profile_id', $doctorProfileId)
            ->pluck('id');

        $query->where(function (Builder $records) use ($doctorProfileId, $scheduleIds, $breakIds, $unavailabilityIds): void {
            $records->where(function (Builder $schedule) use ($doctorProfileId): void {
                $schedule->where('record_type', 'schedule')
                    ->where(function (Builder $snapshot) use ($doctorProfileId): void {
                        $snapshot->where('before_values->doctor_profile_id', $doctorProfileId)
                            ->orWhere('after_values->doctor_profile_id', $doctorProfileId);
                    });
            })->orWhere(function (Builder $break) use ($scheduleIds, $breakIds): void {
                $break->where('record_type', 'break')
                    ->where(function (Builder $snapshot) use ($scheduleIds, $breakIds): void {
                        $snapshot->whereIn('record_id', $breakIds)
                            ->orWhereIn('before_values->doctor_schedule_id', $scheduleIds)
                            ->orWhereIn('after_values->doctor_schedule_id', $scheduleIds);
                    });
            })->orWhere(function (Builder $unavailability) use ($doctorProfileId, $unavailabilityIds): void {
                $unavailability->where('record_type', 'unavailability')
                    ->where(function (Builder $snapshot) use ($doctorProfileId, $unavailabilityIds): void {
                        $snapshot->whereIn('record_id', $unavailabilityIds)
                            ->orWhere('before_values->doctor_profile_id', $doctorProfileId)
                            ->orWhere('after_values->doctor_profile_id', $doctorProfileId);
                    });
            });
        });
    }

    /** @return array{0: string, 1: ?int} */
    private function resolveHistoryDoctor(DoctorScheduleHistory $entry): array
    {
        $before = $entry->before_values ?? [];
        $after = $entry->after_values ?? [];
        $doctor = null;
        $doctorId = null;

        if ($entry->record_type === 'schedule') {
            $schedule = DoctorSchedule::query()->with('doctorProfile.staff.user')->find($entry->record_id);
            $doctor = $schedule?->doctorProfile;
            $doctorId = $schedule?->doctor_profile_id ?? ($before['doctor_profile_id'] ?? $after['doctor_profile_id'] ?? null);
        } elseif ($entry->record_type === 'break') {
            $break = DoctorScheduleBreak::query()->with('doctorSchedule.doctorProfile.staff.user')->find($entry->record_id);
            $scheduleId = $break?->doctor_schedule_id ?? ($before['doctor_schedule_id'] ?? $after['doctor_schedule_id'] ?? null);
            $schedule = $scheduleId ? DoctorSchedule::query()->with('doctorProfile.staff.user')->find($scheduleId) : null;
            $doctor = $break?->doctorSchedule?->doctorProfile ?? $schedule?->doctorProfile;
            $doctorId = $doctor?->getKey();
        } elseif ($entry->record_type === 'unavailability') {
            $unavailability = DoctorUnavailability::query()->with('doctorProfile.staff.user')->find($entry->record_id);
            $doctor = $unavailability?->doctorProfile;
            $doctorId = $unavailability?->doctor_profile_id ?? ($before['doctor_profile_id'] ?? $after['doctor_profile_id'] ?? null);
        }

        if ($doctorId !== null && $doctor === null) {
            $doctor = DoctorProfile::query()->with('staff.user')->find($doctorId);
        }

        $name = $doctor?->staff?->user?->name ?: $doctor?->staff?->full_name;

        return [$name ?: ($doctorId ? 'Unknown Doctor #'.$doctorId : 'Unknown Doctor'), $doctorId ? (int) $doctorId : null];
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $doctor = DoctorProfile::query()
                ->whereKey((int) $data['doctor_profile_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertNoOverlap(
                $doctor,
                (int) $data['day_of_week'],
                (string) $data['start_time'],
                (string) $data['end_time'],
            );

            $data['is_active'] = isset($data['is_active'])
                ? (bool) $data['is_active']
                : true;

            $schedule = $this->doctorSchedule->create($data);
            $this->recordHistory('schedule', $schedule, 'created', null, $schedule->getAttributes());

            return $schedule;
        });
    }

    public function update(int $id, array $data): Model
    {
        $schedule = $this->doctorSchedule->query()->findOrFail($id);

        return DB::transaction(function () use ($id, $data, $schedule): Model {
            $doctor = DoctorProfile::query()
                ->whereKey($schedule->doctor_profile_id)
                ->lockForUpdate()
                ->firstOrFail();
            $schedule = DoctorSchedule::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            $this->assertNoOverlap(
                $doctor,
                (int) $data['day_of_week'],
                (string) $data['start_time'],
                (string) $data['end_time'],
                $schedule->getKey(),
            );

            $data['is_active'] = isset($data['is_active'])
                ? (bool) $data['is_active']
                : (bool) $schedule->is_active;

            $proposed = $doctor->schedules()->with('breaks')->get()
                ->reject(fn (DoctorSchedule $item) => (int) $item->getKey() === $id)
                ->push(new DoctorSchedule(array_merge($schedule->getAttributes(), $data)));
            $this->assertConfirmedAppointmentsRemainCovered($doctor, $proposed);

            $before = $schedule->getAttributes();
            $updated = $this->doctorSchedule->update($id, $data);
            $this->recordHistory('schedule', $updated, 'updated', $before, $updated->getAttributes());

            return $updated;
        });
    }

    public function setActive(int $id, bool $active): DoctorSchedule
    {
        $schedule = $this->doctorSchedule->query()->findOrFail($id);

        return DB::transaction(function () use ($id, $active, $schedule): DoctorSchedule {
            $doctor = DoctorProfile::query()
                ->whereKey($schedule->doctor_profile_id)
                ->lockForUpdate()
                ->firstOrFail();
            $schedule = DoctorSchedule::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            if (! $active && $schedule->is_active) {
                $proposed = $doctor->schedules()->with('breaks')->get()
                    ->reject(fn (DoctorSchedule $item) => (int) $item->getKey() === $id);
                $this->assertConfirmedAppointmentsRemainCovered($doctor, $proposed);
            }

            $before = $schedule->getAttributes();
            $schedule->update(['is_active' => $active]);
            $this->recordHistory('schedule', $schedule, $active ? 'reactivated' : 'deactivated', $before, $schedule->getAttributes());

            return $schedule->refresh();
        });
    }

    public function createUnavailability(DoctorProfile $doctor, array $data): DoctorUnavailability
    {
        return DB::transaction(function () use ($doctor, $data): DoctorUnavailability {
            $doctor = DoctorProfile::query()->whereKey($doctor->getKey())->lockForUpdate()->firstOrFail();
            $this->assertNoConfirmedAppointmentInRange($doctor, $data['start_datetime'], $data['end_datetime']);

            $unavailability = $doctor->unavailabilities()->create($data + ['is_active' => true]);
            $this->recordHistory('unavailability', $unavailability, 'created', null, $unavailability->getAttributes());

            return $unavailability;
        });
    }

    public function deactivateUnavailability(DoctorProfile $doctor, DoctorUnavailability $unavailability): void
    {
        DB::transaction(function () use ($doctor, $unavailability): void {
            $doctor = DoctorProfile::query()->whereKey($doctor->getKey())->lockForUpdate()->firstOrFail();
            abort_unless((int) $unavailability->doctor_profile_id === (int) $doctor->getKey(), 404);
            $unavailability = DoctorUnavailability::query()->whereKey($unavailability->getKey())->lockForUpdate()->firstOrFail();

            $before = $unavailability->getAttributes();
            $unavailability->update(['is_active' => false]);
            $this->recordHistory('unavailability', $unavailability, 'deactivated', $before, $unavailability->getAttributes());
        });
    }

    public function createBreak(DoctorSchedule $schedule, array $data): DoctorScheduleBreak
    {
        return DB::transaction(function () use ($schedule, $data): DoctorScheduleBreak {
            $doctor = DoctorProfile::query()
                ->whereKey($schedule->doctor_profile_id)
                ->lockForUpdate()
                ->firstOrFail();
            $schedule = DoctorSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();
            abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

            $start = $this->timeToSeconds((string) $data['break_start_time']);
            $end = $this->timeToSeconds((string) $data['break_end_time']);
            $scheduleStart = $this->timeToSeconds((string) $schedule->start_time);
            $scheduleEnd = $this->timeToSeconds((string) $schedule->end_time);

            if ($start < $scheduleStart || $end > $scheduleEnd || $end <= $start) {
                throw ValidationException::withMessages([
                    'break_start_time' => 'The blocked time must fall within this schedule.',
                ]);
            }

            foreach ($schedule->breaks()->lockForUpdate()->get() as $existing) {
                if ($start < $this->timeToSeconds((string) $existing->break_end_time)
                    && $end > $this->timeToSeconds((string) $existing->break_start_time)) {
                    throw ValidationException::withMessages([
                        'break_start_time' => 'This blocked time overlaps an existing blocked time.',
                    ]);
                }
            }

            $confirmedId = (int) $this->appointmentStatuses->resolveStatus('confirmed')->getKey();
            foreach (Appointment::query()
                ->where('doctor_profile_id', $doctor->getKey())
                ->where('status_option_id', $confirmedId)
                ->whereDate('appointment_date', '>=', CarbonImmutable::now($this->hospitalTimezone())->toDateString())
                ->orderBy('appointment_date')
                ->orderBy('start_time')
                ->get(['appointment_date', 'start_time', 'end_time']) as $appointment) {
                if (CarbonImmutable::parse($appointment->appointment_date->toDateString(), $this->hospitalTimezone())->dayOfWeek !== (int) $schedule->day_of_week) {
                    continue;
                }

                if ($this->timeToSeconds((string) $appointment->start_time) < $end
                    && $this->timeToSeconds((string) $appointment->end_time) > $start) {
                    throw ValidationException::withMessages([
                        'break_start_time' => 'This blocked time conflicts with a confirmed appointment on '.$this->formatAppointmentRange($appointment).'. Existing appointments were not changed.',
                    ]);
                }
            }

            $break = $schedule->breaks()->create($data);
            $this->recordHistory('break', $break, 'created', null, $break->getAttributes());

            return $break;
        });
    }

    public function removeBreak(DoctorSchedule $schedule, DoctorScheduleBreak $break): void
    {
        DB::transaction(function () use ($schedule, $break): void {
            $doctor = DoctorProfile::query()
                ->whereKey($schedule->doctor_profile_id)
                ->lockForUpdate()
                ->firstOrFail();
            $schedule = DoctorSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();
            abort_unless((int) $schedule->doctor_profile_id === (int) $doctor->getKey(), 404);

            $break = DoctorScheduleBreak::query()
                ->whereKey($break->getKey())
                ->where('doctor_schedule_id', $schedule->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $before = $break->getAttributes();
            $this->recordHistory('break', $break, 'removed', $before, null);
            $break->delete();
        });
    }

    private function assertConfirmedAppointmentsRemainCovered(DoctorProfile $doctor, iterable $schedules): void
    {
        $confirmedId = (int) $this->appointmentStatuses->resolveStatus('confirmed')->getKey();
        $appointments = Appointment::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->where('status_option_id', $confirmedId)
            ->whereDate('appointment_date', '>=', CarbonImmutable::now($this->hospitalTimezone())->toDateString())
            ->get(['id', 'appointment_date', 'start_time', 'end_time']);

        $conflicts = [];
        foreach ($appointments as $appointment) {
            $day = CarbonImmutable::parse($appointment->appointment_date->toDateString(), $this->hospitalTimezone())->dayOfWeek;
            $covered = false;

            foreach ($schedules as $schedule) {
                if (! $schedule->is_active || (int) $schedule->day_of_week !== $day) {
                    continue;
                }

                $start = $this->timeToSeconds((string) $appointment->start_time);
                $end = $this->timeToSeconds((string) $appointment->end_time);
                $scheduleStart = $this->timeToSeconds((string) $schedule->start_time);
                $scheduleEnd = $this->timeToSeconds((string) $schedule->end_time);
                $slot = (int) $schedule->slot_duration_minutes * 60;

                if ($slot <= 0 || $start < $scheduleStart || $end > $scheduleEnd || $end - $start !== $slot || ($start - $scheduleStart) % $slot !== 0) {
                    continue;
                }

                $blockedByBreak = $schedule->breaks->contains(fn ($break) =>
                    $start < $this->timeToSeconds((string) $break->break_end_time)
                    && $end > $this->timeToSeconds((string) $break->break_start_time)
                );

                if (! $blockedByBreak) {
                    $covered = true;
                    break;
                }
            }

            if (! $covered) {
                $conflicts[] = $this->formatAppointmentRange($appointment);
            }
        }

        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'schedule' => 'This change conflicts with confirmed appointments at '.implode('; ', array_unique($conflicts)).'. Existing appointments were not changed.',
            ]);
        }
    }

    private function assertNoConfirmedAppointmentInRange(DoctorProfile $doctor, string $start, string $end): void
    {
        $timezone = $this->hospitalTimezone();
        $rangeStart = CarbonImmutable::parse($start, $timezone);
        $rangeEnd = CarbonImmutable::parse($end, $timezone);
        $confirmedId = (int) $this->appointmentStatuses->resolveStatus('confirmed')->getKey();

        $conflicts = [];
        foreach (Appointment::query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->where('status_option_id', $confirmedId)
            ->whereDate('appointment_date', '>=', $rangeStart->toDateString())
            ->whereDate('appointment_date', '<=', $rangeEnd->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get(['appointment_date', 'start_time', 'end_time']) as $appointment) {
            $appointmentStart = CarbonImmutable::parse(
                $appointment->appointment_date->toDateString().' '.$appointment->start_time,
                $timezone,
            );
            $appointmentEnd = CarbonImmutable::parse(
                $appointment->appointment_date->toDateString().' '.$appointment->end_time,
                $timezone,
            );

            if ($appointmentStart < $rangeEnd && $appointmentEnd > $rangeStart) {
                $conflicts[] = $this->formatAppointmentRange($appointment);
            }
        }

        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'start_datetime' => 'This leave period conflicts with confirmed appointments at '.implode('; ', array_slice(array_unique($conflicts), 0, 5)).(count($conflicts) > 5 ? '; and more' : '').'. Existing appointments were not changed.',
            ]);
        }
    }

    private function formatAppointmentRange(Appointment $appointment): string
    {
        $date = CarbonImmutable::parse($appointment->appointment_date)->format('M d, Y');
        $start = CarbonImmutable::parse((string) $appointment->start_time)->format('g:i A');
        $end = CarbonImmutable::parse((string) $appointment->end_time)->format('g:i A');

        return $date.' '.$start.' to '.$end;
    }

    private function hospitalTimezone(): string
    {
        $timezone = config('hospital.timezone', 'Asia/Yangon');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Yangon';
    }

    private function recordHistory(string $type, Model $record, string $action, ?array $before, ?array $after): void
    {
        DoctorScheduleHistory::query()->create([
            'record_type' => $type,
            'record_id' => $record->getKey(),
            'action' => $action,
            'before_values' => $before,
            'after_values' => $after,
            'changed_by_user_id' => Auth::id(),
            'changed_at' => now(),
        ]);
    }

    private function assertNoOverlap(
        DoctorProfile $doctor,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $excludeScheduleId = null,
    ): void {
        $startSeconds = $this->timeToSeconds($startTime);
        $endSeconds = $this->timeToSeconds($endTime);

        $conflict = $this->doctorSchedule->query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->where('day_of_week', $dayOfWeek)
            ->when($excludeScheduleId !== null, fn ($query) => $query->where('id', '!=', $excludeScheduleId))
            ->get(['id', 'start_time', 'end_time']);

        foreach ($conflict as $schedule) {
            $existingStart = $this->timeToSeconds((string) $schedule->start_time);
            $existingEnd = $this->timeToSeconds((string) $schedule->end_time);

            if ($existingEnd <= $existingStart || $endSeconds <= $startSeconds) {
                continue;
            }

            if ($startSeconds < $existingEnd && $existingStart < $endSeconds) {
                throw ValidationException::withMessages([
                    'start_time' => 'This schedule overlaps another schedule for the selected doctor and weekday.',
                ]);
            }
        }
    }

    private function timeToSeconds(string $time): int
    {
        [$hours, $minutes] = array_pad(explode(':', trim($time)), 2, '0');

        return ((int) $hours * 3600) + ((int) $minutes * 60);
    }
}
