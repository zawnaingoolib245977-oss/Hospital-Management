<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuestAppointmentOtpActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pending_booking_id' => ['required', 'integer'],
            'public_token' => ['required', 'string', 'min:64', 'max:64'],
            'selected_patient_id' => ['sometimes', 'integer', 'exists:patients,id'],
        ];
    }
}
