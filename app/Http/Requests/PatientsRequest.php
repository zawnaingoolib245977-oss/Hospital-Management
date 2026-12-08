<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return $this->isMethod('post')
            ? $user->can('patients.create')
            : $user->can('patients.update');
    }

    public function rules(): array
    {
        $patient = $this->route('patient');

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date'],
            'gender_option_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(function ($query) {
                    $query->whereIn(
                        'master_data_category_id',
                        \App\Models\MasterDataCategory::query()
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
        ];
    }
}
