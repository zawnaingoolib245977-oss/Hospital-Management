<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payments.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['paid', 'pending', 'failed', 'unpaid'])],
        ];
    }
}
