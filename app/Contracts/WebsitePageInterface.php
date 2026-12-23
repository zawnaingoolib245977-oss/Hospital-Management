<?php

namespace App\Contracts;

interface WebsitePageInterface extends BaseInterface
{
    public function findBySlug(string $slug): ?\App\Models\WebsitePage;
}
