<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Patient') === true
            && $this->user()->patientRecord()->count() === 1;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::unique(User::class)->ignore($this->user()->getKey()),
            ],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'gender_option_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', MasterDataCategory::query()
                        ->where('key', 'gender')
                        ->select('id'))
                    ->where('is_active', true)),
            ],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:50'],
        ];
    }
}
