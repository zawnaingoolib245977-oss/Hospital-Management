<?php

namespace App\Http\Requests;

use App\Models\DoctorProfile;
use Illuminate\Foundation\Http\FormRequest;

class DoctorScheduleBreakRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return request()->routeIs('role.doctor-schedules.*')
            && strtolower((string) request()->attributes->get('activeRole')?->name) === 'doctor'
            && $user !== null
            && DoctorProfile::query()
                ->whereHas('staff', fn ($query) => $query->where('user_id', $user->getKey()))
                ->exists();
    }

    public function rules(): array
    {
        return [
            'break_start_time' => ['required', 'date_format:H:i'],
            'break_end_time' => ['required', 'date_format:H:i', 'after:break_start_time'],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }
}
