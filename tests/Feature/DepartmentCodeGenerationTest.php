<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DoctorShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepartmentCodeGenerationTest extends TestCase
{
    use RefreshDatabase;

    private MasterDataItem $activeStatus;

    private MasterDataItem $inactiveStatus;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->activeStatus = $this->statusItem($statusCategory, 'active', 'Active', 1);
        $this->inactiveStatus = $this->statusItem($statusCategory, 'inactive', 'Inactive', 2);

        $role = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate([
            'name' => 'departments.manage',
            'guard_name' => 'web',
        ]));

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);
    }

    public function test_admin_form_collects_department_details_and_saves_them_with_an_automatic_code(): void
    {
        $this->actingAs($this->admin)
            ->get(route('role.departments.create', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="description"', false)
            ->assertSee('id="description"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="location"', false)
            ->assertSee('name="status_option_id"', false)
            ->assertDontSee('name="department_code"', false);

        $department = $this->createDepartment('First Specialty', 'DEPT-999', [
            'description' => 'First specialty description.',
            'phone' => '09-123-4567',
            'location' => 'Block A, Floor 2',
            'status_option_id' => $this->inactiveStatus->id,
        ]);

        $this->assertSame('DEPT-001', $department->department_code);
        $this->assertSame($this->inactiveStatus->id, $department->status_option_id);
        $this->assertSame('First specialty description.', $department->description);
        $this->assertSame('09-123-4567', $department->phone);
        $this->assertSame('Block A, Floor 2', $department->location);
    }

    public function test_next_code_uses_the_highest_existing_numeric_code_and_handles_gaps(): void
    {
        foreach (['DEPT-001', 'DEPT-002', 'DEPT-005', 'DEPT-CARD'] as $index => $code) {
            Department::create([
                'department_code' => $code,
                'name' => 'Existing Specialty '.$index,
                'status_option_id' => $this->activeStatus->id,
            ]);
        }

        $department = $this->createDepartment('Next Specialty', 'DEPT-001');

        $this->assertSame('DEPT-006', $department->department_code);
        $this->assertDatabaseHas('departments', ['department_code' => 'DEPT-CARD', 'name' => 'Existing Specialty 3']);
    }

    public function test_manual_codes_are_ignored_and_repeated_submissions_get_distinct_codes(): void
    {
        $first = $this->createDepartment('Manual Attempt One', 'DEPT-001');
        $second = $this->createDepartment('Manual Attempt Two', 'DEPT-001');

        $this->assertSame('DEPT-001', $first->department_code);
        $this->assertSame('DEPT-002', $second->department_code);
        $this->assertSame(2, Department::query()->whereIn('department_code', ['DEPT-001', 'DEPT-002'])->count());
    }

    public function test_failed_creation_does_not_consume_a_code_or_leave_a_department_record(): void
    {
        $this->actingAs($this->admin)
            ->post(route('role.departments.store', ['roleSlug' => 'hospital-admin']), [
                'department_code' => 'DEPT-001',
                'description' => 'Missing required department name.',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame(0, Department::query()->count());
        $this->assertSame('DEPT-001', $this->createDepartment('Valid Specialty', 'DEPT-500')->department_code);
    }

    public function test_duplicate_department_name_is_rejected_before_database_insert(): void
    {
        $existing = Department::create([
            'department_code' => 'DEPT-007',
            'name' => 'Obstetrics & Gynecology',
            'description' => 'Existing department.',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->admin)
            ->from(route('role.departments.create', ['roleSlug' => 'hospital-admin']))
            ->post(route('role.departments.store', ['roleSlug' => 'hospital-admin']), [
                'name' => 'Obstetrics & Gynecology',
                'description' => 'Pregnancy, childbirth, and women\'s healthcare.',
                'phone' => '02-234-5678',
                'location' => '1st Floor',
                'status_option_id' => $this->activeStatus->id,
            ])
            ->assertRedirect(route('role.departments.create', ['roleSlug' => 'hospital-admin']))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Department::query()->where('name', 'Obstetrics & Gynecology')->count());
        $this->assertDatabaseHas('departments', [
            'id' => $existing->id,
            'department_code' => 'DEPT-007',
        ]);
    }

    public function test_editing_department_keeps_its_code_even_if_a_different_code_is_submitted(): void
    {
        $department = Department::create([
            'department_code' => 'DEPT-042',
            'name' => 'Stable Department',
            'description' => 'Existing description',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('role.departments.edit', [
                'roleSlug' => 'hospital-admin',
                'department' => $department->id,
            ]))
            ->assertOk()
            ->assertSee('name="department_code"', false)
            ->assertSee('readonly', false);

        $this->actingAs($this->admin)
            ->put(route('role.departments.update', [
                'roleSlug' => 'hospital-admin',
                'department' => $department->id,
            ]), [
                'department_code' => 'DEPT-999',
                'name' => 'Stable Department',
                'description' => 'Updated description',
                'status_option_id' => $this->activeStatus->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'department_code' => 'DEPT-042',
            'description' => 'Updated description',
        ]);
        $this->assertDatabaseMissing('departments', ['department_code' => 'DEPT-999']);
    }

    public function test_doctor_showcase_seeder_preserves_existing_department_codes_and_is_idempotent(): void
    {
        Storage::fake('private');

        $existing = Department::create([
            'department_code' => 'DEPT-CARD',
            'name' => 'Cardiology',
            'description' => 'Existing seeded cardiology description.',
            'status_option_id' => $this->inactiveStatus->id,
        ]);

        Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);

        $seeder = app(DoctorShowcaseSeeder::class);
        $seeder->run();
        $codesAfterFirstRun = Department::query()->orderBy('id')->pluck('department_code', 'id')->all();
        $this->assertSame(['DEPT-CARD', 'DEPT-001', 'DEPT-002', 'DEPT-003'], array_values($codesAfterFirstRun));
        $seeder->run();

        $this->assertDatabaseHas('departments', [
            'id' => $existing->id,
            'name' => 'Cardiology',
            'department_code' => 'DEPT-CARD',
        ]);
        $this->assertSame($codesAfterFirstRun, Department::query()->orderBy('id')->pluck('department_code', 'id')->all());
        $this->assertSame(1, Department::query()->where('name', 'Cardiology')->count());
    }

    private function createDepartment(string $name, string $submittedCode, array $details = []): Department
    {
        $this->actingAs($this->admin)
            ->post(route('role.departments.store', ['roleSlug' => 'hospital-admin']), [
                'department_code' => $submittedCode,
                'name' => $name,
                'description' => 'Department description.',
                'status_option_id' => $this->activeStatus->id,
                ...$details,
            ])
            ->assertRedirect();

        return Department::query()->where('name', $name)->firstOrFail();
    }

    private function statusItem(MasterDataCategory $category, string $key, string $label, int $sortOrder): MasterDataItem
    {
        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);
    }
}
