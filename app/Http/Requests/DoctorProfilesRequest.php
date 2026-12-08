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
        $isCreate = $this->isMethod('post');

        $rules = [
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

        if ($isCreate) {
            return array_merge($rules, [
                'full_name' => ['required', 'string', 'max:255'],
                'employee_code' => [
                    'required',
                    'string',
                    'max:50',
                    Rule::unique('staff', 'employee_code'),
                ],
                'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
                'date_of_birth' => ['nullable', 'date'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'department_id' => ['nullable', 'integer', 'exists:departments,id'],
                'employment_status_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
                'hire_date' => ['nullable', 'date'],
            ]);
        }

        $doctor = $this->route('doctor');
        $profile = $doctor instanceof \App\Models\DoctorProfile
            ? $doctor
            : \App\Models\DoctorProfile::query()->find($doctor);
        $staffId = $profile?->staff_id;

        return array_merge($rules, [
            'full_name' => ['required', 'string', 'max:255'],
            'employee_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('staff', 'employee_code')->ignore($staffId),
            ],
            'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'date_of_birth' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'employment_status_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'hire_date' => ['nullable', 'date'],
        ]);
    }
}
