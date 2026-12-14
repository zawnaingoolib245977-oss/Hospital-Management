<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineBatchTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Role $pharmacistRole;
    private User $pharmacist;
    private string $roleSlug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacistRole = Role::firstOrCreate(['name' => 'Pharmacist', 'guard_name' => 'web']);

        foreach ([
            'medicines.view',
            'medicines.manage',
            'medicines.expiry.view',
            'medicines.expiry.manage',
        ] as $permissionName) {
            $this->pharmacistRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->pharmacist = User::factory()->create();
        $this->pharmacist->assignRole($this->pharmacistRole);
        $this->roleSlug = AdminDashboardAccess::slugFor($this->pharmacistRole);
    }

    public function test_batch_listing_supports_medicine_and_expiry_filters(): void
    {
        $medicine = Medicine::create([
            'medicine_code' => 'MED-BATCH-LIST',
            'medicine_name' => 'Batch Filter Medicine',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        $urgent = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'URGENT-001',
            'expiry_date' => now()->addDays(20)->toDateString(),
            'purchase_price' => 10,
            'selling_price' => 15,
            'quantity_received' => 100,
            'quantity_remaining' => 80,
        ]);

        $expired = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'EXPIRED-001',
            'expiry_date' => now()->subDay()->toDateString(),
            'purchase_price' => 10,
            'selling_price' => 15,
            'quantity_received' => 50,
            'quantity_remaining' => 10,
        ]);

        $this->actingAs($this->pharmacist)
            ->get(route('role.medicine-batches.index', [
                'roleSlug' => $this->roleSlug,
                'medicine' => $medicine->id,
                'expiry_status' => 'urgent',
            ]))
            ->assertOk()
            ->assertSeeText('URGENT-001')
            ->assertDontSeeText('EXPIRED-001');

        $this->assertTrue($urgent->exists);
        $this->assertTrue($expired->exists);
    }

    public function test_batch_can_be_created_viewed_and_updated(): void
    {
        $medicine = Medicine::create([
            'medicine_code' => 'MED-BATCH-CRUD',
            'medicine_name' => 'Batch CRUD Medicine',
            'unit_of_measure' => 'vial',
            'reorder_level' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($this->pharmacist)
            ->post(route('role.medicine-batches.store', ['roleSlug' => $this->roleSlug]), [
                'medicine_id' => $medicine->id,
                'batch_number' => 'BATCH-CRUD-001',
                'manufacturing_date' => '2026-01-01',
                'expiry_date' => '2027-04-01',
                'purchase_price' => 100,
                'selling_price' => 125,
                'quantity_received' => 50,
                'quantity_remaining' => 50,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $batch = MedicineBatch::query()->where('batch_number', 'BATCH-CRUD-001')->firstOrFail();

        $this->actingAs($this->pharmacist)
            ->get(route('role.medicine-batches.show', [
                'roleSlug' => $this->roleSlug,
                'batch' => $batch->id,
            ]))
            ->assertOk()
            ->assertSeeText('BATCH-CRUD-001')
            ->assertSeeText('Safe');

        $this->actingAs($this->pharmacist)
            ->put(route('role.medicine-batches.update', [
                'roleSlug' => $this->roleSlug,
                'batch' => $batch->id,
            ]), [
                'medicine_id' => $medicine->id,
                'batch_number' => 'BATCH-CRUD-001-A',
                'manufacturing_date' => '2026-01-01',
                'expiry_date' => '2026-12-31',
                'purchase_price' => 110,
                'selling_price' => 130,
                'quantity_received' => 50,
                'quantity_remaining' => 30,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame('BATCH-CRUD-001-A', $batch->batch_number);
        $this->assertSame('30.000', $batch->quantity_remaining);
    }

    public function test_batch_validation_prevents_duplicate_batch_and_remaining_over_received(): void
    {
        $medicine = Medicine::create([
            'medicine_code' => 'MED-BATCH-VALID',
            'medicine_name' => 'Batch Validation Medicine',
            'unit_of_measure' => 'bottle',
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'DUPLICATE-BATCH',
            'expiry_date' => '2027-01-01',
            'purchase_price' => 10,
            'selling_price' => 15,
            'quantity_received' => 20,
            'quantity_remaining' => 20,
        ]);

        $this->actingAs($this->pharmacist)
            ->post(route('role.medicine-batches.store', ['roleSlug' => $this->roleSlug]), [
                'medicine_id' => $medicine->id,
                'batch_number' => 'DUPLICATE-BATCH',
                'expiry_date' => '2027-01-01',
                'purchase_price' => 10,
                'selling_price' => 15,
                'quantity_received' => 20,
                'quantity_remaining' => 21,
            ])
            ->assertSessionHasErrors(['batch_number', 'quantity_remaining']);

        $this->assertDatabaseCount('medicine_batches', 1);
    }
}
