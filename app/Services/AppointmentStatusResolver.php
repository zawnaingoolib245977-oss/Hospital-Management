<?php

namespace App\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;

class AppointmentStatusResolver
{
    public const CATEGORY_KEY = 'appointment-status';

    public const REQUIRED_KEYS = [
        'pending',
        'confirmed',
        'rejected',
        'cancelled',
        'completed',
        'no_show',
        'expired',
    ];

    public function resolveStatus(string $key): MasterDataItem
    {
        if (! in_array($key, self::REQUIRED_KEYS, true)) {
            throw new InvalidArgumentException(
                "Unknown appointment status key [{$key}]"
            );
        }

        $category = $this->resolveActiveCategory();

        $items = MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $key)
            ->get();

        if ($items->isEmpty()) {
            throw new RuntimeException(
                "Required appointment status [{$key}] is missing from category [appointment-status]"
            );
        }

        if ($items->count() > 1) {
            throw new RuntimeException(
                "Duplicate appointment status [{$key}] found in category [appointment-status]"
            );
        }

        $item = $items->first();

        if (! (bool) $item->is_active) {
            throw new RuntimeException(
                "Required appointment status [{$key}] is inactive"
            );
        }

        return $item;
    }

    public function resolveAll(): Collection
    {
        $category = $this->resolveActiveCategory();

        $items = MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->whereIn('key', self::REQUIRED_KEYS)
            ->get();

        return $this->validateRequiredStatuses($items);
    }

    protected function validateRequiredStatuses(Collection $items): Collection
    {
        $validated = [];

        foreach (self::REQUIRED_KEYS as $key) {
            $matches = $items->where('key', $key);

            if ($matches->isEmpty()) {
                throw new RuntimeException(
                    "Required appointment status [{$key}] is missing from category [appointment-status]"
                );
            }

            if ($matches->count() > 1) {
                throw new RuntimeException(
                    "Duplicate appointment status [{$key}] found in category [appointment-status]"
                );
            }

            $item = $matches->first();

            if (! (bool) $item->is_active) {
                throw new RuntimeException(
                    "Required appointment status [{$key}] is inactive"
                );
            }

            $validated[$key] = $item;
        }

        return collect($validated);
    }

    private function resolveActiveCategory(): MasterDataCategory
    {
        $category = MasterDataCategory::query()
            ->where('key', self::CATEGORY_KEY)
            ->first();

        if (! $category) {
            throw new RuntimeException(
                'Required Master Data category [appointment-status] is missing'
            );
        }

        if (! (bool) $category->is_active) {
            throw new RuntimeException(
                'Required Master Data category [appointment-status] is inactive'
            );
        }

        return $category;
    }
}
