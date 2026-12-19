<?php

namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use RuntimeException;

class PaymentStatusResolver
{
    public function resolve(string $key): MasterDataItem
    {
        if ($key !== 'paid') {
            throw new RuntimeException("Unknown payment status [{$key}].");
        }
        $category = MasterDataCategory::query()->where('key', 'payment-status')->first();
        if (! $category || ! $category->is_active) {
            throw new RuntimeException('Required Master Data category [payment-status] is missing or inactive.');
        }
        $items = MasterDataItem::query()->where('master_data_category_id', $category->getKey())
            ->where('key', $key)->where('is_active', true)->get();
        if ($items->count() !== 1) {
            throw new RuntimeException("Exactly one active payment status [{$key}] must be configured.");
        }
        return $items->first();
    }
}
