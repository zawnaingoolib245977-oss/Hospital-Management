<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppointmentListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->can('appointments.view'));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $dateFrom = trim((string) $this->input('date_from', ''));
            $dateTo = trim((string) $this->input('date_to', ''));

            if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
                $validator->errors()->add(
                    'date_from',
                    'The date from value must not be later than the date to value.'
                );
            }
        });
    }
}
