<?php

namespace App\Services;

use App\Models\DoctorProfile;
use App\Models\DoctorScheduleOverride;
use App\Models\DoctorScheduleRequest;
use App\Models\DoctorUnavailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorScheduleApproval
{
    public function __construct(private DoctorSchedules $schedules) {}

    public function submit(DoctorProfile $doctor, string $type, string $action, ?int $targetId, array $payload): DoctorScheduleRequest
    {
        return DB::transaction(function () use ($doctor, $type, $action, $targetId, $payload): DoctorScheduleRequest {
            $doctor = DoctorProfile::query()->whereKey($doctor->getKey())->lockForUpdate()->firstOrFail();
            $pending = DoctorScheduleRequest::query()->where('doctor_profile_id', $doctor->getKey())->where('status', 'pending')->get();
            foreach ($pending as $request) {
                if ($targetId !== null && $request->request_type === $type && (int) $request->target_id === $targetId) {
                    throw ValidationException::withMessages(['request' => 'A request for this existing record is already awaiting review.']);
                }
                if ($request->request_type === $type && $request->action === $action && $request->target_id === $targetId && $request->payload == $payload) {
                    throw ValidationException::withMessages(['request' => 'An identical request is already awaiting review.']);
                }
                if ($type === 'leave' && $action === 'create' && $request->request_type === 'leave' && $request->action === 'create') {
                    if ($payload['start_datetime'] < $request->payload['end_datetime'] && $payload['end_datetime'] > $request->payload['start_datetime']) {
                        throw ValidationException::withMessages(['start_datetime' => 'This leave overlaps another pending leave request.']);
                    }
                }
                if ($type === 'specific_schedule' && $action === 'create' && $request->request_type === $type && $request->action === 'create' && ($request->payload['date'] ?? null) === ($payload['date'] ?? null)) {
                    $existingStart = $this->timeToSeconds($request->payload['start_time']);
                    $existingEnd = $this->timeToSeconds($request->payload['end_time']);
                    $requestedStart = $this->timeToSeconds($payload['start_time']);
                    $requestedEnd = $this->timeToSeconds($payload['end_time']);
                    if ($requestedStart < $existingEnd && $requestedEnd > $existingStart) {
                        throw ValidationException::withMessages(['dates' => 'Specific schedule requests for the same date cannot overlap.']);
                    }
                }
            }
            if ($type === 'leave' && $action === 'create') {
                $overlap = DoctorUnavailability::query()->where('doctor_profile_id', $doctor->getKey())->where('is_active', true)
                    ->where('start_datetime', '<', $payload['end_datetime'])->where('end_datetime', '>', $payload['start_datetime'])->exists();
                if ($overlap) throw ValidationException::withMessages(['start_datetime' => 'This leave overlaps existing active leave.']);
            }
            if ($type === 'specific_schedule' && $action === 'create') {
                $start = $this->timeToSeconds($payload['start_time']);
                $end = $this->timeToSeconds($payload['end_time']);
                $overlap = DoctorScheduleOverride::query()->where('doctor_profile_id', $doctor->getKey())->whereDate('date', $payload['date'])
                    ->get(['start_time', 'end_time'])->contains(fn (DoctorScheduleOverride $override): bool =>
                        $start < $this->timeToSeconds((string) $override->end_time) && $end > $this->timeToSeconds((string) $override->start_time)
                    );
                if ($overlap) throw ValidationException::withMessages(['dates' => 'A specific schedule already overlaps the selected date and time.']);
            }
            return DoctorScheduleRequest::query()->create(['doctor_profile_id' => $doctor->getKey(), 'request_type' => $type, 'action' => $action, 'target_id' => $targetId, 'payload' => $payload, 'status' => 'pending']);
        });
    }

    public function review(DoctorScheduleRequest $request, int $reviewerId, bool $approve, ?string $reason = null): void
    {
        DB::transaction(function () use ($request, $reviewerId, $approve, $reason): void {
            $request = DoctorScheduleRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
            if ($request->status !== 'pending') throw ValidationException::withMessages(['request' => 'This request has already been reviewed.']);
            $doctor = DoctorProfile::query()->with('staff')->whereKey($request->doctor_profile_id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $doctor->staff?->user_id !== $reviewerId, 403, 'Doctors cannot review their own schedule requests.');
            if ($approve) {
                $payload = $request->payload;
                if ($request->request_type === 'leave') {
                    if ($request->action === 'create') $this->schedules->createUnavailability($doctor, $payload);
                    else $this->schedules->deactivateUnavailability($doctor, DoctorUnavailability::query()->findOrFail($request->target_id));
                } else {
                    if ($request->action === 'create') $this->schedules->createOverrides($doctor, [$payload['date']], array_diff_key($payload, ['date' => true]));
                    elseif ($request->action === 'update') $this->schedules->updateOverride($doctor, DoctorScheduleOverride::query()->findOrFail($request->target_id), $payload);
                    else $this->schedules->deleteOverride($doctor, DoctorScheduleOverride::query()->findOrFail($request->target_id));
                }
            }
            $request->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by_user_id' => $reviewerId, 'reviewed_at' => now(), 'rejection_reason' => $approve ? null : $reason]);
        });
    }

    private function timeToSeconds(string $time): int
    {
        [$hours, $minutes, $seconds] = array_pad(array_map('intval', explode(':', $time)), 3, 0);

        return ($hours * 3600) + ($minutes * 60) + $seconds;
    }
}
