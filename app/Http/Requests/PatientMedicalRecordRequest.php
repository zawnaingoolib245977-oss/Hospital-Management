<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->can('medical-records.create') || $user->can('medical-records.update'));
    }

    public function rules(): array
    {
        return [
            'blood_group_option_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query->whereIn(
                    'master_data_category_id',
                    \App\Models\MasterDataCategory::query()->where('key', 'blood-group')->select('id')
                )),
            ],
            'allergies' => ['nullable', 'string', 'max:20000'],
            'chronic_conditions' => ['nullable', 'string', 'max:20000'],
            'past_medical_history' => ['nullable', 'string', 'max:20000'],
            'family_medical_history' => ['nullable', 'string', 'max:20000'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
