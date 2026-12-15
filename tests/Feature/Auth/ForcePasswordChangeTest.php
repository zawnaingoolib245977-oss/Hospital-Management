<?php

namespace Tests\Feature\Auth;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_login_redirects_to_dedicated_password_change_page(): void
    {
        $user = $this->makeTemporaryStaffUser('Doctor', 'first-login-doctor@example.test');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('password.change.form'));

        $this->get(route('password.change.form'))
            ->assertOk()
            ->assertSee('Change temporary password')
            ->assertSee('Current Temporary Password')
            ->assertSee('New Password')
            ->assertSee('Confirm New Password')
            ->assertSee('Change Password');
    }

    public function test_incorrect_current_password_is_rejected_and_flag_remains(): void
    {
        $user = $this->makeTemporaryStaffUser('Doctor', 'incorrect-password@example.test', [
            'must_change_password' => true,
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($user)
            ->from(route('password.change.form'))
            ->put(route('password.change.update'), [
                'current_password' => 'wrong-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response->assertRedirect(route('password.change.form'));
        $response->assertSessionHasErrorsIn('forcePasswordChange', 'current_password');
        $this->assertTrue($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_successful_change_clears_flag_and_redirects_to_role_dashboard(): void
    {
        $role = Role::create(['name' => 'Doctor', 'guard_name' => 'web']);

        $user = User::factory()->create([
            'email' => 'successful-change@example.test',
            'email_verified_at' => now(),
            'must_change_password' => true,
        ]);
        $user->assignRole($role);

        $response = $this->actingAs($user)->put(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertRedirect(AdminDashboardAccess::dashboardUrlFor($user->fresh()));
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_must_change_password_users_cannot_bypass_via_direct_urls(): void
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'Doctor', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $user = User::factory()->create([
            'email' => 'direct-url-doctor@example.test',
            'email_verified_at' => now(),
            'must_change_password' => true,
        ]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('password.change.form'));

        $this->actingAs($user)
            ->get(AdminDashboardAccess::dashboardUrlFor($user))
            ->assertRedirect(route('password.change.form'));

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertRedirect(route('password.change.form'));

        $this->actingAs($user)
            ->get(route('password.change.form'))
            ->assertOk();
    }

    public function test_all_five_staff_roles_change_temporary_password_then_login_normally(): void
    {
        $roleNames = [
            'Doctor',
            'Nurse',
            'Receptionist',
            'Accountant',
            'Pharmacist',
        ];

        foreach ($roleNames as $index => $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create([
                'email' => strtolower($roleName)."{$index}@example.test",
                'email_verified_at' => now(),
                'must_change_password' => true,
            ]);
            $user->assignRole($role);

            $expected = AdminDashboardAccess::dashboardUrlFor($user);

            $login = $this->post('/login', ['email' => $user->email, 'password' => 'password']);
            $this->assertAuthenticatedAs($user);
            $login->assertRedirect(route('password.change.form'));
            $this->get(route('password.change.form'))->assertOk()->assertSee('Change temporary password');

            $this->from(route('password.change.form'))->put(route('password.change.update'), [
                'current_password' => 'wrong-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])->assertSessionHasErrorsIn('forcePasswordChange', 'current_password');
            $this->assertTrue($user->fresh()->must_change_password);

            $response = $this->put(route('password.change.update'), [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

            $response->assertRedirect($expected);
            $this->assertFalse($user->fresh()->must_change_password);
            $this->assertAuthenticated();
            $this->post('/logout')->assertRedirect('/');
            $this->assertGuest();

            $this->post('/login', ['email' => $user->email, 'password' => 'NewPassword123!'])
                ->assertRedirect($expected);
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_hospital_admin_login_is_not_forced_to_change_password(): void
    {
        $role = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'email' => 'admin-normal-login@example.test',
            'email_verified_at' => now(),
            'must_change_password' => true,
        ]);
        $user->assignRole($role);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(AdminDashboardAccess::dashboardUrlFor($user));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->must_change_password);
        $this->get(route('password.change.form'))->assertRedirect(AdminDashboardAccess::dashboardUrlFor($user));
    }

    public function test_staff_temporary_password_change_still_requires_two_factor_first(): void
    {
        $user = $this->makeTemporaryStaffUser('Doctor', 'two-factor-temporary@example.test', [
            'two_factor_enabled' => true,
            'google2fa_secret' => 'test-secret',
        ]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('twofactor.verify'));
        $this->assertGuest();

        $google2fa = \Mockery::mock();
        $google2fa->shouldReceive('verifyKey')->once()->with('test-secret', '123456')->andReturnTrue();
        $this->app->instance('pragmarx.google2fa', $google2fa);

        $this->withSession(['2fa:web:user:id' => $user->id])
            ->post(route('twofactor.verify.post'), ['code' => '123456'])
            ->assertRedirect(route('password.change.form'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('password.change.form'))->assertOk();
    }

    private function makeTemporaryStaffUser(string $roleName, string $email, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user = User::factory()->create(array_merge([
            'email' => $email,
            'email_verified_at' => now(),
            'must_change_password' => true,
        ], $attributes));
        $user->assignRole($role);

        return $user;
    }
}
