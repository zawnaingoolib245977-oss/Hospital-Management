<?php

namespace App\Services;

use App\Contracts\DoctorScheduleInterface;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class DoctorSchedules extends Common
{
    public function __construct(protected DoctorScheduleInterface $doctorSchedule)
    {
        parent::__construct($doctorSchedule);
    }

    public function forDoctor(DoctorProfile $doctor)
    {
        return $this->doctorSchedule->query()
            ->where('doctor_profile_id', $doctor->getKey())
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    public function create(array $data): Model
    {
        $doctor = DoctorProfile::query()->findOrFail((int) $data['doctor_profile_id']);

        $this->assertNoOverlap(
            $doctor,
            (int) $data['day_of_week'],
            (string) $data['start_time'],
            (string) $data['end_time'],
        );

        $data['is_active'] = isset($data['is_active'])
            ? (bool) $data['is_active']
            : true;

        return $this->doctorSchedule->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $schedule = $this->doctorSchedule->query()->findOrFail($id);

        $this->assertNoOverlap(
            $schedule->doctorProfile,
            (int) $data['day_of_week'],
            (string) $data['start_time'],
            (string) $data['end_time'],
            $schedule->getKey(),
        );

        $data['is_active'] = isset($data['is_active'])
            ? (bool) $data['is_active']
            : (bool) $schedule->is_active;

        return $this->doctorSchedule->update($id, $data);
    }

    public function setActive(int $id, bool $active): DoctorSchedule
    {
        $schedule = $this->doctorSchedule->query()->findOrFail($id);
        $schedule->update(['is_active' => $active]);

        return $schedule->refresh();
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
