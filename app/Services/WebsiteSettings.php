<?php

namespace App\Services;

use App\Contracts\WebsiteSettingsInterface;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Storage;

class WebsiteSettings
{
    public function __construct(private WebsiteSettingsInterface $settings) {}

    public function current(): array
    {
        $settings = $this->settings->current();
        foreach (['logo_path', 'favicon_path'] as $field) {
            $urlKey = str_replace('_path', '_url', $field);
            $settings[$urlKey] = $settings[$field] ? Storage::disk('public')->url($settings[$field]) : null;
        }

        return $settings;
    }

    public function receiptSnapshot(): array
    {
        return array_intersect_key($this->settings->current(), array_flip([
            'website_name', 'tagline', 'logo_path', 'favicon_path', 'receipt_footer_text',
        ]));
    }

    public function save(array $values): WebsiteSetting
    {
        return $this->settings->save($values);
    }
}
