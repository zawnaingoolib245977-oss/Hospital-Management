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
                'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
                'date_of_birth' => ['nullable', 'date'],
                'phone' => ['nullable', 'string', 'max:30'],
                'address_line_1' => ['nullable', 'string', 'max:255'],
                'address_line_2' => ['nullable', 'string', 'max:255'],
                'country_id' => ['nullable', 'required_with:address_line_1', 'integer', 'exists:countries,id'],
                'email' => ['nullable', 'email', 'max:255'],
                'department_id' => ['nullable', 'integer', 'exists:departments,id'],
                'employment_status_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
                'hire_date' => ['nullable', 'date'],
            ]);
        }

        return array_merge($rules, [
            'full_name' => ['required', 'string', 'max:255'],
            'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'date_of_birth' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'country_id' => ['nullable', 'required_with:address_line_1', 'integer', 'exists:countries,id'],
            'email' => ['nullable', 'email', 'max:255'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'employment_status_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'hire_date' => ['nullable', 'date'],
        ]);
    }
}
