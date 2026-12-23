<?php

namespace App\Models;

class WebsiteSetting extends BaseModel
{
    protected $fillable = [
        'website_name', 'tagline', 'logo_path', 'favicon_path', 'contact_address',
        'contact_phone', 'contact_email', 'social_links', 'opening_hours', 'receipt_footer_text',
    ];

    protected $casts = ['social_links' => 'array', 'opening_hours' => 'array'];
}
