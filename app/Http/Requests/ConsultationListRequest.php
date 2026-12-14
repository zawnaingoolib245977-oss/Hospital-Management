<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConsultationListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->can('consultations.view'));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
