<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinancialReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('reports.view');
    }

    public function rules(): array
    {
        return [
            'report' => ['nullable', Rule::in(['revenue', 'outstanding', 'cash-collection'])],
            'grouping' => ['nullable', Rule::in(['daily', 'monthly', 'yearly'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'payment_method' => ['nullable', Rule::in(['cash', 'kpay'])],
        ];
    }
}
