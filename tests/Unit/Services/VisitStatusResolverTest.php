<?php

namespace Tests\Unit\Services;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Services\VisitStatusResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class VisitStatusResolverTest extends TestCase
{
    use RefreshDatabase;

    private VisitStatusResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new VisitStatusResolver;

        $category = MasterDataCategory::firstOrCreate(
            ['key' => VisitStatusResolver::CATEGORY_KEY],
            [
                'name' => 'Visit Status',
                'description' => 'Status options used to manage patient visits.',
                'sort_order' => 10,
                'is_active' => true,
            ]
        );

        foreach (VisitStatusResolver::REQUIRED_KEYS as $index => $key) {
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

    public function test_each_supported_visit_status_resolves_by_key(): void
    {
        foreach (VisitStatusResolver::REQUIRED_KEYS as $key) {
            $item = $this->resolver->resolve($key);

            $this->assertInstanceOf(MasterDataItem::class, $item);
            $this->assertSame($key, $item->key);
            $this->assertSame(VisitStatusResolver::CATEGORY_KEY, $item->category->key);
        }
    }

    public function test_resolve_waiting_delegates_to_generic_resolution(): void
    {
        $this->assertSame(
            $this->resolver->resolve(VisitStatusResolver::WAITING_KEY)->id,
            $this->resolver->resolveWaiting()->id
        );
    }

    public function test_missing_required_status_is_rejected(): void
    {
        $category = MasterDataCategory::where('key', VisitStatusResolver::CATEGORY_KEY)->firstOrFail();

        MasterDataItem::where('master_data_category_id', $category->id)
            ->where('key', VisitStatusResolver::COMPLETED_KEY)
            ->delete();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('visit status [completed] is missing');

        $this->resolver->resolve(VisitStatusResolver::COMPLETED_KEY);
    }

    public function test_inactive_required_status_is_rejected(): void
    {
        $category = MasterDataCategory::where('key', VisitStatusResolver::CATEGORY_KEY)->firstOrFail();

        MasterDataItem::where('master_data_category_id', $category->id)
            ->where('key', VisitStatusResolver::IN_CONSULTATION_KEY)
            ->update(['is_active' => false]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('visit status [in_consultation] is inactive');

        $this->resolver->resolve(VisitStatusResolver::IN_CONSULTATION_KEY);
    }

    public function test_duplicate_required_status_is_rejected(): void
    {
        $items = collect([
            new MasterDataItem(['key' => VisitStatusResolver::CANCELLED_KEY, 'is_active' => true]),
            new MasterDataItem(['key' => VisitStatusResolver::CANCELLED_KEY, 'is_active' => true]),
        ]);

        $resolver = new TestableVisitStatusResolver;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Duplicate visit status [cancelled]');

        $resolver->validate($items);
    }

    public function test_unknown_status_key_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown visit status key [unknown]');

        $this->resolver->resolve('unknown');
    }
}

class TestableVisitStatusResolver extends VisitStatusResolver
{
    public function validate(Collection $items): MasterDataItem
    {
        return $this->validateResolvedItem(VisitStatusResolver::CANCELLED_KEY, $items);
    }
}
