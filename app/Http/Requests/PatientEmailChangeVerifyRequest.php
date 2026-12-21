<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PatientEmailChangeVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Patient') === true
            && $this->user()->patientRecord()->count() === 1;
    }

    public function rules(): array
    {
        return [
            'otp' => ['required', 'string', 'digits:6'],
        ];
    }
}
