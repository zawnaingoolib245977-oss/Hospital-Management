<?php

namespace App\Repositories;

use App\Contracts\WebsitePageInterface;
use App\Models\WebsitePage;

class WebsitePageRepository extends BaseRepository implements WebsitePageInterface
{
    public function __construct()
    {
        parent::__construct('WebsitePage');
    }

    public function findBySlug(string $slug): ?WebsitePage
    {
        return WebsitePage::query()->where('slug', $slug)->first();
    }
}
