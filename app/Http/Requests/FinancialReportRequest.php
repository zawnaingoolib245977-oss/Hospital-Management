<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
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
        $periodRules = match ($this->input('grouping')) {
            'daily' => ['date_format:Y-m-d'],
            'monthly' => ['date_format:Y-m'],
            'yearly' => ['digits:4', 'integer', 'between:1900,2200'],
            default => [],
        };

        return [
            'report' => ['nullable', Rule::in(['revenue', 'outstanding', 'cash-collection', 'doctor-fees'])],
            'grouping' => ['nullable', Rule::in(['daily', 'monthly', 'yearly', 'custom'])],
            'period' => ['nullable', ...$periodRules],
            'date_from' => ['nullable', 'required_if:grouping,custom', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'required_if:grouping,custom', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'payment_method' => ['nullable', Rule::in(['cash', 'kpay'])],
            'doctor_id' => ['nullable', 'integer', 'exists:doctor_profiles,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->input('grouping') === 'custom' && $this->input('report') !== 'doctor-fees') {
                $validator->errors()->add('grouping', 'Custom date ranges are available for the Doctor Fee Report.');
            }

            if (filled($this->input('grouping')) && $this->input('report') === 'doctor-fees' && ! in_array($this->input('grouping'), ['daily', 'monthly', 'yearly', 'custom'], true)) {
                $validator->errors()->add('grouping', 'Select a Doctor Fee Report period.');
            }
        }];
    }
}
