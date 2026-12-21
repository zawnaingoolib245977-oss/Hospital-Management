<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_patient_profile_opens_the_profile_page(): void
    {
        $patientRole = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($patientRole);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('My profile')
            ->assertSee(route('profile.edit'), false)
            ->assertSee('profile-nav-pill', false)
            ->assertSee('Booking Appointment')
            ->assertSee('Overview')
            ->assertSee('My Profile')
            ->assertDontSee('profilePanelOpen');

        $this->actingAs($user)
            ->get(route('profile.edit', ['tab' => 'booking']))
            ->assertOk()
            ->assertSee("activeTab: 'booking'", false);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_hospital_admin_and_staff_can_update_their_own_profile_information(): void
    {
        foreach ([
            'Hospital Admin',
            'Nurse',
        ] as $index => $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create([
                'email' => "profile-{$index}@example.test",
            ]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->patch(route('role.profile.update', [
                    'roleSlug' => AdminDashboardAccess::slugFor($role),
                ]), [
                    'name' => "Updated {$roleName}",
                    'email' => $user->email,
                ])
                ->assertRedirect(route('role.profile', [
                    'roleSlug' => AdminDashboardAccess::slugFor($role),
                ]))
                ->assertSessionHasNoErrors();

            $this->assertSame("Updated {$roleName}", $user->fresh()->name);
        }
    }

    public function test_staff_can_change_their_own_email_but_cannot_change_their_assigned_role(): void
    {
        $nurseRole = Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']);
        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $user = User::factory()->create([
            'email' => 'staff-profile-old@example.test',
            'email_verified_at' => now(),
        ]);
        $user->assignRole($nurseRole);

        $this->actingAs($user)
            ->patch(route('role.profile.update', [
                'roleSlug' => AdminDashboardAccess::slugFor($nurseRole),
            ]), [
                'name' => 'Updated Staff Name',
                'email' => 'staff-profile-new@example.test',
                'roles' => [$doctorRole->id],
            ])
            ->assertRedirect(route('role.profile', [
                'roleSlug' => AdminDashboardAccess::slugFor($nurseRole),
            ]))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Updated Staff Name', $user->name);
        $this->assertSame('staff-profile-new@example.test', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue($user->hasExactRoles([$nurseRole->name]));
    }

    public function test_staff_profile_rejects_an_email_already_used_by_another_account(): void
    {
        $nurseRole = Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']);
        $user = User::factory()->create(['email' => 'staff-unique-owner@example.test']);
        $user->assignRole($nurseRole);
        User::factory()->create(['email' => 'staff-unique-taken@example.test']);

        $this->actingAs($user)
            ->patch(route('role.profile.update', [
                'roleSlug' => AdminDashboardAccess::slugFor($nurseRole),
            ]), [
                'name' => 'Staff Name',
                'email' => 'staff-unique-taken@example.test',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('staff-unique-owner@example.test', $user->fresh()->email);
    }

    public function test_doctor_pharmacist_and_receptionist_profiles_share_read_only_staff_design(): void
    {
        foreach (['Doctor', 'Pharmacist', 'Receptionist'] as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create(['name' => "{$roleName} Profile User"]);
            $user->assignRole($role);
            $url = route('role.profile', ['roleSlug' => AdminDashboardAccess::slugFor($role)]);

            $response = $this->actingAs($user)
                ->get($url.'?tab=overview')
                ->assertOk()
                ->assertSee("activeTab: 'profile'", false)
                ->assertSee("{$roleName} Profile User")
                ->assertDontSee('Booking Appointment')
                ->assertDontSee('Medical Records')
                ->assertDontSee('Overview');

            $response
                ->assertSee('Personal Information and Address')
                ->assertSee('This information is read only and managed by Hospital Administration.')
                ->assertDontSee('name="name"', false)
                ->assertDontSee('Profile Information');

            $this->actingAs($user)
                ->patch($url, ['name' => "Updated {$roleName}", 'email' => $user->email])
                ->assertForbidden();
            $this->assertSame("{$roleName} Profile User", $user->fresh()->name);
        }
    }

    public function test_doctor_sees_only_their_assigned_department_as_read_only_profile_information(): void
    {
        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $doctor = User::factory()->create(['name' => 'Doctor Department Owner']);
        $doctor->assignRole($doctorRole);
        $department = Department::create(['department_code' => 'DEP-OWN', 'name' => 'Own Department']);
        $otherDepartment = Department::create(['department_code' => 'DEP-OTHER', 'name' => 'Other Doctor Department']);
        $staff = Staff::create([
            'user_id' => $doctor->id,
            'full_name' => $doctor->name,
            'employee_code' => 'EMP-'.str()->upper(str()->random(8)),
            'department_id' => $department->id,
        ]);
        DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.str()->upper(str()->random(8)),
        ]);

        $profileUrl = route('role.profile', ['roleSlug' => AdminDashboardAccess::slugFor($doctorRole)]);
        $this->actingAs($doctor)
            ->get($profileUrl)
            ->assertOk()
            ->assertSee('Department')
            ->assertSee('Own Department')
            ->assertDontSee('Other Doctor Department')
            ->assertSee('Managed by Hospital Administration');

        $this->actingAs($doctor)
            ->patch($profileUrl, [
                'name' => $doctor->name,
                'email' => $doctor->email,
                'department_id' => $otherDepartment->id,
            ])
            ->assertForbidden();

        $this->assertSame($department->id, $staff->fresh()->department_id);
    }

    public function test_accountant_personal_information_and_address_are_read_only(): void
    {
        $role = Role::firstOrCreate(['name' => 'Accountant', 'guard_name' => 'web']);
        $user = User::factory()->create(['name' => 'Accountant Profile']);
        $user->assignRole($role);
        $profileUrl = route('role.profile', ['roleSlug' => AdminDashboardAccess::slugFor($role)]);

        $this->actingAs($user)
            ->get($profileUrl.'?tab=overview')
            ->assertOk()
            ->assertSee("activeTab: 'profile'", false)
            ->assertSee('Personal Information and Address')
            ->assertSee('This information is read only and managed by Hospital Administration.')
            ->assertSee('Accountant Profile')
            ->assertSee('No staff address has been added.')
            ->assertDontSee('Profile Information')
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="address_line_1"', false)
            ->assertDontSee('Booking Appointment')
            ->assertDontSee('Medical Records')
            ->assertDontSee('Overview')
            ->assertDontSee('My addresses');

        $this->actingAs($user)
            ->patch($profileUrl, ['name' => 'Updated Accountant', 'email' => $user->email])
            ->assertForbidden();
        $this->assertSame('Accountant Profile', $user->fresh()->name);

        $this->actingAs($user)
            ->patch(route('role.profile.staff-address.update', ['roleSlug' => AdminDashboardAccess::slugFor($role)]))
            ->assertForbidden();
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_patient_cannot_delete_their_own_account(): void
    {
        $patientRole = Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($patientRole);
        $patient = Patient::create([
            'user_id' => $user->id,
            'patient_code' => 'PT-SELF-DELETE',
            'full_name' => 'Patient Self Delete',
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Delete Account')
            ->assertDontSee('confirm-user-deletion');

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'password',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('patients', ['id' => $patient->id, 'user_id' => $user->id]);
        $this->assertNotNull($user->fresh());
    }

    public function test_hospital_staff_roles_cannot_delete_their_own_accounts(): void
    {
        $staffRoles = [
            'Hospital Admin',
            'Doctor',
            'Nurse',
            'Receptionist',
            'Accountant',
            'Pharmacist',
        ];

        foreach ($staffRoles as $roleName) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create();
            $user->syncRoles([$role]);

            $profileUrl = route('role.profile', ['roleSlug' => AdminDashboardAccess::slugFor($role)]);

            $this->actingAs($user)
                ->get($profileUrl)
                ->assertOk()
                ->assertDontSee('Delete Account')
                ->assertDontSee('confirm-user-deletion');

            $this->actingAs($user)
                ->from($profileUrl)
                ->delete(route('role.profile.destroy', ['roleSlug' => AdminDashboardAccess::slugFor($role)]), [
                    'password' => 'password',
                ])
                ->assertForbidden();

            $this->assertDatabaseHas('users', ['id' => $user->id]);
            $this->assertNotNull($user->fresh());
        }
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_image_can_be_uploaded_replaced_and_removed(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.image.update'), [
                'image' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-image-updated');

        $firstPath = $user->fresh()->profileImage()->url;
        Storage::disk('private')->assertExists($firstPath);
        $this->get(route('profile.image', $user))->assertOk();
        $this->get(route('profile.image', $otherUser))->assertForbidden();

        $this->post(route('profile.image.update'), [
            'image' => UploadedFile::fake()->image('replacement.jpg', 300, 300),
        ])->assertRedirect(route('profile.edit'));

        $replacementPath = $user->fresh()->profileImage()->url;
        $this->assertNotSame($firstPath, $replacementPath);
        Storage::disk('private')->assertMissing($firstPath);
        Storage::disk('private')->assertExists($replacementPath);

        $this->actingAs($user)
            ->delete(route('profile.image.delete'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-image-removed');

        $this->assertNull($user->fresh()->profileImage());
        Storage::disk('private')->assertMissing($replacementPath);
    }

    public function test_profile_photo_changes_require_preview_confirmation_and_removal_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Preview of selected profile photo')
            ->assertSee('Confirm and upload')
            ->assertSee('Cancel')
            ->assertSee('confirm-profile-photo-removal')
            ->assertSee('Confirm removal')
            ->assertSee('URL.createObjectURL', false)
            ->assertDontSee('$el.closest(\'form\').submit()', false);
    }

    public function test_profile_image_upload_rejects_files_over_the_product_limit(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.image.update'), [
                'image' => UploadedFile::fake()->image('oversized.jpg')->size(2049),
            ])
            ->assertSessionHasErrors('image');

        $this->assertNull($user->fresh()->profileImage());
    }

    public function test_regular_users_cannot_edit_another_users_administrative_record(): void
    {
        $actor = User::factory()->create();
        $otherUser = User::factory()->create();
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->actingAs($actor)
            ->get($this->roleRoute('role.users.edit', 'super-admin', ['user' => $otherUser]))
            ->assertForbidden();

        $this->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $otherUser]), [
            'name' => 'Changed Without Access',
            'email' => $otherUser->email,
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'first_name' => $otherUser->first_name,
            'last_name' => $otherUser->last_name,
        ]);
    }

    public function test_profile_update_ignores_attempts_to_change_roles_permissions_or_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageUsers);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Updated Profile',
                'email' => $user->email,
                'user_id' => $otherUser->id,
                'roles' => [$adminRole->id],
                'permissions' => [$manageUsers->id],
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated Profile', $user->fresh()->name);
        $this->assertFalse($user->fresh()->hasRole($adminRole));
        $this->assertFalse($user->fresh()->hasPermissionTo($manageUsers));
        $this->assertNotSame('Updated Profile', $otherUser->fresh()->name);
    }
}
