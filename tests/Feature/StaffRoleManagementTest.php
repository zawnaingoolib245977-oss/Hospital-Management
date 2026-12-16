<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Country;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
                'department_id' => $this->department->id,
                'role_id' => $this->nurseRole->id,
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $staff = Staff::query()->where('full_name', 'Unlinked Nurse')->firstOrFail();
        $this->assertNull($staff->user_id);
        $this->assertSame($this->nurseRole->id, $staff->role_id);
        $this->assertSame('Nurse', $staff->position);
        $this->assertSame('EMP-0001', $staff->employee_code);
    }

    public function test_staff_creation_accepts_optional_staff_linked_address(): void
    {
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $this->actingAs($this->hospitalAdmin)->post(
            route('role.staff.store', ['roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole)]),
            [
                'full_name' => 'Address Nurse',
                'role_id' => $this->nurseRole->id,
                'address_line_1' => '8 Staff Road',
                'address_line_2' => 'Floor 3',
                'country_id' => $country->id,
            ]
        )->assertRedirect()->assertSessionHasNoErrors();

        $staff = Staff::query()->where('full_name', 'Address Nurse')->firstOrFail();
        $this->assertNotNull($staff->residential_address_id);
        $this->assertSame('8 Staff Road', $staff->residentialAddress->address_line_1);
        $this->assertSame($country->id, $staff->residentialAddress->country_id);
        $this->assertSame(Staff::class, $staff->residentialAddress->addressable_type);
        $this->assertSame($staff->id, $staff->residentialAddress->addressable_id);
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

    public function test_hospital_admin_can_update_permitted_staff_fields_without_changing_role_or_account_link(): void
    {
        $user = User::factory()->create();
        $user->assignRole($this->doctorRole);
        $permission = Permission::firstOrCreate(['name' => 'doctor.extra-access', 'guard_name' => 'web']);
        $this->doctorRole->givePermissionTo($permission);

        $newDepartment = Department::create([
            'department_code' => 'DEP-STAFF-EDIT',
            'name' => 'Staff Edit Department',
            'status_option_id' => $this->activeStatus->id,
        ]);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);

        $staff = Staff::create([
            'user_id' => $user->id,
            'role_id' => $this->doctorRole->id,
            'full_name' => 'Original Staff Name',
            'employee_code' => 'EMP-LINKED-SYNC',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.staff.edit', [
                'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
                'staff' => $staff->id,
            ]))
            ->assertOk()
            ->assertSee('name="full_name"', false)
            ->assertSee('name="department_id"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="address_line_1"', false)
            ->assertSee('name="employment_status_option_id"', false)
            ->assertSee('EMP-LINKED-SYNC')
            ->assertSee('Login email')
            ->assertDontSee('name="role_id"', false)
            ->assertDontSee('name="employee_code"', false)
            ->assertDontSee('name="user_id"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('type="file"', false);

        $response = $this->actingAs($this->hospitalAdmin)->put(
            route('role.staff.update', [
                'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
                'staff' => $staff->id,
            ]),
            [
                'full_name' => 'Updated Staff Name',
                'department_id' => $newDepartment->id,
                'phone' => '09123456789',
                'address_line_1' => '100 Hospital Road',
                'address_line_2' => 'Floor 2',
                'country_id' => $country->id,
                'employment_status_option_id' => $this->inactiveStatus->id,
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('Updated Staff Name', $staff->full_name);
        $this->assertSame($newDepartment->id, $staff->department_id);
        $this->assertSame('09123456789', $staff->phone);
        $this->assertSame($this->inactiveStatus->id, $staff->employment_status_option_id);
        $this->assertSame('100 Hospital Road', $staff->residentialAddress->address_line_1);
        $this->assertSame($country->id, $staff->residentialAddress->country_id);
        $this->assertSame('EMP-LINKED-SYNC', $staff->employee_code);
        $this->assertSame($user->id, $staff->user_id);
        $this->assertSame('Updated Staff Name', $user->fresh()->name);
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasExactRoles([$this->doctorRole->name]));
        $this->assertTrue($user->fresh()->hasPermissionTo($permission));
    }

    public function test_department_is_required_on_staff_edit(): void
    {
        $staff = Staff::create([
            'full_name' => 'Department Required',
            'employee_code' => 'EMP-DEPARTMENT-REQUIRED',
            'role_id' => $this->nurseRole->id,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->hospitalAdmin)->put(route('role.staff.update', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
            'staff' => $staff->id,
        ]), [
            'full_name' => 'Changed Name',
            'phone' => null,
            'employment_status_option_id' => $this->activeStatus->id,
        ])->assertSessionHasErrors('department_id');

        $this->assertSame($this->department->id, $staff->fresh()->department_id);
    }

    public function test_staff_edit_rejects_role_code_user_email_and_photo_changes(): void
    {
        $user = User::factory()->create(['email' => 'linked-edit-user@example.test']);
        $user->assignRole($this->doctorRole);
        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => 'Read Only Details',
            'employee_code' => 'EMP-READONLY-EDIT',
            'role_id' => $this->doctorRole->id,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($this->hospitalAdmin)->put(route('role.staff.update', [
            'roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole),
            'staff' => $staff->id,
        ]), [
            'full_name' => 'Attempted Change',
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
            'role_id' => $this->nurseRole->id,
            'employee_code' => 'EMP-CHANGED',
            'user_id' => User::factory()->create()->id,
            'email' => 'changed@example.test',
            'image' => UploadedFile::fake()->image('profile.png'),
        ])->assertSessionHasErrors(['role_id', 'employee_code', 'user_id', 'email', 'image']);

        $staff->refresh();
        $this->assertSame('Read Only Details', $staff->full_name);
        $this->assertSame('EMP-READONLY-EDIT', $staff->employee_code);
        $this->assertSame($user->id, $staff->user_id);
        $this->assertSame($this->doctorRole->id, $staff->role_id);
        $this->assertSame('linked-edit-user@example.test', $user->fresh()->email);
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
            ->assertDontSee('name="employee_code"', false)
            ->assertSee('Generated automatically when the Staff record is created.')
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

    public function test_existing_codes_are_preserved_and_inactive_codes_are_not_reused(): void
    {
        $existing = Staff::create([
            'full_name' => 'Inactive Legacy Nurse',
            'employee_code' => 'EMP-0001',
            'role_id' => $this->nurseRole->id,
        ]);
        $this->inactiveStatus->refresh();
        $existing->update(['employment_status_option_id' => $this->inactiveStatus->id]);

        $newStaff = app(\App\Services\Staffs::class)->create([
            'full_name' => 'Next Nurse',
            'employee_code' => 'EMP-0001',
            'role_id' => $this->nurseRole->id,
        ]);

        $this->assertSame('EMP-0001', $existing->fresh()->employee_code);
        $this->assertSame('EMP-0002', $newStaff->employee_code);

        $existing->update(['employee_code' => 'EMP-9000']);
        $this->assertSame('EMP-0001', $existing->fresh()->employee_code);
        $this->assertSame(2, Staff::query()->whereIn('employee_code', ['EMP-0001', 'EMP-0002'])->count());
    }

    public function test_employee_code_number_expands_after_four_digits(): void
    {
        \Illuminate\Support\Facades\DB::table('staff_employee_code_sequences')
            ->where('id', 1)
            ->update(['next_number' => 10000]);

        $staff = app(\App\Services\Staffs::class)->create([
            'full_name' => 'Expanded Sequence Nurse',
            'role_id' => $this->nurseRole->id,
        ]);

        $this->assertSame('EMP-10000', $staff->employee_code);
        $this->assertSame(9, strlen($staff->employee_code));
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

    public function test_staff_details_page_displays_staff_information_for_authorized_user(): void
    {
        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);

        $linkedUser = User::factory()->create([
            'name' => 'Linked Nurse User',
            'email' => 'linked.nurse@example.com',
        ]);
        $linkedUser->assignRole($this->nurseRole);

        $staff = Staff::create([
            'user_id' => $linkedUser->id,
            'role_id' => $this->nurseRole->id,
            'full_name' => 'Nurse View Detail',
            'employee_code' => 'EMP-VIEW-DETAIL',
            'department_id' => $this->department->id,
            'phone' => '09111222333',
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $address = new \App\Models\Address([
            'address_line_1' => '12 Clinic Road',
            'address_line_2' => 'Ward 5',
            'country_id' => $country->id,
        ]);
        $address->addressable_type = Staff::class;
        $address->addressable_id = $staff->id;
        $address->save();
        $staff->forceFill(['residential_address_id' => $address->id])->save();

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.staff.show', ['roleSlug' => $roleSlug, 'staff' => $staff->id]))
            ->assertOk()
            ->assertSee('Staff Details')
            ->assertSee('Nurse View Detail')
            ->assertSee('EMP-VIEW-DETAIL')
            ->assertSee('Nurse')
            ->assertSee('09111222333')
            ->assertSee('12 Clinic Road')
            ->assertSee('Myanmar')
            ->assertSee('Active')
            ->assertSee('Linked Nurse User')
            ->assertSee('linked.nurse@example.com');
    }

    public function test_staff_details_page_is_forbidden_for_unauthorized_user_and_missing_staff_returns_404(): void
    {
        $viewOnlyRole = Role::firstOrCreate(['name' => 'Staff Viewer No Access', 'guard_name' => 'web']);
        $viewer = User::factory()->create();
        $viewer->assignRole($viewOnlyRole);
        $viewerSlug = AdminDashboardAccess::slugFor($viewOnlyRole);

        $staff = Staff::create([
            'full_name' => 'Hidden Staff',
            'employee_code' => 'EMP-HIDDEN-VIEW',
            'role_id' => $this->nurseRole->id,
            'department_id' => $this->department->id,
            'employment_status_option_id' => $this->activeStatus->id,
        ]);

        $this->actingAs($viewer)
            ->get(route('role.staff.show', ['roleSlug' => $viewerSlug, 'staff' => $staff->id]))
            ->assertForbidden();

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.staff.show', ['roleSlug' => AdminDashboardAccess::slugFor($this->hospitalAdminRole), 'staff' => 999999]))
            ->assertNotFound();
    }
}
