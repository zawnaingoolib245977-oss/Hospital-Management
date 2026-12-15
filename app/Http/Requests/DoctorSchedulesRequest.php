<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoctorSchedulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user?->can('doctors.manage')) {
            return true;
        }

        return request()->routeIs('role.doctor-schedules.*')
            && strtolower((string) request()->attributes->get('activeRole')?->name) === 'doctor'
            && $user !== null
            && \App\Models\DoctorProfile::query()
                ->whereHas('staff', fn ($query) => $query->where('user_id', $user->getKey()))
                ->exists();
    }

    public function rules(): array
    {
        if ($this->has('multi_weekday_form')) {
            return [
                'schedules' => ['required', 'array', 'min:1'],
                'schedules.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
                'schedules.*.start_time' => ['required', 'date_format:H:i'],
                'schedules.*.end_time' => ['required', 'date_format:H:i'],
                'schedules.*.slot_duration_minutes' => ['required', 'integer', 'min:1'],
            ];
        }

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
            if ($this->has('multi_weekday_form')) {
                foreach ((array) $this->input('schedules', []) as $index => $schedule) {
                    $start = (string) ($schedule['start_time'] ?? '');
                    $end = (string) ($schedule['end_time'] ?? '');
                    if ($start !== '' && $end !== '' && $this->isValidTime($start) && $this->isValidTime($end)
                        && strtotime($end) <= strtotime($start)) {
                        $validator->errors()->add("schedules.{$index}.end_time", 'The end time must be later than the start time.');
                    }
                }

                return;
            }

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
