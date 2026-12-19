<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payments.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method_option_id' => ['required', 'integer', Rule::exists('master_data_items', 'id')->where(fn ($query) => $query->where('key', 'cash')->whereIn('master_data_category_id', \App\Models\MasterDataCategory::query()->where('key', 'payment-method')->select('id')))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
