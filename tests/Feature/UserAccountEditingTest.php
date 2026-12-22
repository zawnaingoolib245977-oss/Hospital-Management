<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccountEditingTest extends TestCase
{
    use RefreshDatabase;

    private User $hospitalAdmin;
    private Role $hospitalAdminRole;
    private Role $nurseRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hospitalAdminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['users.view', 'users.create', 'users.update', 'users.manage-status'] as $permissionName) {
            $this->hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }
        $this->hospitalAdmin = User::factory()->create();
        $this->hospitalAdmin->assignRole($this->hospitalAdminRole);
        $this->nurseRole = Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']);
    }

    public function test_hospital_admin_can_view_and_edit_hospital_staff_account_details(): void
    {
        $user = $this->nurseAccount('nurse-to-edit@example.test');
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Nurse to Edit',
            'employee_code' => 'EMP-USER-EDIT-001',
            'role_id' => $this->nurseRole->id,
        ]);
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.users.index', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee(route('role.users.edit', ['roleSlug' => $roleSlug, 'user' => $user]), false);

        $this->get(route('role.users.show', ['roleSlug' => $roleSlug, 'user' => $user]))
            ->assertOk()
            ->assertSee('nurse-to-edit@example.test')
            ->assertDontSee('Deactivate account?')
            ->assertDontSee('Activate account?');

        $this->get(route('role.users.edit', ['roleSlug' => $roleSlug, 'user' => $user]))
            ->assertOk();

        $this->get(route('role.users.edit', ['roleSlug' => $roleSlug, 'user' => $user]))
            ->assertSee('name="full_name"', false)
            ->assertSee('readonly', false)
            ->assertSee('Assigned role')
            ->assertSee('Linked staff')
            ->assertSee('EMP-USER-EDIT-001')
            ->assertSee('Account status')
            ->assertSee('Account setup')
            ->assertSee('Effective permissions')
            ->assertDontSee('name="roles[]"', false)
            ->assertDontSee('name="email"', false);

        $this->put(route('role.users.update', ['roleSlug' => $roleSlug, 'user' => $user]), [
            'full_name' => 'Updated Nurse',
            'email' => 'unauthorized-email-change@example.test',
            'roles' => [Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web'])->id],
        ])->assertRedirect(route('role.users.show', ['roleSlug' => $roleSlug, 'user' => $user]));

        $this->assertSame('nurse-to-edit@example.test', $user->fresh()->email);
        $this->assertSame('Updated Nurse', $user->fresh()->name);
        $this->assertTrue($user->fresh()->hasRole($this->nurseRole));
        $this->assertFalse($user->fresh()->hasRole('Doctor'));
        $this->assertSame($user->id, $staff->fresh()->user_id);
    }

    public function test_user_without_update_permission_cannot_edit_staff_account(): void
    {
        $user = $this->nurseAccount('restricted-nurse@example.test');
        $unauthorized = User::factory()->create();
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($unauthorized)
            ->get(route('role.users.edit', ['roleSlug' => $roleSlug, 'user' => $user]))
            ->assertForbidden();

        $this->actingAs($unauthorized)->put(route('role.users.update', [
            'roleSlug' => $roleSlug,
            'user' => $user,
        ]), [
            'first_name' => 'Changed',
            'middle_name' => '',
            'last_name' => 'Name',
            'email' => 'unauthorized@example.test',
            'roles_present' => '1',
            'roles' => [$this->nurseRole->id],
        ])->assertForbidden();

        $this->assertSame('restricted-nurse@example.test', $user->fresh()->email);
    }

    public function test_hospital_admin_cannot_edit_system_level_accounts_or_assign_system_roles(): void
    {
        $systemRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $systemPermission = Permission::firstOrCreate([
            'name' => 'manage system permissions',
            'guard_name' => 'web',
        ]);
        $systemRole->givePermissionTo($systemPermission);
        $systemUser = User::factory()->create(['email' => 'system-user@example.test']);
        $systemUser->assignRole($systemRole);
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.users.edit', ['roleSlug' => $roleSlug, 'user' => $systemUser]))
            ->assertForbidden();

        $nurse = $this->nurseAccount('system-role-check@example.test');
        $this->actingAs($this->hospitalAdmin)->put(route('role.users.update', [
            'roleSlug' => $roleSlug,
            'user' => $nurse,
        ]), [
            'first_name' => $nurse->first_name,
            'middle_name' => '',
            'last_name' => $nurse->last_name,
            'email' => $nurse->email,
            'roles_present' => '1',
            'roles' => [$systemRole->id],
        ])->assertSessionHasErrors('full_name');

        $this->assertFalse($nurse->fresh()->hasRole($systemRole));
    }

    public function test_hospital_admin_can_activate_and_deactivate_staff_accounts(): void
    {
        $user = $this->nurseAccount('status-nurse@example.test');
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)->get(route('role.users.index', ['roleSlug' => $roleSlug]))
            ->assertSee('Deactivate account?')
            ->assertSee(route('role.users.deactivate', ['roleSlug' => $roleSlug, 'user' => $user->id]), false)
            ->assertSee(route('role.users.show', ['roleSlug' => $roleSlug, 'user' => $user->id]), false)
            ->assertSee(route('role.users.edit', ['roleSlug' => $roleSlug, 'user' => $user->id]), false);

        $this->patch(route('role.users.deactivate', [
            'roleSlug' => $roleSlug,
            'user' => $user,
        ]))->assertRedirect(route('role.users.index', ['roleSlug' => $roleSlug]))
            ->assertSessionHas('success', 'User account deactivated successfully.');
        $this->assertFalse($user->fresh()->is_active);

        $this->get(route('role.users.index', ['roleSlug' => $roleSlug]))
            ->assertSee('Activate account?')
            ->assertSee(route('role.users.activate', ['roleSlug' => $roleSlug, 'user' => $user->id]), false)
            ->assertDontSee('Deactivate account?');

        $this->patch(route('role.users.activate', [
            'roleSlug' => $roleSlug,
            'user' => $user,
        ]))->assertRedirect(route('role.users.index', ['roleSlug' => $roleSlug]))
            ->assertSessionHas('success', 'User account activated successfully.');
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_user_management_role_filter_includes_patient_and_returns_only_patient_users(): void
    {
        $patientRole = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);

        $patientUser = User::factory()->create(['email' => 'patient-filter@example.test']);
        $patientUser->assignRole($patientRole);

        $staffUser = $this->nurseAccount('staff-filter@example.test');

        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $response = $this->actingAs($this->hospitalAdmin)->get(route('role.users.index', [
            'roleSlug' => $roleSlug,
            'role' => $patientRole->id,
            'search' => 'filter@example.test',
        ]));

        $response->assertOk()
            ->assertSee('Patient')
            ->assertSee('patient-filter@example.test')
            ->assertDontSee('staff-filter@example.test');

        $users = $response->viewData('users');
        $this->assertCount(1, $users->items());
        $this->assertSame($patientUser->id, $users->items()[0]->id);
        $this->assertSame((string) $patientRole->id, (string) ($response->viewData('filters')['role'] ?? ''));
    }

    private function nurseAccount(string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->assignRole($this->nurseRole);

        return $user;
    }
}
