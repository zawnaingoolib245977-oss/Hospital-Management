<?php

namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;

class VisitStatusResolver
{
    public const CATEGORY_KEY = 'visit-status';

    public const WAITING_KEY = 'waiting';

    public const IN_CONSULTATION_KEY = 'in_consultation';

    public const COMPLETED_KEY = 'completed';

    public const CANCELLED_KEY = 'cancelled';

    public const REQUIRED_KEYS = [
        self::WAITING_KEY,
        self::IN_CONSULTATION_KEY,
        self::COMPLETED_KEY,
        self::CANCELLED_KEY,
    ];

    public function resolveWaiting(): MasterDataItem
    {
        return $this->resolve(self::WAITING_KEY);
    }

    public function resolve(string $key): MasterDataItem
    {
        if (! in_array($key, self::REQUIRED_KEYS, true)) {
            throw new InvalidArgumentException(
                "Unknown visit status key [{$key}]"
            );
        }

        $category = MasterDataCategory::query()
            ->where('key', self::CATEGORY_KEY)
            ->first();

        if (! $category) {
            throw new RuntimeException(
                'Required Master Data category [visit-status] is missing'
            );
        }

        if (! (bool) $category->is_active) {
            throw new RuntimeException(
                'Required Master Data category [visit-status] is inactive'
            );
        }

        $items = MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $key)
            ->get();

        return $this->validateResolvedItem($key, $items);
    }

    protected function validateResolvedItem(string $key, Collection $items): MasterDataItem
    {
        if ($items->isEmpty()) {
            throw new RuntimeException(
                "Required visit status [{$key}] is missing from category [visit-status]"
            );
        }

        if ($items->count() > 1) {
            throw new RuntimeException(
                "Duplicate visit status [{$key}] found in category [visit-status]"
            );
        }

        $item = $items->first();

        if (! (bool) $item->is_active) {
            throw new RuntimeException(
                "Required visit status [{$key}] is inactive"
            );
        }

        return $item;
    }
}
