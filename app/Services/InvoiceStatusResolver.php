<?php

namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use RuntimeException;

class InvoiceStatusResolver
{
    public function unpaid(): MasterDataItem
    {
        return $this->resolve('unpaid');
    }

    public function resolve(string $key): MasterDataItem
    {
        if (! in_array($key, ['unpaid', 'pending_verification', 'paid', 'cancelled'], true)) {
            throw new RuntimeException("Unknown invoice status [{$key}].");
        }

        $category = MasterDataCategory::query()->where('key', 'invoice-status')->first();
        if (! $category || ! $category->is_active) {
            throw new RuntimeException('Required Master Data category [invoice-status] is missing or inactive.');
        }

        $matches = MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $key)->where('is_active', true)->get();
        if ($matches->count() !== 1) {
            throw new RuntimeException("Exactly one active invoice status [{$key}] must be configured.");
        }

        return $matches->first();
    }
}
