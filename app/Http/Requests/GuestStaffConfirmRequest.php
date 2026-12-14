<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuestStaffConfirmRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('appointments.create') || ! $user->can('appointments.update')) {
            return false;
        }

        return $this->input('patient_mode') === 'new'
            ? $user->can('patients.create')
            : $user->can('patients.view');
    }

    public function rules(): array
    {
        $patientRules = $this->input('patient_mode') === 'new'
            ? [
                'full_name' => ['required', 'string', 'max:150'],
                'date_of_birth' => ['nullable', 'date'],
                'gender_option_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:150'],
                'residential_address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            ]
            : ['patient_id' => ['required', 'integer', 'exists:patients,id']];

        return array_merge($patientRules, [
            'patient_mode' => ['required', Rule::in(['existing', 'new'])],
        ]);
    }
}
