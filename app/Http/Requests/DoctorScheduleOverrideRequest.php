<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DoctorScheduleOverrideRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && request()->routeIs('role.doctor-schedules.*')
            && strtolower((string) request()->attributes->get('activeRole')?->name) === 'doctor'
            && \App\Models\DoctorProfile::query()
                ->whereHas('staff', fn ($query) => $query->where('user_id', $user->getKey()))
                ->exists();
    }

    public function rules(): array
    {
        return [
            'dates' => ['required', 'array', 'min:1'],
            'dates.*' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'distinct'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['required', 'integer', 'min:1'],
        ];
    }
}
