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

class StaffWelcomeEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_account_creation_sends_the_updated_welcome_notification(): void
    {
        Notification::fake();
        $adminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['users.view', 'users.create', 'users.update', 'users.manage-status'] as $permissionName) {
            $adminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName, 'guard_name' => 'web',
            ]));
        }
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);
        $nurseRole = Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']);
        $staff = Staff::create([
            'full_name' => 'Welcome Nurse',
            'employee_code' => 'EMP-WELCOME-NURSE',
            'role_id' => $nurseRole->id,
        ]);

        $this->actingAs($admin)->post(route('role.users.store', [
            'roleSlug' => AdminDashboardAccess::slugFor($adminRole),
        ]), [
            'full_name' => 'Welcome Nurse',
            'email' => 'welcome-nurse@example.test',
            'role_id' => $nurseRole->id,
            'staff_id' => $staff->id,
        ])->assertRedirect()->assertSessionHas('temporary_password');

        $user = User::query()->where('email', 'welcome-nurse@example.test')->firstOrFail();
        $temporaryPassword = session('temporary_password');
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        Notification::assertSentTo($user, StaffWelcomeVerifyEmail::class);
    }

    public function test_staff_welcome_email_contains_temporary_password_and_login_link_without_verification_content(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']));
        $mail = (new StaffWelcomeVerifyEmail('Temp-Secret-123'))->toMail($user);

        $this->assertSame('Welcome to ZENVORA — Your Temporary Password', $mail->subject);
        $this->assertTrue(collect($mail->introLines)->contains(fn (string $line) => str_contains($line, 'Temp-Secret-123')));
        $this->assertSame('Log in to ZENVORA', $mail->actionText);
        $this->assertSame(route('login'), $mail->actionUrl);
        $this->assertStringNotContainsString('verif', strtolower(implode(' ', $mail->introLines)));
    }

    public function test_each_hospital_staff_role_can_log_in_unverified_change_temporary_password_and_reach_its_dashboard(): void
    {
        foreach (['Hospital Admin', 'Doctor', 'Nurse', 'Receptionist', 'Accountant', 'Pharmacist'] as $index => $name) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => 'access-admin-dashboard', 'guard_name' => 'web',
            ]));
            $password = 'Temporary-Password-'.$index;
            $user = User::factory()->create([
                'email' => "staff-{$index}@example.test",
                'password' => $password,
                'email_verified_at' => null,
                'must_change_password' => true,
            ]);
            $user->assignRole($role);

            $this->post('/login', ['email' => $user->email, 'password' => $password])
                ->assertRedirect(route('password.change.form'));
            $this->assertAuthenticatedAs($user);

            $this->get(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($role)]))
                ->assertRedirect(route('password.change.form'));

            $newPassword = 'New-Password-'.$index.'-Secure';
            $this->put(route('password.change.update'), [
                'current_password' => $password,
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])->assertRedirect(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($role)]));

            $this->assertFalse($user->fresh()->must_change_password);
            $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
            $this->get(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($role)]))->assertOk();
            $this->post('/logout');
        }
    }

    public function test_unverified_patient_still_requires_email_verification(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'patient@example.test']);
        $user->assignRole(Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_staff_cannot_log_in_even_with_valid_temporary_password(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive-staff@example.test',
            'password' => 'Temporary-Password-123',
            'is_active' => false,
            'email_verified_at' => null,
            'must_change_password' => true,
        ]);
        $user->assignRole(Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']));

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'Temporary-Password-123',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
