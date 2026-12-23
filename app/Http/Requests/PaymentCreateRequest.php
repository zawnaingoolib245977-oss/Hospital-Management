<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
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
        $isKPay = MasterDataItem::query()
            ->whereKey($this->integer('payment_method_option_id'))
            ->where('key', 'kpay')
            ->whereIn(
                'master_data_category_id',
                MasterDataCategory::query()->where('key', 'payment-method')->select('id'),
            )
            ->exists();

        return [
            'invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method_option_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(
                    fn ($query) => $query
                        ->whereIn('key', ['cash', 'kpay'])
                        ->whereIn('master_data_category_id', MasterDataCategory::query()->where('key', 'payment-method')->select('id'))
                ),
            ],
            'transaction_reference' => [
                $isKPay ? 'required' : 'nullable',
                'string',
                'max:150',
                Rule::when($isKPay, Rule::unique('payments', 'transaction_reference')),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
