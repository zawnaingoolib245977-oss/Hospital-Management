<?php

namespace App\Http\Requests;

use App\Services\Appointment\PatientAccountService;
use App\Models\MasterDataCategory;
use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $rules = [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'doctor_profile_id' => ['required', 'integer', 'exists:doctor_profiles,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];

        $resolution = app(PatientAccountService::class)->resolveForBooking($this->user());

        if (! $resolution->resolved || ! $resolution->patient instanceof Patient) {
            return $rules;
        }

        if ($resolution->patient->date_of_birth === null) {
            $rules['date_of_birth'] = ['required', 'date', 'before_or_equal:today'];
        }

        if ($resolution->patient->gender_option_id === null) {
            $rules['gender_option_id'] = [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', MasterDataCategory::query()
                        ->where('key', 'gender')
                        ->select('id'))
                    ->where('is_active', true)),
            ];
        }

        return $rules;
    }
}
