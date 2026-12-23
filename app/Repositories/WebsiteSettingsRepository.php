<?php

namespace App\Repositories;

use App\Contracts\WebsiteSettingsInterface;
use App\Models\WebsiteSetting;

class WebsiteSettingsRepository implements WebsiteSettingsInterface
{
    public function current(): array
    {
        $record = WebsiteSetting::query()->first();

        return array_merge([
            'website_name' => 'ZENVORA',
            'tagline' => 'Intelligent Healthcare. Better Tomorrow.',
            'logo_path' => null,
            'favicon_path' => null,
            'contact_address' => 'GantGaw, Myanmar',
            'contact_phone' => '+959 000 000 000',
            'contact_email' => 'zenvora.hospital@gmail.com',
            'social_links' => [],
            'opening_hours' => [],
            'receipt_footer_text' => 'Thank you for choosing ZENVORA. We appreciate your trust in our care.',
        ], $record?->only([
            'website_name', 'tagline', 'logo_path', 'favicon_path', 'contact_address',
            'contact_phone', 'contact_email', 'social_links', 'opening_hours', 'receipt_footer_text',
        ]) ?? []);
    }

    public function save(array $values): WebsiteSetting
    {
        $record = WebsiteSetting::query()->firstOrNew(['id' => 1]);
        $record->fill($values)->save();

        return $record;
    }
}
