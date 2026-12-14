<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDispensingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->can('prescriptions.dispense'));
    }

    public function rules(): array
    {
        // Stock, batches, prices, subtotals, and status are resolved by the
        // dispensing workflow. Only the free-text note is client supplied.
        return [
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
