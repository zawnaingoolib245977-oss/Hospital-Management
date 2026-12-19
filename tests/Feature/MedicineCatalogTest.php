<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Role $pharmacistRole;
    private User $pharmacist;
    private string $roleSlug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacistRole = Role::firstOrCreate(['name' => 'Pharmacist', 'guard_name' => 'web']);
        foreach ( [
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

    public function test_medicine_catalog_supports_search_category_and_status_filters(): void
    {
        Medicine::create([
            'medicine_code' => 'MED-PARA',
            'medicine_name' => 'Paracetamol',
            'category' => 'Analgesic',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 10,
            'is_active' => true,
        ]);

        Medicine::create([
            'medicine_code' => 'MED-AMOX',
            'medicine_name' => 'Amoxicillin',
            'category' => 'Antibiotic',
            'unit_of_measure' => 'capsule',
            'reorder_level' => 5,
            'is_active' => false,
        ]);

        $this->actingAs($this->pharmacist)
            ->get(route('role.medicines.index', [
                'roleSlug' => $this->roleSlug,
                'search' => 'Paracetamol',
                'category' => 'Analgesic',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSeeText('Paracetamol')
            ->assertDontSeeText('Amoxicillin');
    }

    public function test_doctor_can_view_medicine_catalog_read_only_for_prescription_workflow(): void
    {
        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $doctorRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'medicines.view',
            'guard_name' => 'web',
        ]));
        $doctor = User::factory()->create();
        $doctor->assignRole($doctorRole);

        Medicine::create([
            'medicine_code' => 'MED-DOCTOR-CATALOG',
            'medicine_name' => 'Catalog Test Medicine',
            'category' => 'General',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        $roleSlug = AdminDashboardAccess::slugFor($doctorRole);

        $this->actingAs($doctor)
            ->get(route('role.medicines.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSeeText('Catalog Test Medicine');

        $this->actingAs($doctor)
            ->get(route('role.medicines.create', ['roleSlug' => $roleSlug]))
            ->assertForbidden();
    }

    public function test_medicine_can_be_created_shown_and_updated_with_generated_code(): void
    {
        $this->actingAs($this->pharmacist)
            ->post(route('role.medicines.store', ['roleSlug' => $this->roleSlug]), [
                'medicine_name' => 'Ibuprofen',
                'generic_name' => 'Ibuprofen',
                'brand_name' => 'Brufen',
                'category' => 'Analgesic',
                'dosage_form' => 'Tablet',
                'strength' => '400mg',
                'unit_of_measure' => 'tablet',
                'reorder_level' => 20,
                'description' => 'Pain relief medicine',
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $medicine = Medicine::query()->where('medicine_name', 'Ibuprofen')->firstOrFail();
        $this->assertStringStartsWith('MED-', $medicine->medicine_code);

        $this->actingAs($this->pharmacist)
            ->get(route('role.medicines.show', [
                'roleSlug' => $this->roleSlug,
                'medicine' => $medicine->id,
            ]))
            ->assertOk()
            ->assertSeeText('Ibuprofen')
            ->assertSeeText($medicine->medicine_code);

        $originalCode = $medicine->medicine_code;

        $this->actingAs($this->pharmacist)
            ->put(route('role.medicines.update', [
                'roleSlug' => $this->roleSlug,
                'medicine' => $medicine->id,
            ]), [
                'medicine_name' => 'Ibuprofen 400mg',
                'generic_name' => 'Ibuprofen',
                'brand_name' => 'Brufen',
                'category' => 'Analgesic',
                'dosage_form' => 'Tablet',
                'strength' => '400mg',
                'unit_of_measure' => 'tablet',
                'reorder_level' => 25,
                'description' => 'Updated pain relief medicine',
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $medicine->refresh();
        $this->assertSame($originalCode, $medicine->medicine_code);
        $this->assertSame('Ibuprofen 400mg', $medicine->medicine_name);
    }

    public function test_medicine_can_be_deactivated_and_reactivated_but_not_deleted(): void
    {
        $medicine = Medicine::create([
            'medicine_code' => 'MED-TEST',
            'medicine_name' => 'Test Medicine',
            'unit_of_measure' => 'tablet',
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($this->pharmacist)
            ->patch(route('role.medicines.deactivate', [
                'roleSlug' => $this->roleSlug,
                'medicine' => $medicine->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse($medicine->fresh()->is_active);

        $this->actingAs($this->pharmacist)
            ->patch(route('role.medicines.reactivate', [
                'roleSlug' => $this->roleSlug,
                'medicine' => $medicine->id,
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($medicine->fresh()->is_active);

        $this->assertFalse(app('router')->getRoutes()->getRoutesByName()[
            'role.medicines.destroy'
        ] ?? false);
    }

    public function test_medicine_management_sidebar_is_expandable_and_links_both_modules(): void
    {
        $response = $this->actingAs($this->pharmacist)
            ->get(route('role.medicines.index', ['roleSlug' => $this->roleSlug]))
            ->assertOk();

        $response->assertSeeText('Medicine Management')
            ->assertSeeText('Medicine Catalog')
            ->assertSeeText('Medicine Batches')
            ->assertSee('x-data="{ medicinesOpen:', false)
            ->assertSee('@click="medicinesOpen = !medicinesOpen"', false)
            ->assertSee(route('role.medicines.index', ['roleSlug' => $this->roleSlug]), false)
            ->assertSee(route('role.medicine-batches.index', ['roleSlug' => $this->roleSlug]), false)
            ->assertSee('id="medicine-management-submenu"', false);
    }
}
