<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class RecordHandwrittenPrescriptionRequest extends StorePrescriptionRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasRole('Pharmacist')
            && $user->can('prescriptions.create');
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id'),
            ],
            'doctor_profile_id' => [
                'required',
                'integer',
                Rule::exists('doctor_profiles', 'id'),
            ],
            'prescribed_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'clarification_confirmed' => ['accepted'],
            'original_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
    }
}
