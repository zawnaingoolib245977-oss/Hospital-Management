<?php

namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Resolves the status assigned to prescriptions.
 *
 * Prescriptions reuse the existing Master Data structure through the
 * "prescription-status" category. New prescriptions start as "pending"
 * until they are dispensed or cancelled.
 */
class PrescriptionStatusResolver
{
    public const CATEGORY_KEY = 'prescription-status';

    public const PENDING_KEY = 'pending';

    public const DISPENSED_KEY = 'dispensed';

    public const CANCELLED_KEY = 'cancelled';

    public function resolvePending(): MasterDataItem
    {
        return $this->resolve(self::PENDING_KEY);
    }

    public function resolveDispensed(): MasterDataItem
    {
        return $this->resolve(self::DISPENSED_KEY);
    }

    private function resolve(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()
            ->where('key', self::CATEGORY_KEY)
            ->first();

        if (! $category) {
            throw new RuntimeException(
                'Required Master Data category [prescription-status] is missing'
            );
        }

        if (! (bool) $category->is_active) {
            throw new RuntimeException(
                'Required Master Data category [prescription-status] is inactive'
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
                "Required prescription status [{$key}] is missing from category [prescription-status]"
            );
        }

        if ($items->count() > 1) {
            throw new RuntimeException(
                "Duplicate prescription status [{$key}] found in category [prescription-status]"
            );
        }

        $item = $items->first();

        if (! (bool) $item->is_active) {
            throw new RuntimeException(
                "Required prescription status [{$key}] is inactive"
            );
        }

        return $item;
    }
}
