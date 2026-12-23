<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $payment = $this->route('payment');

        return $user !== null
            && $payment !== null
            && $user->can('verifyPayment', $payment);
    }

    public function rules(): array
    {
        return [
            'verification_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
