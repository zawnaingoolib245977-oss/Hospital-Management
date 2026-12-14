<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\users;
use App\Support\AdminDashboardAccess;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_renders_the_public_homepage_for_guests_and_regular_users(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('User management and access control')
            ->assertSee('Sign in');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()->assertSee('My profile');
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_renders_database_backed_totals_and_the_recent_registration_panel(): void
    {
        $user = $this->createAdminUser();
        Role::create(['name' => 'editor', 'guard_name' => 'web']);
        Permission::create(['name' => 'content.edit', 'guard_name' => 'web']);
        $registeredUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'super-admin']))
            ->assertOk()
            ->assertSee('Total users')
            ->assertSee('Verified accounts')
            ->assertSee('Roles')
            ->assertSee('Permissions')
            ->assertSee('Recent registrations')
            ->assertSee('Administrative activity')
            ->assertSee($registeredUser->email);
    }

    public function test_dashboard_only_shows_statistics_allowed_by_the_users_permissions(): void
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-administrator', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.dashboard', ['roleSlug' => 'role-administrator']))
            ->assertOk()
            ->assertSee('Roles')
            ->assertDontSee('Total users')
            ->assertDontSee('Recent registrations');
    }

    public function test_user_management_requires_its_permission_and_assigns_roles(): void
    {
        $manager = $this->createUserManager();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);

        $this->actingAs(User::factory()->create())
            ->get('/super-admin/users')
            ->assertForbidden();

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.create', 'user-manager'))
            ->assertOk()
            ->assertSee('Role assignment');

        $this->actingAs($manager)
            ->post($this->roleRoute('role.users.store', 'user-manager'), [
                'full_name' => 'Riley Taylor',
                'email' => 'riley@example.com',
                'role_id' => $role->id,
            ])
            ->assertRedirect($this->roleRoute('role.users.create', 'user-manager'))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'riley@example.com')->firstOrFail();
        $this->assertTrue($created->hasRole($role));

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.show', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Effective permissions')
            ->assertSee('Assigned roles');

        $this->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Save changes');
    }

    public function test_user_role_assignments_can_be_cleared(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($manager)
            ->put($this->roleRoute('role.users.update', 'user-manager', ['user' => $user]), [
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'roles_present' => '1',
            ])
            ->assertRedirect($this->roleRoute('role.users.show', 'user-manager', ['user' => $user]))
            ->assertSessionHasNoErrors();

        $this->assertSame([], $user->fresh()->roles()->pluck('id')->all());
    }

    public function test_role_dashboard_requires_the_matching_assigned_role_and_selects_roles_explicitly(): void
    {
        $user = $this->createAdminUser();
        $secondRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $user->assignRole($secondRole);

        $this->actingAs($user)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('Active role');

        $this->get('/user-administrator/dashboard')->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $secondRole->id])
            ->assertRedirect('/user-administrator/dashboard');
        $this->get('/user-administrator/dashboard')->assertOk();
        Role::create(['name' => 'restricted-role', 'guard_name' => 'web']);
        $this->get('/restricted-role/dashboard')->assertForbidden();
        $duplicateRoleA = Role::create(['name' => 'duplicate slug', 'guard_name' => 'web']);
        $duplicateRoleB = Role::create(['name' => 'duplicate-slug', 'guard_name' => 'web']);
        $user->assignRole([$duplicateRoleA, $duplicateRoleB]);
        $slugA = AdminDashboardAccess::slugFor($duplicateRoleA);
        $slugB = AdminDashboardAccess::slugFor($duplicateRoleB);
        $this->assertNotSame($slugA, $slugB);
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertForbidden();
        $this->post(route('active-role.update'), ['role_id' => $duplicateRoleA->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugA]));
        $this->get(route('role.dashboard', ['roleSlug' => $slugA]))->assertOk();
        $this->post(route('active-role.update'), ['role_id' => $duplicateRoleB->id])
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugB]));
        $this->get(route('role.dashboard', ['roleSlug' => $slugB]))->assertOk();
        $this->get('/unknown-role/dashboard')->assertNotFound();

        $this->get(route('dashboard'))
            ->assertRedirect(route('role.dashboard', ['roleSlug' => $slugB]));
    }

    public function test_role_profile_routes_are_assignment_bound_and_use_the_role_dashboard_layout(): void
    {
        $role = Role::create(['name' => 'profile-administrator', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);
        $otherRole = Role::create(['name' => 'other-administrator', 'guard_name' => 'web']);

        $this->actingAs($user)
            ->get('/profile-administrator/profile')
            ->assertOk()
            ->assertSee('Workspace')
            ->assertSee('Account')
            ->assertSee($user->email)
            ->assertSee('href="'.route('role.twofactor.setup', ['roleSlug' => 'profile-administrator']).'"', false);

        $this->get('/profile')
            ->assertStatus(307)
            ->assertRedirect('/profile-administrator/profile');

        $this->patch('/profile-administrator/profile', [
            'name' => 'Updated Role Profile',
            'email' => $user->email,
        ])->assertRedirect('/profile-administrator/profile');
        $this->assertSame('Updated Role Profile', $user->fresh()->name);

        $this->get('/other-administrator/profile')->assertForbidden();
    }

    public function test_super_admin_and_staff_management_pages_use_their_role_prefixes(): void
    {
        $superAdmin = $this->createAdminUser();
        $superAdminRoute = fn (string $name, array $parameters = []): string => $this->roleRoute(
            "role.{$name}",
            'super-admin',
            $parameters
        );

        $this->actingAs($superAdmin)
            ->get('/super-admin/dashboard')
            ->assertOk()
            ->assertSee('href="'.$superAdminRoute('users.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('roles.index').'"', false)
            ->assertSee('href="'.$superAdminRoute('permissions.index').'"', false);

        $this->get($superAdminRoute('users.index'))->assertOk();
        $this->get($superAdminRoute('roles.index'))->assertOk();
        $this->get($superAdminRoute('permissions.index'))->assertOk();
        $this->get('/roles')->assertStatus(307)->assertRedirect('/super-admin/roles');

        $manageUsers = Permission::query()
            ->where('name', 'manage users')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $staffRole = Role::create(['name' => 'staff', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($manageUsers);
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);
        Role::create(['name' => 'another-role', 'guard_name' => 'web']);

        $this->actingAs($staff)
            ->get('/staff/users')
            ->assertOk()
            ->assertSee('href="'.$this->roleRoute('role.users.index', 'staff').'"', false);

        $this->get('/another-role/users')->assertForbidden();
    }

    public function test_live_tables_search_and_combine_the_supported_filters(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'support-operator', 'guard_name' => 'web']);
        $matched = User::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Searchable',
            'email' => 'jordan.searchable@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $matched->assignRole($role);
        $alsoMatched = User::factory()->create([
            'first_name' => 'Avery',
            'email' => 'aaron.searchable@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $alsoMatched->assignRole($role);
        User::factory()->create([
            'first_name' => 'Jordan',
            'email' => 'jordan.unverified@example.com',
            'email_verified_at' => null,
            'is_active' => false,
        ]);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'search' => 'support',
                'role' => $role->id,
                'sort' => 'email',
                'direction' => 'asc',
                'status' => '1',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSeeInOrder(['aaron.searchable@example.com', 'jordan.searchable@example.com'])
            ->assertSee('jordan.searchable@example.com')
            ->assertDontSee('jordan.unverified@example.com')
            ->assertSee('Showing 1–2 of 2');

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'status' => '0',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('jordan.unverified@example.com')
            ->assertDontSee('jordan.searchable@example.com');
    }

    public function test_role_and_permission_tables_support_ajax_search_and_sorting(): void
    {
        $roleAdmin = $this->createRoleManager();
        Role::create(['name' => 'editor-role', 'guard_name' => 'web']);
        Role::create(['name' => 'editor-alpha', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.export', 'guard_name' => 'web']);
        Permission::create(['name' => 'users.import', 'guard_name' => 'web']);

        $this->actingAs($roleAdmin)
            ->get($this->roleRoute('role.roles.index', 'role-manager', ['search' => 'editor', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['editor-role', 'editor-alpha'])
            ->assertDontSee('user-manager');

        $permissionAdmin = $this->createPermissionManager();
        $this->actingAs($permissionAdmin)
            ->get($this->roleRoute('role.permissions.index', 'permission-manager', ['search' => 'users.', 'sort' => 'name', 'direction' => 'desc']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSeeInOrder(['users.import', 'users.export'])
            ->assertDontSee('roles.manage');
    }

    public function test_user_listing_query_count_does_not_grow_with_result_count(): void
    {
        $manager = $this->createUserManager();
        User::factory()->create(['email' => 'one.result@example.com']);
        foreach (range(1, 18) as $index) {
            User::factory()->create(['email' => "batch{$index}@example.com"]);
        }

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'warmup']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $selectCount = 0;
        DB::listen(function (QueryExecuted $query) use (&$selectCount): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')) {
                $selectCount++;
            }
        });

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'one.result']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();
        $singleResultQueryCount = $selectCount;

        $selectCount = 0;
        $this->get($this->roleRoute('role.users.index', 'user-manager', ['search' => 'batch']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk();

        $this->assertLessThanOrEqual(1, abs($singleResultQueryCount - $selectCount));
    }

    private function createUserManager(): User
    {
        $permission = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);
        $role = Role::create([
            'name' => 'user-manager',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        foreach (['users.view', 'users.update', 'users.create', 'users.delete'] as $permissionName) {
            $role->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function createRoleManager(): User
    {
        $permission = Permission::create(['name' => 'manage roles', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'role-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPermissionManager(): User
    {
        $permission = Permission::create(['name' => 'manage permissions', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'permission-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createAdminUser(): User
    {
        $permissions = collect([
            'manage users',
            'manage roles',
            'manage permissions',
        ])->map(fn (string $name) => Permission::create([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_user_management_hides_roles_and_rejects_hospital_roles_for_patient_accounts(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $hospitalAdminRole = Role::create(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $hospitalAdminRole->givePermissionTo($manageUsers);
        foreach (['users.view', 'users.create', 'users.update', 'users.delete'] as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $hospitalAdminRole->givePermissionTo($permission);
        }

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $patientRole = Role::create(['name' => 'Patient', 'guard_name' => 'web']);
        $doctorRole = Role::create(['name' => 'Doctor', 'guard_name' => 'web']);

        $target = User::factory()->create();
        $target->assignRole([$patientRole, $doctorRole]);

        $roleSlug = AdminDashboardAccess::slugFor($hospitalAdminRole);

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.create', $roleSlug))
            ->assertOk()
            ->assertDontSee('>Patient<', false);

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.edit', $roleSlug, ['user' => $target]))
            ->assertOk()
            ->assertDontSeeText('Role assignment')
            ->assertDontSee('value="'.$patientRole->id.'"', false)
            ->assertDontSee('value="'.$doctorRole->id.'"', false);

        $this->put($this->roleRoute('role.users.update', $roleSlug, ['user' => $target]), [
            'first_name' => $target->first_name,
            'middle_name' => $target->middle_name,
            'last_name' => $target->last_name,
            'email' => $target->email,
            'roles_present' => '1',
            'roles' => [$doctorRole->id],
        ])->assertSessionHasErrors('roles');

        $this->assertTrue($target->fresh()->hasRole($patientRole));
        $this->assertTrue($target->fresh()->hasRole($doctorRole));

        $this->get($this->roleRoute('role.users.index', $roleSlug))
            ->assertOk()
            ->assertSee('Patient');
    }

    public function test_patient_relationship_also_hides_roles_and_rejects_staff_assignment(): void
    {
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $hospitalAdminRole = Role::create(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $hospitalAdminRole->givePermissionTo($manageUsers);

        foreach (['users.view', 'users.update'] as $permissionName) {
            $hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $nurseRole = Role::create(['name' => 'Nurse', 'guard_name' => 'web']);
        $target = User::factory()->create();
        Patient::create([
            'user_id' => $target->id,
            'patient_code' => 'PT-USER-EDIT-RELATION',
            'full_name' => $target->name,
        ]);

        $roleSlug = AdminDashboardAccess::slugFor($hospitalAdminRole);

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.edit', $roleSlug, ['user' => $target]))
            ->assertOk()
            ->assertDontSeeText('Role assignment')
            ->assertDontSee('value="'.$nurseRole->id.'"', false);

        $this->put($this->roleRoute('role.users.update', $roleSlug, ['user' => $target]), [
            'first_name' => $target->first_name,
            'middle_name' => $target->middle_name,
            'last_name' => $target->last_name,
            'email' => $target->email,
            'roles_present' => '1',
            'roles' => [$nurseRole->id],
        ])->assertSessionHasErrors('roles');

        $this->assertFalse($target->fresh()->hasRole($nurseRole));
    }

    public function test_hospital_admin_can_see_and_assign_all_hospital_roles_but_not_system_roles(): void
    {
        $hospitalAdminRole = Role::create(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['users.view', 'users.create', 'users.update', 'users.manage-status'] as $permissionName) {
            $hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $hospitalRoleNames = [
            'Hospital Admin',
            'Doctor',
            'Nurse',
            'Receptionist',
            'Accountant',
            'Pharmacist',
        ];

        $roles = collect($hospitalRoleNames)->mapWithKeys(fn (string $name) => [
            $name => Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']),
        ]);

        foreach (['super-admin', 'user-administrator', 'role-administrator', 'permission-administrator'] as $systemRoleName) {
            Role::create(['name' => $systemRoleName, 'guard_name' => 'web']);
        }

        $roleSlug = AdminDashboardAccess::slugFor($hospitalAdminRole);

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.create', $roleSlug))
            ->assertOk()
            ->assertSee('Hospital Admin')
            ->assertSee('Doctor')
            ->assertSee('Nurse')
            ->assertSee('Receptionist')
            ->assertSee('Accountant')
            ->assertSee('Pharmacist')
            ->assertDontSee('Super Admin')
            ->assertDontSee('User Administrator')
            ->assertDontSee('Role Administrator')
            ->assertDontSee('Permission Administrator');

        $doctorStaff = Staff::create([
            'full_name' => 'Doctor Account',
            'employee_code' => 'EMP-DOCTOR-ACCOUNT',
            'role_id' => $roles['Doctor']->id,
        ]);

        $this->actingAs($hospitalAdmin)
            ->post($this->roleRoute('role.users.store', $roleSlug), [
                'full_name' => 'Doctor Account',
                'email' => 'doctor-account@example.test',
                'role_id' => $roles['Doctor']->id,
                'staff_id' => $doctorStaff->id,
            ])
            ->assertRedirect($this->roleRoute('role.users.create', $roleSlug))
            ->assertSessionHasNoErrors();

        $created = User::query()->where('email', 'doctor-account@example.test')->firstOrFail();
        $this->assertTrue($created->hasRole('Doctor'));

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.edit', $roleSlug, ['user' => $created]))
            ->assertOk()
            ->assertSee('Effective permissions')
            ->assertSee('Assigned roles');

        $this->get($this->roleRoute('role.users.edit', 'user-manager', ['user' => $created]))
            ->assertOk()
            ->assertSee('Save changes');
    }

    public function test_unauthorized_users_cannot_access_user_role_assignment(): void
    {
        $role = Role::create(['name' => 'unprivileged-role', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($user)
            ->get($this->roleRoute('role.users.create', $roleSlug))
            ->assertForbidden();

        $this->actingAs($user)
            ->post($this->roleRoute('role.users.store', $roleSlug), [
                'full_name' => 'Unauthorized Account',
                'email' => 'unauthorized@example.test',
                'role_id' => Role::firstOrCreate([
                    'name' => 'Doctor',
                    'guard_name' => 'web',
                ])->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.test']);
    }

    public function test_staff_user_role_assignment_remains_available(): void
    {
        $hospitalAdminRole = Role::create(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['users.view', 'users.update'] as $permissionName) {
            $hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $doctorRole = Role::create(['name' => 'Doctor', 'guard_name' => 'web']);
        $target = User::factory()->create();
        $roleSlug = AdminDashboardAccess::slugFor($hospitalAdminRole);

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.edit', $roleSlug, ['user' => $target]))
            ->assertOk()
            ->assertSeeText('Role assignment')
            ->assertSee('value="'.$doctorRole->id.'"', false);

        app(users::class)->updateForAdministration($target, [
            'first_name' => $target->first_name,
            'middle_name' => $target->middle_name,
            'last_name' => $target->last_name,
            'email' => $target->email,
            'roles' => [$doctorRole->id],
        ]);

        $this->assertTrue($target->fresh()->hasRole($doctorRole));
    }

    public function test_edit_user_hides_password_fields_and_rejects_manual_password_updates(): void
    {
        $hospitalAdminRole = Role::create(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        foreach (['users.view', 'users.update'] as $permissionName) {
            $hospitalAdminRole->givePermissionTo(Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]));
        }

        $hospitalAdmin = User::factory()->create();
        $hospitalAdmin->assignRole($hospitalAdminRole);

        $target = User::factory()->create([
            'password' => Hash::make('OriginalPassword123'),
        ]);
        $originalHash = $target->password;
        $roleSlug = AdminDashboardAccess::slugFor($hospitalAdminRole);

        $this->actingAs($hospitalAdmin)
            ->get($this->roleRoute('role.users.edit', $roleSlug, ['user' => $target]))
            ->assertOk()
            ->assertDontSee('name="password"', false)
            ->assertDontSee('name="password_confirmation"', false)
            ->assertDontSeeText('New password')
            ->assertDontSeeText('Confirm new password');

        $this->actingAs($hospitalAdmin)
            ->put($this->roleRoute('role.users.update', $roleSlug, ['user' => $target]), [
                'first_name' => $target->first_name,
                'middle_name' => $target->middle_name,
                'last_name' => $target->last_name,
                'email' => $target->email,
                'roles_present' => '1',
                'password' => 'ManuallyChanged123',
                'password_confirmation' => 'ManuallyChanged123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame($originalHash, $target->fresh()->password);
        $this->assertFalse(Hash::check('ManuallyChanged123', $target->fresh()->password));
    }

    public function test_user_search_displays_account_status_and_filter_actions(): void
    {
        $manager = $this->createUserManager();

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager'))
            ->assertOk()
            ->assertSee('All Accounts')
            ->assertSee('Active')
            ->assertSee('Inactive')
            ->assertSee('Apply Filters')
            ->assertSee('Clear Filters')
            ->assertDontSee('name="verified"', false)
            ->assertDontSeeText('Pending verification')
            ->assertSeeText('Account Status')
            ->assertSee('name="email_status"', false)
            ->assertSeeText('Verified')
            ->assertSeeText('Pending Verification')
            ->assertSeeText('Account Status');
    }

    public function test_email_status_filter_supports_verified_pending_and_combined_search_filters(): void
    {
        $manager = $this->createUserManager();
        $role = Role::create(['name' => 'email-status-role', 'guard_name' => 'web']);

        $verified = User::factory()->create([
            'first_name' => 'Verified',
            'last_name' => 'Doctor',
            'email' => 'verified.doctor@example.test',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $verified->assignRole($role);

        $pending = User::factory()->create([
            'first_name' => 'Pending',
            'last_name' => 'Doctor',
            'email' => 'pending.doctor@example.test',
            'email_verified_at' => null,
            'is_active' => true,
        ]);
        $pending->assignRole($role);

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'email_status' => 'verified',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('verified.doctor@example.test')
            ->assertDontSee('pending.doctor@example.test');

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'email_status' => 'pending',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('pending.doctor@example.test')
            ->assertDontSee('verified.doctor@example.test');

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'search' => 'doctor',
                'role' => $role->id,
                'status' => '1',
                'email_status' => 'pending',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('pending.doctor@example.test')
            ->assertDontSee('verified.doctor@example.test');
    }

    public function test_email_status_filter_is_preserved_by_pagination(): void
    {
        $manager = $this->createUserManager();

        for ($i = 1; $i <= 16; $i++) {
            User::factory()->create([
                'first_name' => 'Pending',
                'last_name' => "Filter {$i}",
                'email' => "pending.filter{$i}@example.test",
                'email_verified_at' => null,
                'is_active' => true,
            ]);
        }

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'email_status' => 'pending',
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('email_status=pending', false)
            ->assertSee('Showing 1–15 of 16');

        $this->actingAs($manager)
            ->get($this->roleRoute('role.users.index', 'user-manager', [
                'email_status' => 'pending',
                'page' => 2,
            ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('email_status=pending', false)
            ->assertSee('Showing 16–16 of 16');
    }
}
