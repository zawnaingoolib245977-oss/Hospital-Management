<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppointmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $routeName = (string) $this->route()?->getName();

        return str_ends_with($routeName, '.appointments.cancel')
            ? $user->can('appointments.cancel')
            : $user->can('appointments.update');
    }

    public function rules(): array
    {
        $routeName = (string) $this->route()?->getName();

        if (str_ends_with($routeName, '.appointments.cancel')) {
            return ['cancellation_reason' => ['required', 'string', 'min:1', 'max:1000']];
        }

        return str_ends_with($routeName, '.appointments.reject')
            ? ['rejection_reason' => ['required', 'string', 'min:3', 'max:1000']]
            : [];
    }
}
