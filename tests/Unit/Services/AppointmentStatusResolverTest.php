<?php

namespace Tests\Unit\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Services\AppointmentStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class AppointmentStatusResolverTest extends TestCase
{
    use RefreshDatabase;

    private AppointmentStatusResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new AppointmentStatusResolver;

        $category = MasterDataCategory::firstOrCreate(
            ['key' => AppointmentStatusResolver::CATEGORY_KEY],
            [
                'name' => 'Appointment Status',
                'description' => 'Status options used to manage hospital appointments',
                'sort_order' => 9,
                'is_active' => true,
            ]
        );

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $index => $key) {
            MasterDataItem::firstOrCreate(
                [
                    'master_data_category_id' => $category->id,
                    'key' => $key,
                ],
                [
                    'value' => ucfirst(str_replace('_', ' ', $key)),
                    'label' => ucfirst(str_replace('_', ' ', $key)),
                    'description' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }

    public function test_each_required_status_resolves_without_hardcoded_ids(): void
    {
        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $key) {
            $item = $this->resolver->resolveStatus($key);

            $this->assertInstanceOf(MasterDataItem::class, $item);
            $this->assertSame($key, $item->key);
            $this->assertGreaterThan(0, $item->id);
        }
    }

    public function test_all_statuses_resolve_as_a_keyed_collection(): void
    {
        $statuses = $this->resolver->resolveAll();

        $this->assertSame(AppointmentStatusResolver::REQUIRED_KEYS, $statuses->keys()->all());

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $key) {
            $this->assertInstanceOf(MasterDataItem::class, $statuses[$key]);
            $this->assertSame($key, $statuses[$key]->key);
        }
    }

    public function test_status_from_another_category_is_not_accepted(): void
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => 'general-status-test'],
            [
                'name' => 'General Status Test',
                'description' => null,
                'sort_order' => 100,
                'is_active' => true,
            ]
        );

        MasterDataItem::firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => 'pending',
            ],
            [
                'value' => 'Other Pending',
                'label' => 'Other Pending',
                'description' => null,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $item = $this->resolver->resolveStatus('pending');

        $this->assertSame(
            AppointmentStatusResolver::CATEGORY_KEY,
            $item->category->key
        );
        $this->assertNotSame('general-status-test', $item->category->key);
    }

    public function test_inactive_category_is_rejected(): void
    {
        MasterDataCategory::where('key', AppointmentStatusResolver::CATEGORY_KEY)
            ->update(['is_active' => false]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('category [appointment-status] is inactive');

        $this->resolver->resolveAll();
    }

    public function test_inactive_item_is_rejected(): void
    {
        $category = MasterDataCategory::where('key', AppointmentStatusResolver::CATEGORY_KEY)->firstOrFail();

        MasterDataItem::where('master_data_category_id', $category->id)
            ->where('key', 'pending')
            ->update(['is_active' => false]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('appointment status [pending] is inactive');

        $this->resolver->resolveStatus('pending');
    }

    public function test_missing_required_status_is_rejected(): void
    {
        $category = MasterDataCategory::where('key', AppointmentStatusResolver::CATEGORY_KEY)->firstOrFail();

        MasterDataItem::where('master_data_category_id', $category->id)
            ->where('key', 'confirmed')
            ->delete();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('appointment status [confirmed] is missing');

        $this->resolver->resolveAll();
    }

    public function test_duplicate_required_status_is_rejected(): void
    {
        $items = collect();

        foreach (AppointmentStatusResolver::REQUIRED_KEYS as $key) {
            $items->push(new MasterDataItem([
                'key' => $key,
                'is_active' => true,
            ]));
        }

        $items->push(new MasterDataItem([
            'key' => 'pending',
            'is_active' => true,
        ]));

        $resolver = new TestableAppointmentStatusResolver;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Duplicate appointment status [pending]');

        $resolver->validateStatuses($items);
    }

    public function test_unknown_status_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown appointment status key [unknown]');

        $this->resolver->resolveStatus('unknown');
    }
}

class TestableAppointmentStatusResolver extends AppointmentStatusResolver
{
    public function validateStatuses(Collection $items): Collection
    {
        return $this->validateRequiredStatuses($items);
    }
}
