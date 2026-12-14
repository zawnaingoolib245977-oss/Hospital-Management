<?php

namespace App\Http\Requests;

use App\Models\DoctorProfile;
use Illuminate\Foundation\Http\FormRequest;

class DoctorUnavailabilityRequest extends FormRequest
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
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
