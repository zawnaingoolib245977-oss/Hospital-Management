<?php

namespace Tests\Feature;

use App\Contracts\DepartmentInterface;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepartmentStatusFilterTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private User $admin;

    private MasterDataItem $activeStatus;

    private MasterDataItem $inactiveStatus;

    private MasterDataItem $pendingStatus;

    protected function setUp(): void
    {
        parent::setUp();

        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->activeStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->inactiveStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'inactive',
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->pendingStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'pending',
            'value' => 'Pending',
            'label' => 'Pending',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->adminRole = Role::firstOrCreate([
            'name' => 'Hospital Admin',
            'guard_name' => 'web',
        ]);
        $this->adminRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'departments.manage',
            'guard_name' => 'web',
        ]));

        $this->admin = User::factory()->create();
        $this->admin->assignRole($this->adminRole);
    }

    public function test_department_status_filter_only_offers_active_and_inactive(): void
    {
        Department::create([
            'department_code' => 'DEP-UI-ACTIVE',
            'name' => 'UI Active Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('role.departments.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('All Statuses')
            ->assertSeeText('Active')
            ->assertSeeText('Inactive')
            ->assertDontSee('value="'.$this->pendingStatus->id.'"', false);
    }

    public function test_active_inactive_and_all_status_filters_work_server_side(): void
    {
        Department::create([
            'department_code' => 'DEP-ACTIVE',
            'name' => 'Active Department',
            'status_option_id' => $this->activeStatus->id,
        ]);
        Department::create([
            'department_code' => 'DEP-INACTIVE',
            'name' => 'Inactive Department',
            'status_option_id' => $this->inactiveStatus->id,
        ]);
        Department::create([
            'department_code' => 'DEP-PENDING',
            'name' => 'Pending Department',
            'status_option_id' => $this->pendingStatus->id,
        ]);

        $this->actingAs($this->admin);

        $this->get(route('role.departments.index', [
            'roleSlug' => 'hospital-admin',
            'status' => $this->activeStatus->id,
        ]))
            ->assertOk()
            ->assertSeeText('Active Department')
            ->assertDontSeeText('DEP-INACTIVE')
            ->assertDontSeeText('DEP-PENDING');

        $this->get(route('role.departments.index', [
            'roleSlug' => 'hospital-admin',
            'status' => $this->inactiveStatus->id,
        ]))
            ->assertOk()
            ->assertSeeText('Inactive Department')
            ->assertDontSeeText('DEP-ACTIVE')
            ->assertDontSeeText('DEP-PENDING');

        $this->get(route('role.departments.index', [
            'roleSlug' => 'hospital-admin',
            'status' => '',
        ]))
            ->assertOk()
            ->assertSeeText('Active Department')
            ->assertSeeText('Inactive Department')
            ->assertSeeText('Pending Department');
    }

    public function test_department_status_filter_rejects_pending_status(): void
    {
        Department::create([
            'department_code' => 'DEP-PENDING-FILTER',
            'name' => 'Pending Filter Department',
            'status_option_id' => $this->pendingStatus->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('role.departments.index', [
                'roleSlug' => 'hospital-admin',
                'status' => $this->pendingStatus->id,
            ]))
            ->assertSessionHasErrors('status');
    }

    public function test_department_view_and_edit_routes_open_with_model_binding(): void
    {
        $department = Department::create([
            'department_code' => 'DEP-VIEW-EDIT',
            'name' => 'View Edit Department',
            'description' => 'Department details fixture',
            'phone' => '09123456789',
            'location' => 'Yangon',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $showUrl = route('role.departments.show', [
            'roleSlug' => 'hospital-admin',
            'department' => $department->id,
        ]);
        $editUrl = route('role.departments.edit', [
            'roleSlug' => 'hospital-admin',
            'department' => $department->id,
        ]);

        $this->assertSame('/hospital-admin/departments/'.$department->id, parse_url($showUrl, PHP_URL_PATH));
        $this->assertSame('/hospital-admin/departments/'.$department->id.'/edit', parse_url($editUrl, PHP_URL_PATH));

        $this->actingAs($this->admin)
            ->get($showUrl)
            ->assertOk()
            ->assertSeeText('Department Details')
            ->assertSeeText('View Edit Department')
            ->assertSeeText('09123456789');

        $this->actingAs($this->admin)
            ->get($editUrl)
            ->assertOk()
            ->assertSeeText('Edit department')
            ->assertSee('name="department_code"', false)
            ->assertSee('value="DEP-VIEW-EDIT"', false);
    }

    public function test_department_list_displays_real_doctors_and_remaining_popover(): void
    {
        $department = Department::create([
            'department_code' => 'DEP-DOCTOR-LIST',
            'name' => 'Doctor List Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->makeDoctor($department, 'Dr. Alpha', 'EMP-ALPHA', 'LIC-ALPHA', $this->activeStatus);
        $this->makeDoctor($department, 'Dr. Beta', 'EMP-BETA', 'LIC-BETA', $this->inactiveStatus);
        $this->makeDoctor($department, 'Dr. Gamma', 'EMP-GAMMA', 'LIC-GAMMA', $this->activeStatus);

        Department::create([
            'department_code' => 'DEP-NO-DOCTORS',
            'name' => 'No Doctors Department',
            'status_option_id' => $this->inactiveStatus->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('role.departments.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('Department Code')
            ->assertSeeText('Department Name')
            ->assertSeeText('Doctors')
            ->assertSeeText('Status')
            ->assertSeeText('Actions')
            ->assertSeeText('Dr. Alpha')
            ->assertSeeText('Dr. Beta')
            ->assertSeeText('+1 more')
            ->assertSee('Dr. Gamma', false)
            ->assertSeeText('No doctors assigned')
            ->assertSee('Search doctor name', false)
            ->assertSee('Filter remaining doctors by status', false)
            ->assertDontSeeText('Location')
            ->assertDontSeeText('Phone')
            ->assertDontSeeText('Staff Count');

        $this->assertSame(3, $department->doctors()->count());
    }

    public function test_department_overview_uses_total_doctors_and_removes_pending_card(): void
    {
        $department = Department::create([
            'department_code' => 'DEP-OVERVIEW',
            'name' => 'Overview Department',
            'status_option_id' => $this->activeStatus->id,
        ]);

        $this->makeDoctor($department, 'Dr. Overview One', 'EMP-OVERVIEW-1', 'LIC-OVERVIEW-1', $this->activeStatus);
        $this->makeDoctor($department, 'Dr. Overview Two', 'EMP-OVERVIEW-2', 'LIC-OVERVIEW-2', $this->inactiveStatus);

        $this->actingAs($this->admin)
            ->get(route('role.departments.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('Total Departments')
            ->assertSeeText('Active Departments')
            ->assertSeeText('Inactive Departments')
            ->assertSeeText('Total Doctors')
            ->assertDontSeeText('Pending Departments');

        $this->assertSame(2, app(DepartmentInterface::class)->totalDoctors());
    }

    private function makeDoctor(
        Department $department,
        string $name,
        string $employeeCode,
        string $licenseNumber,
        MasterDataItem $employmentStatus,
    ): DoctorProfile {
        $staff = Staff::create([
            'full_name' => $name,
            'employee_code' => $employeeCode,
            'department_id' => $department->id,
            'employment_status_option_id' => $employmentStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $licenseNumber,
            'consultation_fee' => 100,
        ]);
    }
}
