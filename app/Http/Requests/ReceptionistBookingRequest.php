<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceptionistBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user || ! $user->can('appointments.create')) {
            return false;
        }

        if ($this->input('patient_mode') === 'new') {
            return $user->can('patients.create');
        }

        return $user->can('patients.view');
    }

    public function rules(): array
    {
        $patientRules = $this->input('patient_mode') === 'new'
            ? [
                'full_name' => ['required', 'string', 'max:150'],
                'date_of_birth' => ['nullable', 'date'],
                'gender_option_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('master_data_items', 'id')->where(function ($query) {
                        $query->whereIn(
                            'master_data_category_id',
                            MasterDataCategory::query()
                                ->where('key', 'gender')
                                ->select('id')
                        )->where('is_active', true);
                    }),
                ],
                'phone' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:150'],
                'residential_address_id' => ['nullable', 'integer', 'exists:addresses,id'],
                'emergency_contact_name' => ['nullable', 'string', 'max:150'],
                'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
                'emergency_contact_relationship' => ['nullable', 'string', 'max:50'],
            ]
            : ['patient_id' => ['required', 'integer', 'exists:patients,id']];

        return array_merge($patientRules, [
            'patient_mode' => ['required', Rule::in(['existing', 'new'])],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'doctor_profile_id' => ['required', 'integer', 'exists:doctor_profiles,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
