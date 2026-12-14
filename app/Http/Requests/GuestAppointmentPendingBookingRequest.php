<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuestAppointmentPendingBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'doctor_profile_id' => ['required', 'integer', 'exists:doctor_profiles,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i:s'],
            'end_time' => ['required', 'date_format:H:i:s'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'idempotency_key' => ['nullable', 'string', 'size:64'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! trim((string) $this->input('email')) && ! trim((string) $this->input('phone'))) {
                $validator->errors()->add('delivery_target', 'An email address or phone number is required.');
            }
        });
    }
}
