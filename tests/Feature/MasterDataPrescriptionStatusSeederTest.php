<?php

namespace Tests\Feature;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataPrescriptionStatusSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_prescription_status_category_and_items_are_seeded_idempotently(): void
    {
        $this->seed(MasterDataCategorySeeder::class);
        $this->seed(MasterDataItemSeeder::class);

        $category = MasterDataCategory::query()
            ->where('key', 'prescription-status')
            ->firstOrFail();

        $this->assertSame('Prescription Status', $category->name);
        $this->assertSame(11, (int) $category->sort_order);
        $this->assertTrue((bool) $category->is_active);

        $items = MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(3, $items);
        $this->assertSame(
            ['pending', 'dispensed', 'cancelled'],
            $items->pluck('key')->all()
        );
        $this->assertSame(
            ['Pending', 'Dispensed', 'Cancelled'],
            $items->pluck('label')->all()
        );
        $this->assertSame([1, 2, 3], $items->pluck('sort_order')->map(fn ($order): int => (int) $order)->all());
        $this->assertTrue($items->every(fn (MasterDataItem $item): bool => (bool) $item->is_active));

        // Re-running both seeders must not create duplicate rows.
        $this->seed(MasterDataCategorySeeder::class);
        $this->seed(MasterDataItemSeeder::class);

        $this->assertSame(
            1,
            MasterDataCategory::query()->where('key', 'prescription-status')->count()
        );
        $this->assertSame(
            3,
            MasterDataItem::query()
                ->where('master_data_category_id', $category->id)
                ->count()
        );
    }
}
