<?php

namespace App\Models;

class WebsitePage extends BaseModel
{
    protected $fillable = [
        'slug',
        'draft_content',
        'published_content',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'draft_content' => 'array',
        'published_content' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];
}
