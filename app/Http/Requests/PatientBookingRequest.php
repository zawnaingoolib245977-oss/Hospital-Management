<?php

namespace App\Http\Requests;

use App\Services\Appointment\PatientAccountService;
use Illuminate\Foundation\Http\FormRequest;

class PatientBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->getRoleNames()->contains(PatientAccountService::PATIENT_ROLE);
    }

    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'doctor_profile_id' => ['required', 'integer', 'exists:doctor_profiles,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
