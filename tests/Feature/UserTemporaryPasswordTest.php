<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    private Role $hospitalAdminRole;
    private User $hospitalAdmin;
    private User $target;
    private string $roleSlug;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hospitalAdminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['users.view', 'users.update', 'users.manage-status'] as $permissionName) {
            $this->hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $this->hospitalAdmin = User::factory()->create();
        $this->hospitalAdmin->assignRole($this->hospitalAdminRole);

        $this->target = User::factory()->create([
            'password' => 'Old-Temporary-Password',
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $staffRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $staffRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'doctors.manage',
            'guard_name' => 'web',
        ]));
        $this->target->assignRole($staffRole);

        $this->roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);
    }

    public function test_reset_temporary_password_updates_hash_and_must_change_password(): void
    {
        $oldHash = $this->target->password;

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.reset-temporary-password', [
                'roleSlug' => $this->roleSlug,
                'user' => $this->target,
            ]))
            ->assertRedirect(route('role.users.show', [
                'roleSlug' => $this->roleSlug,
                'user' => $this->target,
            ]))
            ->assertSessionHas('success')
            ->assertSessionHas('temporary_password');

        $temporaryPassword = session('temporary_password');
        $this->target->refresh();

        $this->assertIsString($temporaryPassword);
        $this->assertGreaterThanOrEqual(16, strlen($temporaryPassword));
        $this->assertNotSame($oldHash, $this->target->password);
        $this->assertTrue(Hash::check($temporaryPassword, $this->target->password));
        $this->assertTrue($this->target->must_change_password);
        $this->assertTrue($this->target->is_active);
    }

    public function test_reset_password_is_only_available_to_users_who_can_update_the_target(): void
    {
        $unprivilegedRole = Role::firstOrCreate(['name' => 'unprivileged-temp-password', 'guard_name' => 'web']);
        $unprivileged = User::factory()->create();
        $unprivileged->assignRole($unprivilegedRole);

        $this->actingAs($unprivileged)
            ->post(route('role.users.reset-temporary-password', [
                'roleSlug' => AdminDashboardAccess::slugFor($unprivilegedRole),
                'user' => $this->target,
            ]))
            ->assertForbidden();

        $this->assertTrue(Hash::check('Old-Temporary-Password', $this->target->fresh()->password));
    }

    public function test_resetting_hospital_admin_password_does_not_require_a_forced_change(): void
    {
        app(\App\Services\users::class)->resetTemporaryPassword($this->hospitalAdmin);

        $this->assertFalse($this->hospitalAdmin->fresh()->must_change_password);
    }

    public function test_user_details_displays_reset_action_and_one_time_password_panel(): void
    {
        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.users.show', [
                'roleSlug' => $this->roleSlug,
                'user' => $this->target,
            ]))
            ->assertOk()
            ->assertSeeText('Reset Temporary Password');

        $this->actingAs($this->hospitalAdmin)
            ->withSession(['temporary_password' => 'One-Time-Password-123'])
            ->get(route('role.users.show', [
                'roleSlug' => $this->roleSlug,
                'user' => $this->target,
            ]))
            ->assertOk()
            ->assertSeeText('One-Time-Password-123')
            ->assertSeeText('Copy password');
    }
}
