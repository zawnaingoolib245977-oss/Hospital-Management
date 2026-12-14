<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private Role $hospitalAdminRole;
    private User $hospitalAdmin;
    private Role $doctorRole;
    private Role $nurseRole;
    private ?Department $department = null;
    private MasterDataItem $activeStatus;
    private MasterDataItem $inactiveStatus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $this->nurseRole = Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']);
        foreach (['Receptionist', 'Accountant', 'Pharmacist'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->hospitalAdminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['staff.view', 'staff.create', 'staff.update', 'staff.manage-status'] as $permissionName) {
            $this->hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->hospitalAdmin = User::factory()->create();
        $this->hospitalAdmin->assignRole($this->hospitalAdminRole);

        $statusCategory = MasterDataCategory::firstOrCreate([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $this->activeStatus = MasterDataItem::firstOrCreate([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
        ], [
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->inactiveStatus = MasterDataItem::firstOrCreate([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'inactive',
        ], [
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->department = Department::create([
            'department_code' => 'DEP-STAFF-ROLE',
            'name' => 'Staff Role Department',
            'status_option_id' => $this->activeStatus->id,
        ]);
    }

    public function test_staff_creation_is_unlinked_and_assigns_a_hospital_staff_role(): void
    {
        $response = $this->actingAs($this->hospitalAdmin)->post(
            route('role.staff.store', ['roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole)]),
            [
                'full_name' => 'Unlinked Nurse',
                'employee_code' => 'EMP-UNLINKED-NURSE',
                'department_id' => $this->department->id,
                'role_id' => $this->nurseRole->id,
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $staff = Staff::query()->where('employee_code', 'EMP-UNLINKED-NURSE')->firstOrFail();
        $this->assertNull($staff->user_id);
        $this->assertSame($this->nurseRole->id, $staff->role_id);
        $this->assertSame('Nurse', $staff->position);
    }

    public function test_system_roles_cannot_be_assigned_to_staff(): void
    {
        $systemRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $response = $this->actingAs($this->hospitalAdmin)->post(
            route('role.staff.store', ['roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole)]),
            [
                'employee_code' => 'EMP-SYSTEM-ROLE',
                'role_id' => $systemRole->id,
            ]
        );

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('staff', ['employee_code' => 'EMP-SYSTEM-ROLE']);
    }

    public function test_updating_linked_staff_role_synchronizes_the_users_spatie_role(): void
    {
        $user = User::factory()->create();
        $user->assignRole($this->doctorRole);

        $staff = Staff::create([
            'user_id' => $user->id,
            'role_id' => $this->doctorRole->id,
            'full_name' => $user->name,
            'employee_code' => 'EMP-LINKED-SYNC',
            'department_id' => $this->department->id,
        ]);

        $response = $this->actingAs($this->hospitalAdmin)->put(
            route('role.staff.update', [
                'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
                'staff' => $staff->id,
            ]),
            [
                'employee_code' => 'EMP-LINKED-SYNC',
                'department_id' => $this->department->id,
                'role_id' => $this->nurseRole->id,
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame($this->nurseRole->id, $staff->role_id);
        $this->assertTrue($user->fresh()->hasExactRoles([$this->nurseRole->name]));
    }

    public function test_doctor_profile_relationship_resolves_the_explicit_doctor_role(): void
    {
        $doctorUser = User::factory()->create();
        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'role_id' => null,
            'full_name' => $doctorUser->name,
            'employee_code' => 'EMP-DOC-BACKFILL-CHECK',
            'department_id' => $this->department->id,
        ]);

        DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-BACKFILL-CHECK',
            'consultation_fee' => 100,
        ]);

        $staff->update(['role_id' => $this->doctorRole->id]);

        $this->assertSame('Doctor', $staff->fresh()->position);
        $this->assertSame($this->doctorRole->id, $staff->fresh()->role_id);
    }

    public function test_create_form_excludes_doctor_and_doctor_cannot_be_created_through_staff_management(): void
    {
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.staff.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertViewHas('staffRoles', function ($roles) {
                $names = $roles->pluck('name')->all();

                return ! in_array('Doctor', $names, true)
                    && in_array('Nurse', $names, true)
                    && in_array('Receptionist', $names, true)
                    && in_array('Accountant', $names, true)
                    && in_array('Pharmacist', $names, true);
            })
            ->assertSee('value="'.$this->nurseRole->id.'"', false);

        foreach (['Receptionist', 'Accountant', 'Pharmacist'] as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $this->actingAs($this->hospitalAdmin)
                ->get(route('role.staff.create', ['roleSlug' => $roleSlug]))
                ->assertSee('value="'.$role->id.'"', false);
        }

        $response = $this->actingAs($this->hospitalAdmin)->post(
            route('role.staff.store', ['roleSlug' => $roleSlug]),
            [
                'full_name' => 'Invalid Doctor Staff',
                'employee_code' => 'EMP-NO-DIRECT-DOCTOR',
                'role_id' => $this->doctorRole->id,
            ]
        );

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('staff', ['employee_code' => 'EMP-NO-DIRECT-DOCTOR']);
    }

    public function test_staff_list_shows_deactivate_and_reactivate_instead_of_delete_while_preserving_view_and_edit(): void
    {
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $activeStaff = Staff::create([
            'full_name' => 'Active Nurse',
            'employee_code' => 'EMP-ACTIVE-001',
            'role_id' => $this->nurseRole->id,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $inactiveStaff = Staff::create([
            'full_name' => 'Inactive Nurse',
            'employee_code' => 'EMP-INACTIVE-002',
            'role_id' => $this->nurseRole->id,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->inactiveStatus->id,
        ]);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.staff.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee(route('role.staff.show', ['roleSlug' => $roleSlug, 'staff' => $activeStaff->id]), false)
            ->assertSee(route('role.staff.edit', ['roleSlug' => $roleSlug, 'staff' => $activeStaff->id]), false)
            ->assertSee(route('role.staff.show', ['roleSlug' => $roleSlug, 'staff' => $inactiveStaff->id]), false)
            ->assertSee(route('role.staff.edit', ['roleSlug' => $roleSlug, 'staff' => $inactiveStaff->id]), false)
            ->assertSee(route('role.staff.deactivate', ['roleSlug' => $roleSlug, 'staff' => $activeStaff->id]), false)
            ->assertDontSee(route('role.staff.reactivate', ['roleSlug' => $roleSlug, 'staff' => $activeStaff->id]), false)
            ->assertSee(route('role.staff.reactivate', ['roleSlug' => $roleSlug, 'staff' => $inactiveStaff->id]), false)
            ->assertDontSee(route('role.staff.deactivate', ['roleSlug' => $roleSlug, 'staff' => $inactiveStaff->id]), false)
            ->assertDontSee('Delete staff')
            ->assertDontSee('Delete this staff member?');
    }

    public function test_staff_can_be_deactivated_and_reactivated_without_deactivating_linked_user(): void
    {
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $linkedUser = User::factory()->create(['is_active' => true]);
        $linkedUser->assignRole($this->nurseRole);

        $staff = Staff::create([
            'user_id' => $linkedUser->id,
            'role_id' => $this->nurseRole->id,
            'full_name' => $linkedUser->name,
            'employee_code' => 'EMP-STATUS-TOGGLE',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->hospitalAdmin)
            ->patch(route('role.staff.deactivate', ['roleSlug' => $roleSlug, 'staff' => $staff->id]))
            ->assertRedirect(route('role.staff.index', ['roleSlug' => $roleSlug]))
            ->assertSessionHas('success', 'Staff member deactivated.');

        $staff->refresh();
        $linkedUser->refresh();

        $this->assertSame($this->inactiveStatus->id, $staff->employment_status_option_id);
        $this->assertSame($linkedUser->id, $staff->user_id);
        $this->assertTrue((bool) $linkedUser->is_active);
        $this->assertDatabaseHas('staff', ['id' => $staff->id, 'user_id' => $linkedUser->id]);

        $this->actingAs($this->hospitalAdmin)
            ->patch(route('role.staff.reactivate', ['roleSlug' => $roleSlug, 'staff' => $staff->id]))
            ->assertRedirect(route('role.staff.index', ['roleSlug' => $roleSlug]))
            ->assertSessionHas('success', 'Staff member reactivated.');

        $staff->refresh();
        $this->assertSame($this->activeStatus->id, $staff->employment_status_option_id);
        $this->assertSame($linkedUser->id, $staff->user_id);
    }

    public function test_permanent_staff_deletion_is_disabled_and_unauthorized_status_change_is_forbidden(): void
    {
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $staff = Staff::create([
            'full_name' => 'Protected Staff',
            'employee_code' => 'EMP-PROTECTED-STATUS',
            'role_id' => $this->nurseRole->id,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->hospitalAdmin)
            ->delete("/{$roleSlug}/staff/{$staff->id}")
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('staff', ['id' => $staff->id]);

        $viewOnlyRole = Role::firstOrCreate(['name' => 'Staff Viewer', 'guard_name' => 'web']);
        $viewOnlyRole->givePermissionTo(Permission::firstOrCreate(['name' => 'staff.view', 'guard_name' => 'web']));

        $viewer = User::factory()->create();
        $viewer->assignRole($viewOnlyRole);
        $viewerSlug = AdminDashboardAccess::slugFor($viewOnlyRole);

        $this->actingAs($viewer)
            ->patch(route('role.staff.deactivate', ['roleSlug' => $viewerSlug, 'staff' => $staff->id]))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('role.staff.reactivate', ['roleSlug' => $viewerSlug, 'staff' => $staff->id]))
            ->assertForbidden();

        $this->assertSame($this->activeStatus->id, $staff->fresh()->employment_status_option_id);
    }
}
