<?php

namespace App\Http\Requests;

use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataCategory;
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
        $pending = GuestAppointmentPendingBooking::find($this->route('pending'));
        $submittedDemographics = $pending?->submittedDemographics() ?? [];
        $dateOfBirthRules = filled($submittedDemographics['date_of_birth'] ?? null)
            ? ['nullable', 'date', 'before_or_equal:today']
            : ['required', 'date', 'before_or_equal:today'];
        $genderRules = [
            filled($submittedDemographics['gender_option_id'] ?? null) ? 'nullable' : 'required',
            'integer',
            Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                ->whereIn('master_data_category_id', MasterDataCategory::query()
                    ->where('key', 'gender')
                    ->select('id'))
                ->where('is_active', true)),
        ];

        $patientRules = $this->input('patient_mode') === 'new'
            ? [
                'full_name' => ['required', 'string', 'max:150'],
                'date_of_birth' => $dateOfBirthRules,
                'gender_option_id' => $genderRules,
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
