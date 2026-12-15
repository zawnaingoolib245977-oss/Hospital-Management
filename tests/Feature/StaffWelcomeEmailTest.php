<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\StaffWelcomeVerifyEmail;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffWelcomeEmailTest extends TestCase
{
    use RefreshDatabase;

    private Role $hospitalAdminRole;
    private User $hospitalAdmin;
    private Role $nurseRole;
    private Role $doctorRole;
    private string $roleSlug;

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
        $this->doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $this->roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);
    }

    public function test_staff_account_creation_sends_welcome_verification_email_with_temporary_password(): void
    {
        Notification::fake();

        $staff = Staff::create([
            'full_name' => 'Welcome Nurse',
            'employee_code' => 'EMP-WELCOME-NURSE',
            'role_id' => $this->nurseRole->id,
        ]);

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $this->roleSlug]), [
                'full_name' => 'Welcome Nurse',
                'email' => 'welcome-nurse@example.test',
                'role_id' => $this->nurseRole->id,
                'staff_id' => $staff->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('temporary_password');

        $user = User::query()->where('email', 'welcome-nurse@example.test')->firstOrFail();
        $temporaryPassword = session('temporary_password');

        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->must_change_password);
        $this->assertNotSame($temporaryPassword, $user->password);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));

        Notification::assertSentTo($user, StaffWelcomeVerifyEmail::class);

        $notification = new StaffWelcomeVerifyEmail($temporaryPassword);
        $mail = $notification->toMail($user);

        $this->assertSame('Welcome to ZENVORA — Verify Your Account', $mail->subject);
        $this->assertTrue(collect($mail->introLines)->contains(fn (string $line): bool => str_contains($line, $temporaryPassword)));
        $this->assertStringContainsString('verify-email', $mail->actionUrl);
    }

    public function test_unverified_staff_cannot_reach_app_but_can_verify_and_change_temporary_password(): void
    {
        $temporaryPassword = 'Temporary-123456';
        $user = User::factory()->create([
            'email' => 'verify-staff@example.test',
            'password' => $temporaryPassword,
            'email_verified_at' => null,
            'must_change_password' => true,
        ]);
        $user->forceFill(['must_change_password' => true])->save();
        $user->assignRole($this->nurseRole);

        $this->post('/login', [
            'email' => $user->email,
            'password' => $temporaryPassword,
        ])
            ->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs($user);

        $signedUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->get($signedUrl)
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->put('/password', [
            'current_password' => $temporaryPassword,
            'password' => 'New-Secure-Password-123!',
            'password_confirmation' => 'New-Secure-Password-123!',
        ])
            ->assertRedirect();

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('New-Secure-Password-123!', $user->fresh()->password));
    }

    public function test_unverified_staff_is_blocked_from_dashboard_and_verified_staff_can_login_with_changed_password(): void
    {
        $user = User::factory()->create([
            'email' => 'login-staff@example.test',
            'password' => 'Temporary-123456',
            'email_verified_at' => null,
            'must_change_password' => true,
        ]);
        $user->assignRole($this->nurseRole);

        $this->get(route('role.dashboard', [
            'roleSlug' => $this->roleSlug,
        ]))->assertRedirect();

        $user->forceFill([
            'email_verified_at' => now(),
            'password' => Hash::make('Changed-Password-123'),
            'must_change_password' => true,
        ])->save();

        $this->post('/logout');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Changed-Password-123',
        ])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_doctor_user_created_by_admin_can_login_with_temporary_password_without_email_verification(): void
    {
        Notification::fake();

        $staff = Staff::create([
            'full_name' => 'Linked Doctor',
            'employee_code' => 'EMP-LINKED-DOCTOR-LOGIN',
            'role_id' => $this->doctorRole->id,
        ]);

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $this->roleSlug]), [
                'full_name' => 'Linked Doctor',
                'email' => '  Linked-Doctor@Example.test  ',
                'role_id' => $this->doctorRole->id,
                'staff_id' => $staff->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('temporary_password');

        $temporaryPassword = session('temporary_password');
        $user = User::query()->where('email', 'linked-doctor@example.test')->firstOrFail();

        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));

        $this->post('/logout');

        $this->post('/login', [
            'email' => '  LINKED-DOCTOR@EXAMPLE.TEST  ',
            'password' => $temporaryPassword,
        ])
            ->assertRedirect(route('password.change.form'));

        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, StaffWelcomeVerifyEmail::class, function (StaffWelcomeVerifyEmail $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Welcome to ZENVORA — Your Temporary Password'
                && $mail->actionText === null;
        });

        $this->put(route('password.change.update'), [
            'current_password' => $temporaryPassword,
            'password' => 'Changed-Doctor-Password-123',
            'password_confirmation' => 'Changed-Doctor-Password-123',
        ])
            ->assertRedirect(route('role.dashboard', [
                'roleSlug' => AdminDashboardAccess::slugFor($this->doctorRole),
            ]));
    }
}
