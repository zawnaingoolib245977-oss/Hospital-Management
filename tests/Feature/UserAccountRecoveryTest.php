<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\StaffWelcomeVerifyEmail;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserAccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private User $hospitalAdmin;
    private Role $hospitalAdminRole;
    private Role $nurseRole;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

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

    public function test_recovery_updates_linked_account_email_and_password_and_preserves_relationships(): void
    {
        $permission = Permission::firstOrCreate(['name' => 'nurse.special-access', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'email' => 'wrong-address@example.test',
            'password' => 'Old-Password-123',
            'must_change_password' => false,
        ]);
        $user->assignRole($this->nurseRole);
        $user->givePermissionTo($permission);
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Linked Recovery Nurse',
            'employee_code' => 'EMP-RECOVERY-NURSE',
            'role_id' => $this->nurseRole->id,
        ]);
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.users.recover-account', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('wrong-address@example.test');

        $this->post(route('role.users.recover-account.store', ['roleSlug' => $roleSlug]), [
            'staff_id' => $staff->id,
            'email' => 'correct-address@example.test',
        ])->assertRedirect(route('role.users.recover-account', ['roleSlug' => $roleSlug]))
            ->assertSessionHas('temporary_password');

        $recovered = $user->fresh();
        $temporaryPassword = session('temporary_password');
        $this->assertSame('correct-address@example.test', $recovered->email);
        $this->assertNull($recovered->email_verified_at);
        $this->assertTrue(Hash::check($temporaryPassword, $recovered->password));
        $this->assertTrue($recovered->must_change_password);
        $this->assertSame($user->id, $staff->fresh()->user_id);
        $this->assertSame($this->nurseRole->id, $staff->fresh()->role_id);
        $this->assertTrue($recovered->hasRole($this->nurseRole));
        $this->assertTrue($recovered->hasPermissionTo($permission));
        $this->assertSame($staff->id, Staff::query()->where('user_id', $recovered->id)->sole()->id);

        Notification::assertSentTo($recovered, StaffWelcomeVerifyEmail::class, function (StaffWelcomeVerifyEmail $notification) use ($recovered, $temporaryPassword): bool {
            $mail = $notification->toMail($recovered);

            return $recovered->email === 'correct-address@example.test'
                && collect($mail->introLines)->contains(fn (string $line) => str_contains($line, $temporaryPassword))
                && $mail->actionUrl === route('login');
        });
    }

    public function test_recovery_rejects_duplicate_email_and_keeps_account_unchanged(): void
    {
        $linked = $this->linkedNurse('duplicate-source@example.test');
        User::factory()->create(['email' => 'already-used@example.test']);

        $this->actingAs($this->hospitalAdmin)->post(route('role.users.recover-account.store', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
        ]), [
            'staff_id' => $linked['staff']->id,
            'email' => 'already-used@example.test',
        ])->assertSessionHasErrors('email');

        $this->assertSame('duplicate-source@example.test', $linked['user']->fresh()->email);
        $this->assertFalse($linked['user']->fresh()->must_change_password);
        Notification::assertNothingSent();
    }

    public function test_recovery_does_not_reactivate_an_inactive_account(): void
    {
        $linked = $this->linkedNurse('inactive-source@example.test', false);

        $this->actingAs($this->hospitalAdmin)->post(route('role.users.recover-account.store', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
        ]), [
            'staff_id' => $linked['staff']->id,
            'email' => 'inactive-recovered@example.test',
        ])->assertRedirect();

        $this->assertFalse($linked['user']->fresh()->is_active);
        $this->assertSame($linked['staff']->id, $linked['staff']->fresh()->id);
        $this->assertSame($linked['user']->id, $linked['staff']->fresh()->user_id);
    }

    public function test_non_administrator_cannot_open_or_submit_account_recovery(): void
    {
        $linked = $this->linkedNurse('unauthorized-source@example.test');
        $ordinaryUser = User::factory()->create();
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($ordinaryUser)
            ->get(route('role.users.recover-account', ['roleSlug' => $roleSlug]))
            ->assertForbidden();

        $this->actingAs($ordinaryUser)->post(route('role.users.recover-account.store', [
            'roleSlug' => $roleSlug,
        ]), [
            'staff_id' => $linked['staff']->id,
            'email' => 'unauthorized-new@example.test',
        ])->assertForbidden();

        $this->assertSame('unauthorized-source@example.test', $linked['user']->fresh()->email);
    }

    public function test_recovery_rejects_staff_user_role_mismatch(): void
    {
        $user = User::factory()->create(['email' => 'mismatch@example.test']);
        $user->assignRole(Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']));
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Mismatched Nurse',
            'employee_code' => 'EMP-RECOVERY-MISMATCH',
            'role_id' => $this->nurseRole->id,
        ]);

        $this->actingAs($this->hospitalAdmin)->post(route('role.users.recover-account.store', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
        ]), [
            'staff_id' => $staff->id,
            'email' => 'mismatch-new@example.test',
        ])->assertSessionHasErrors('staff_id');

        $this->assertSame('mismatch@example.test', $user->fresh()->email);
    }

    /** @return array{user: User, staff: Staff} */
    private function linkedNurse(string $email, bool $active = true): array
    {
        $user = User::factory()->create([
            'email' => $email,
            'is_active' => $active,
            'must_change_password' => false,
        ]);
        $user->assignRole($this->nurseRole);
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Recovery Nurse',
            'employee_code' => 'EMP-RECOVERY-'.str()->upper(str()->random(8)),
            'role_id' => $this->nurseRole->id,
        ]);

        return compact('user', 'staff');
    }
}
