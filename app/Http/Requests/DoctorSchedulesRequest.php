<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoctorSchedulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('doctors.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'slot_duration_minutes' => ['required', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $start = (string) $this->input('start_time', '');
            $end = (string) $this->input('end_time', '');

            if ($start !== '' && $end !== '' && $this->isValidTime($start) && $this->isValidTime($end)) {
                if (strtotime($end) <= strtotime($start)) {
                    $validator->errors()->add('end_time', 'The end time must be later than the start time.');
                }
            }
        });
    }

    private function isValidTime(string $time): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!H:i', $time);

        if ($parsed === false) {
            return false;
        }

        $errors = \DateTimeImmutable::getLastErrors();

        return ! is_array($errors) || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);
    }
}
