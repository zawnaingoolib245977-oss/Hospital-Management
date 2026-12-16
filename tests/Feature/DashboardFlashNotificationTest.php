<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFlashNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $hospitalAdmin;
    private string $roleSlug;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::firstOrCreate([
            'name' => 'users.view',
            'guard_name' => 'web',
        ]));
        $this->hospitalAdmin = User::factory()->create();
        $this->hospitalAdmin->assignRole($role);
        $this->roleSlug = AdminDashboardAccess::slugFor($role);
    }

    public function test_success_flash_is_rendered_as_centered_dismissible_notification(): void
    {
        $this->actingAs($this->hospitalAdmin)
            ->withSession(['success' => 'Staff account saved successfully.'])
            ->get(route('role.users.index', ['roleSlug' => $this->roleSlug]))
            ->assertOk()
            ->assertSee('Success')
            ->assertSee('Staff account saved successfully.')
            ->assertSee('Close notification')
            ->assertSee('setTimeout(() => open = false, 4500)', false)
            ->assertDontSee('mb-6 flex items-start gap-3 rounded-xl border border-emerald-200');
    }

    public function test_error_flash_is_rendered_as_an_error_notification(): void
    {
        $this->actingAs($this->hospitalAdmin)
            ->withSession(['error' => 'The staff account could not be saved.'])
            ->get(route('role.users.index', ['roleSlug' => $this->roleSlug]))
            ->assertOk()
            ->assertSee('Something went wrong')
            ->assertSee('The staff account could not be saved.')
            ->assertSee('role="alert"', false)
            ->assertSee('Close notification');
    }
}
