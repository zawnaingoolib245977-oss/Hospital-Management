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
            'status' => ['nullable', 'string', Rule::exists('master_data_items', 'key')->where(fn ($query) => $query->whereIn('master_data_category_id', \App\Models\MasterDataCategory::query()->where('key', 'payment-status')->select('id')))],
        ];
    }
}
