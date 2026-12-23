<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Role;

class WebsiteSettingsUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activeRole = $this->attributes->get('activeRole');
        return $this->user()?->can('website-settings.manage') === true
            && $activeRole instanceof Role
            && strcasecmp($activeRole->name, 'Hospital Admin') === 0;
    }

    public function rules(): array
    {
        return [
            'website_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'favicon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,ico', 'max:2048'],
            'contact_address' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'url', 'max:2048'],
            'opening_hours' => ['nullable', 'array'],
            'opening_hours.*' => ['nullable', 'string', 'max:255'],
            'opening_hours_text' => ['nullable', 'string', 'max:3000'],
            'receipt_footer_text' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
