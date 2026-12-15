<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserStaffLinkingTest extends TestCase
{
    use RefreshDatabase;

    private Role $hospitalAdminRole;
    private User $hospitalAdmin;
    private Role $nurseRole;
    private Role $doctorRole;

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
        $this->doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);

        foreach (['Receptionist', 'Accountant', 'Pharmacist'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }
    }

    public function test_create_form_lists_only_unlinked_staff_matching_the_role(): void
    {
        $unlinkedNurse = Staff::create([
            'full_name' => 'Unlinked Nurse',
            'employee_code' => 'EMP-LINK-NURSE-1',
            'role_id' => $this->nurseRole->id,
        ]);

        $linkedNurse = Staff::create([
            'user_id' => User::factory()->create()->id,
            'full_name' => 'Linked Nurse',
            'employee_code' => 'EMP-LINK-NURSE-2',
            'role_id' => $this->nurseRole->id,
        ]);

        $unlinkedDoctor = Staff::create([
            'full_name' => 'Unlinked Doctor',
            'employee_code' => 'EMP-LINK-DOCTOR-1',
            'role_id' => $this->doctorRole->id,
        ]);

        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.users.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertViewHas('unlinkedStaffByRole', function (array $grouped) use ($unlinkedNurse, $linkedNurse, $unlinkedDoctor) {
                $nurseIds = collect($grouped[(string) $unlinkedNurse->role_id] ?? [])->pluck('id')->all();
                $doctorIds = collect($grouped[(string) $unlinkedDoctor->role_id] ?? [])->pluck('id')->all();

                return in_array($unlinkedNurse->id, $nurseIds, true)
                    && ! in_array($linkedNurse->id, $nurseIds, true)
                    && in_array($unlinkedDoctor->id, $doctorIds, true);
            });
    }

    public function test_hospital_staff_creation_links_staff_in_transaction_and_hospital_admin_needs_no_staff(): void
    {
        $staff = Staff::create([
            'full_name' => 'Linked Nurse',
            'employee_code' => 'EMP-LINK-NURSE-3',
            'role_id' => $this->nurseRole->id,
        ]);

        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $roleSlug]), [
                'full_name' => 'Linked Nurse',
                'email' => 'linked-nurse@example.test',
                'role_id' => $this->nurseRole->id,
                'staff_id' => $staff->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('temporary_password');

        $created = User::query()->where('email', 'linked-nurse@example.test')->firstOrFail();

        $this->assertTrue($created->hasRole($this->nurseRole));
        $this->assertTrue($created->must_change_password);
        $this->assertTrue($created->is_active);
        $this->assertSame($created->id, $staff->fresh()->user_id);

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $roleSlug]), [
                'full_name' => 'Hospital Administrator Two',
                'email' => 'hospital-admin-two@example.test',
                'role_id' => $this->hospitalAdminRole->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse(User::query()->where('email', 'hospital-admin-two@example.test')->firstOrFail()->must_change_password);
    }

    public function test_staff_role_mismatch_and_duplicate_link_are_rejected(): void
    {
        $nurse = Staff::create([
            'full_name' => 'Mismatch Nurse',
            'employee_code' => 'EMP-LINK-NURSE-4',
            'role_id' => $this->nurseRole->id,
        ]);

        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $roleSlug]), [
                'full_name' => 'Wrong Doctor',
                'email' => 'wrong-doctor@example.test',
                'role_id' => $this->doctorRole->id,
                'staff_id' => $nurse->id,
            ])
            ->assertSessionHasErrors('staff_id');

        $this->assertDatabaseMissing('users', ['email' => 'wrong-doctor@example.test']);

        $payload = [
            'full_name' => 'First Nurse Link',
            'email' => 'first-nurse-link@example.test',
            'role_id' => $this->nurseRole->id,
            'staff_id' => $nurse->id,
        ];

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $roleSlug]), $payload)
            ->assertSessionHasNoErrors();

        $duplicatePayload = $payload;
        $duplicatePayload['email'] = 'duplicate-nurse-link@example.test';
        $duplicatePayload['full_name'] = 'Duplicate Nurse Link';

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $roleSlug]), $duplicatePayload)
            ->assertSessionHasErrors('staff_id');

        $this->assertDatabaseMissing('users', ['email' => 'duplicate-nurse-link@example.test']);
        $this->assertSame(1, Staff::query()->where('user_id', '!=', null)->whereKey($nurse->id)->count());
    }

    public function test_unlinked_doctor_staff_is_visible_and_legacy_doctor_role_is_normalized(): void
    {
        $legacyDoctor = Staff::create([
            'full_name' => 'Legacy Doctor',
            'employee_code' => 'EMP-LEGACY-DOCTOR-LINK',
            'role_id' => null,
        ]);

        DoctorProfile::create([
            'staff_id' => $legacyDoctor->id,
            'license_number' => 'LIC-LEGACY-DOCTOR-LINK',
            'consultation_fee' => 100,
        ]);

        $correctDoctor = Staff::create([
            'full_name' => 'Current Doctor',
            'employee_code' => 'EMP-CURRENT-DOCTOR-LINK',
            'role_id' => $this->doctorRole->id,
        ]);

        $roleSlug = AdminDashboardAccess::slugFor($this->hospitalAdminRole);

        $this->actingAs($this->hospitalAdmin)
            ->get(route('role.users.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertViewHas('unlinkedStaffByRole', function (array $grouped) use ($legacyDoctor, $correctDoctor) {
                $doctorIds = collect($grouped[(string) $this->doctorRole->id] ?? [])
                    ->pluck('id')
                    ->all();

                return in_array($legacyDoctor->id, $doctorIds, true)
                    && in_array($correctDoctor->id, $doctorIds, true);
            });

        $this->actingAs($this->hospitalAdmin)
            ->post(route('role.users.store', ['roleSlug' => $roleSlug]), [
                'full_name' => 'Legacy Doctor Account',
                'email' => 'legacy-doctor-link@example.test',
                'role_id' => $this->doctorRole->id,
                'staff_id' => $legacyDoctor->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $legacyDoctor->refresh();
        $this->assertSame($this->doctorRole->id, $legacyDoctor->role_id);
        $this->assertNotNull($legacyDoctor->user_id);
    }
}
