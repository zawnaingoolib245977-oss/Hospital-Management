<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordVitalSignsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'temperature' => ['nullable', 'numeric', 'regex:/^\d{1,3}(\.\d{1})?$/', 'between:0,999.9'],
            'pulse_rate' => ['nullable', 'integer', 'between:0,65535'],
            'respiratory_rate' => ['nullable', 'integer', 'between:0,65535'],
            'systolic_bp' => ['nullable', 'integer', 'between:0,65535'],
            'diastolic_bp' => ['nullable', 'integer', 'between:0,65535'],
            'weight' => ['nullable', 'numeric', 'regex:/^\d{1,4}(\.\d{1,2})?$/', 'between:0,9999.99'],
            'height' => ['nullable', 'numeric', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'between:0,999.99'],
            'oxygen_saturation' => ['nullable', 'numeric', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'between:0,100'],
        ];
    }
}
