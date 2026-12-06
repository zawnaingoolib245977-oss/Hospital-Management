<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoctorProfilesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('doctors.manage') ?? false;
    }

    public function rules(): array
    {
        $doctorId = $this->route('doctor');

        return [
            'staff_id' => [
                'required',
                'integer',
                'exists:staff,id',
                Rule::unique('doctor_profiles', 'staff_id')->ignore($doctorId),
            ],
            'license_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('doctor_profiles', 'license_number')->ignore($doctorId),
            ],
            'specialization' => ['nullable', 'string', 'max:150'],
            'qualification' => ['nullable', 'string'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
        ];
    }
}
