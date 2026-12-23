<?php

namespace App\Contracts;

interface WebsiteSettingsInterface
{
    public function current(): array;

    public function save(array $values): \App\Models\WebsiteSetting;
}
