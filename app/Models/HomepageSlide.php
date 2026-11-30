<?php

namespace App\Models;

class HomepageSlide extends BaseModel
{
    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'button_text',
        'button_url',
        'sort_order',
        'is_active',
    ];

    protected $casts = ['sort_order' => 'integer', 'is_active' => 'boolean'];
}
