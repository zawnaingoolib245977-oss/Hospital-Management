<?php

namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Resolves the status assigned to a dispensing.
 *
 * Dispensings reuse the existing Master Data structure through the
 * "dispensing-status" category. A dispensing created by the pharmacy
 * workflow is recorded as "completed".
 */
class DispensingStatusResolver
{
    public const CATEGORY_KEY = 'dispensing-status';

    public const COMPLETED_KEY = 'completed';

    public const CANCELLED_KEY = 'cancelled';

    public function resolveCompleted(): MasterDataItem
    {
        return $this->resolve(self::COMPLETED_KEY);
    }

    private function resolve(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()
            ->where('key', self::CATEGORY_KEY)
            ->first();

        if (! $category) {
            throw new RuntimeException(
                'Required Master Data category [dispensing-status] is missing'
            );
        }

        if (! (bool) $category->is_active) {
            throw new RuntimeException(
                'Required Master Data category [dispensing-status] is inactive'
            );
        }

        $items = MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $key)
            ->get();

        return $this->validateResolvedItem($key, $items);
    }

    private function validateResolvedItem(string $key, Collection $items): MasterDataItem
    {
        if ($items->isEmpty()) {
            throw new RuntimeException(
                "Required dispensing status [{$key}] is missing from category [dispensing-status]"
            );
        }

        if ($items->count() > 1) {
            throw new RuntimeException(
                "Duplicate dispensing status [{$key}] found in category [dispensing-status]"
            );
        }

        $item = $items->first();

        if (! (bool) $item->is_active) {
            throw new RuntimeException(
                "Required dispensing status [{$key}] is inactive"
            );
        }

        return $item;
    }
}
