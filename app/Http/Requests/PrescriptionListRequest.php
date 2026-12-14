<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PrescriptionListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->can('prescriptions.view'));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
