<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Address;
use App\Models\Country;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorProfileEditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Department $department;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate([
            'name' => 'Hospital Admin',
            'guard_name' => 'web',
        ]);

        Role::firstOrCreate([
            'name' => 'Doctor',
            'guard_name' => 'web',
        ]);

        $permission = Permission::firstOrCreate([
            'name' => 'doctors.manage',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);

        $this->department = Department::create([
            'department_code' => 'DEP-CARD',
            'name' => 'Cardiology',
        ]);
    }

    public function test_clicking_edit_button_opens_correct_doctor_record_in_edit_form(): void
    {
        $firstDoctor = $this->createDoctor([
            'full_name' => 'Dr. First Doctor',
            'employee_code' => 'DOC-101',
            'license_number' => 'LIC-101',
            'specialization' => 'Neurology',
            'qualification' => 'MBBS',
            'consultation_fee' => 150,
        ]);

        $targetDoctor = $this->createDoctor([
            'full_name' => 'Dr. Target Doctor',
            'employee_code' => 'DOC-202',
            'license_number' => 'LIC-202',
            'specialization' => 'Cardiology',
            'qualification' => 'MBBS, MD',
            'consultation_fee' => 250,
            'phone' => '0999888777',
        ]);

        $editUrl = $this->roleRoute('role.doctors.edit', 'hospital-admin', [
            'doctor' => $targetDoctor->id,
        ]);
        $updateUrl = $this->roleRoute('role.doctors.update', 'hospital-admin', [
            'doctor' => $targetDoctor->id,
        ]);

        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertOk()
            ->assertSee($this->department->name)
            ->assertSee($editUrl, false);

        $this->actingAs($this->admin)
            ->get($editUrl)
            ->assertOk()
            ->assertViewIs('doctors.edit')
            ->assertViewHas('doctor', fn (DoctorProfile $doctor) => $doctor->is($targetDoctor))
            ->assertSee($updateUrl, false)
            ->assertSee('Dr. Target Doctor')
            ->assertSee('DOC-202')
            ->assertDontSee('name="employee_code"', false)
            ->assertSee('LIC-202')
            ->assertSee('Cardiology')
            ->assertSee('MBBS, MD')
            ->assertDontSee('Dr. First Doctor')
            ->assertDontSee('LIC-101');

        $this->assertNotSame($firstDoctor->id, $targetDoctor->id);
    }

    public function test_clicking_view_button_opens_correct_doctor_record_in_details_page(): void
    {
        $firstDoctor = $this->createDoctor([
            'full_name' => 'Dr. First Doctor',
            'employee_code' => 'DOC-101',
            'license_number' => 'LIC-101',
            'specialization' => 'Neurology',
            'qualification' => 'MBBS',
            'consultation_fee' => 150,
        ]);

        $targetDoctor = $this->createDoctor([
            'full_name' => 'Dr. Target Doctor',
            'employee_code' => 'DOC-202',
            'license_number' => 'LIC-202',
            'specialization' => 'Cardiology',
            'qualification' => 'MBBS, MD',
            'consultation_fee' => 250,
            'phone' => '0999888777',
        ]);

        $showUrl = $this->roleRoute('role.doctors.show', 'hospital-admin', [
            'doctor' => $targetDoctor->id,
        ]);
        $editUrl = $this->roleRoute('role.doctors.edit', 'hospital-admin', [
            'doctor' => $targetDoctor->id,
        ]);

        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertOk()
            ->assertSee($showUrl, false);

        $this->actingAs($this->admin)
            ->get($showUrl)
            ->assertOk()
            ->assertViewIs('doctors.show')
            ->assertViewHas('doctor', fn (DoctorProfile $doctor) => $doctor->is($targetDoctor))
            ->assertSee($editUrl, false)
            ->assertSee('Dr. Target Doctor')
            ->assertSee('LIC-202')
            ->assertSee('Cardiology')
            ->assertSee('MBBS, MD')
            ->assertSee('Not provided')
            ->assertDontSee('Dr. First Doctor')
            ->assertDontSee('LIC-101');

        $this->assertNotSame($firstDoctor->id, $targetDoctor->id);
    }

    public function test_view_page_returns_404_for_missing_doctor(): void
    {
        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.show', 'hospital-admin', ['doctor' => 999999]))
            ->assertNotFound();
    }

    public function test_unauthorized_user_cannot_access_doctor_view_page(): void
    {
        $doctor = $this->createDoctor([
            'full_name' => 'Dr. Protected',
            'employee_code' => 'DOC-303',
            'license_number' => 'LIC-303',
        ]);

        $role = Role::firstOrCreate([
            'name' => 'Receptionist',
            'guard_name' => 'web',
        ]);
        $unauthorized = User::factory()->create();
        $unauthorized->assignRole($role);

        $this->actingAs($unauthorized)
            ->get($this->roleRoute('role.doctors.show', 'receptionist', ['doctor' => $doctor->id]))
            ->assertForbidden();
    }

    public function test_edit_page_returns_404_for_missing_doctor(): void
    {
        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.edit', 'hospital-admin', ['doctor' => 999999]))
            ->assertNotFound();
    }

    public function test_unauthorized_user_cannot_access_doctor_edit_page(): void
    {
        $doctor = $this->createDoctor([
            'full_name' => 'Dr. Protected',
            'employee_code' => 'DOC-303',
            'license_number' => 'LIC-303',
        ]);

        $role = Role::firstOrCreate([
            'name' => 'Receptionist',
            'guard_name' => 'web',
        ]);
        $unauthorized = User::factory()->create();
        $unauthorized->assignRole($role);

        $this->actingAs($unauthorized)
            ->get($this->roleRoute('role.doctors.edit', 'receptionist', ['doctor' => $doctor->id]))
            ->assertForbidden();
    }

    public function test_doctor_can_be_updated_from_edit_workflow(): void
    {
        $updatedDepartment = Department::create([
            'department_code' => 'DEP-PEDS',
            'name' => 'Pediatrics Department',
        ]);
        $doctor = $this->createDoctor([
            'full_name' => 'Dr. Before Update',
            'employee_code' => 'DOC-404',
            'license_number' => 'LIC-404',
            'specialization' => 'General',
            'consultation_fee' => 100,
        ]);

        $this->actingAs($this->admin)
            ->put($this->roleRoute('role.doctors.update', 'hospital-admin', ['doctor' => $doctor->id]), [
                'full_name' => 'Dr. After Update',
                'employee_code' => 'DOC-404-UPDATED',
                'department_id' => $updatedDepartment->id,
                'license_number' => 'LIC-404-UPDATED',
                'specialization' => 'Pediatrics',
                'qualification' => 'MBBS, DCH',
                'consultation_fee' => 175.50,
            ])
            ->assertRedirect($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertSessionHasNoErrors();

        $doctor->refresh()->load('staff');

        $this->assertSame('Dr. After Update', $doctor->staff->full_name);
        $this->assertSame($updatedDepartment->id, $doctor->staff->department_id);
        $this->assertSame('DOC-404', $doctor->staff->employee_code);
        $this->assertSame('LIC-404-UPDATED', $doctor->license_number);
        $this->assertSame('Pediatrics', $doctor->specialization);
        $this->assertSame('MBBS, DCH', $doctor->qualification);
        $this->assertSame('175.50', $doctor->consultation_fee);
    }

    public function test_doctor_edit_updates_the_shared_staff_address_and_preserves_address_history(): void
    {
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $doctor = $this->createDoctor([
            'full_name' => 'Dr Address Update',
            'employee_code' => 'DOC-ADDRESS-UPDATE',
            'license_number' => 'LIC-ADDRESS-UPDATE',
        ]);
        $staff = $doctor->staff;
        $oldAddress = app(\App\Services\Staffs::class)->createResidentialAddress($staff, [
            'address_line_1' => 'Old Doctor Road',
            'address_line_2' => 'Unit 1',
            'country_id' => $country->id,
        ]);
        $editUrl = $this->roleRoute('role.doctors.edit', 'hospital-admin', ['doctor' => $doctor->id]);

        $this->actingAs($this->admin)
            ->get($editUrl)
            ->assertOk()
            ->assertSee('name="address_line_1"', false)
            ->assertSee('value="Old Doctor Road"', false)
            ->assertSee('value="'.$country->id.'"', false);

        $payload = [
            'full_name' => 'Dr Address Update',
            'employee_code' => 'DOC-ADDRESS-UPDATE',
            'department_id' => $this->department->id,
            'license_number' => 'LIC-ADDRESS-UPDATE',
            'consultation_fee' => 100,
            'address_line_1' => 'New Doctor Avenue',
            'address_line_2' => 'Suite 8',
            'country_id' => $country->id,
        ];

        $this->actingAs($this->admin)
            ->put($this->roleRoute('role.doctors.update', 'hospital-admin', ['doctor' => $doctor->id]), $payload)
            ->assertRedirect($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertSessionHasNoErrors();

        $staff->refresh()->load('residentialAddress.country');
        $this->assertNotSame($oldAddress->id, $staff->residential_address_id);
        $this->assertSame('New Doctor Avenue', $staff->residentialAddress->address_line_1);
        $this->assertSame($country->id, $staff->residentialAddress->country_id);
        $this->assertDatabaseHas('addresses', ['id' => $oldAddress->id, 'address_line_1' => 'Old Doctor Road']);
        $this->assertSame(2, Address::query()->where('addressable_type', Staff::class)->where('addressable_id', $staff->id)->count());

        $this->actingAs($this->admin)
            ->put($this->roleRoute('role.doctors.update', 'hospital-admin', ['doctor' => $doctor->id]), $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Address::query()->where('addressable_type', Staff::class)->where('addressable_id', $staff->id)->count());

        $adminRole = Role::query()->where('name', 'Hospital Admin')->firstOrFail();
        $adminRole->givePermissionTo([
            Permission::firstOrCreate(['name' => 'staff.view', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'staff.update', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'staff.manage-status', 'guard_name' => 'web']),
        ]);
        $statusCategory = MasterDataCategory::firstOrCreate([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $activeStatus = MasterDataItem::firstOrCreate([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
        ], [
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->put($this->roleRoute('role.staff.update', 'hospital-admin', ['staff' => $staff->id]), [
                'full_name' => $staff->full_name,
                'department_id' => $this->department->id,
                'employment_status_option_id' => $activeStatus->id,
                'address_line_1' => 'Changed in Staff Management',
                'address_line_2' => 'Floor 2',
                'country_id' => $country->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame('Changed in Staff Management', $staff->residentialAddress->address_line_1);
        $this->assertSame(3, Address::query()->where('addressable_type', Staff::class)->where('addressable_id', $staff->id)->count());

        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.show', 'hospital-admin', ['doctor' => $doctor->id]))
            ->assertOk()
            ->assertSee('Changed in Staff Management');

        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.staff.show', 'hospital-admin', ['staff' => $staff->id]))
            ->assertOk()
            ->assertSee('Changed in Staff Management');
    }

    public function test_doctor_creation_accepts_optional_staff_linked_address(): void
    {
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.create', 'hospital-admin'))
            ->assertOk()
            ->assertSee('name="address_line_1"', false)
            ->assertDontSee('name="employee_code"', false)
            ->assertSee('Generated automatically when the Doctor record is created.')
            ->assertSee('value="'.$country->id.'"', false);

        $this->actingAs($this->admin)
            ->post($this->roleRoute('role.doctors.store', 'hospital-admin'), [
                'full_name' => 'Dr Address',
                'license_number' => 'LIC-ADDRESS',
                'consultation_fee' => 150,
                'address_line_1' => '22 Doctor Lane',
                'address_line_2' => 'Suite 4',
                'country_id' => $country->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $staff = Staff::query()->where('full_name', 'Dr Address')->firstOrFail();
        $this->assertNotNull($staff->residential_address_id);
        $this->assertSame('22 Doctor Lane', $staff->residentialAddress->address_line_1);
        $this->assertSame($country->id, $staff->residentialAddress->country_id);
        $this->assertSame(Staff::class, $staff->residentialAddress->addressable_type);
        $this->assertSame($staff->id, $staff->residentialAddress->addressable_id);
    }

    public function test_doctor_create_form_shows_only_active_employment_status_options_and_plain_search_button(): void
    {
        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        foreach ([['active', 'Active'], ['inactive', 'Inactive'], ['pending', 'Pending']] as [$key, $label]) {
            MasterDataItem::create([
                'master_data_category_id' => $statusCategory->id,
                'key' => $key,
                'value' => $label,
                'label' => $label,
                'sort_order' => 1,
                'is_active' => true,
            ]);
        }

        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.create', 'hospital-admin'))
            ->assertOk()
            ->assertSee('Employment Status')
            ->assertSee('Active')
            ->assertSee('Inactive')
            ->assertDontSee('Pending');

        $this->actingAs($this->admin)
            ->get($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertOk()
            ->assertSee('<button type="submit" class="btn-primary whitespace-nowrap">Search</button>', false);
    }

    public function test_doctor_creation_does_not_require_an_address(): void
    {
        $this->actingAs($this->admin)
            ->post($this->roleRoute('role.doctors.store', 'hospital-admin'), [
                'full_name' => 'Dr No Address',
                'license_number' => 'LIC-NO-ADDRESS',
                'consultation_fee' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull(Staff::query()->where('full_name', 'Dr No Address')->firstOrFail()->residential_address_id);
    }

    public function test_hospital_admin_can_deactivate_and_reactivate_doctor_profiles(): void
    {
        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $inactiveStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'inactive',
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $activeStatus = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $doctor = $this->createDoctor(['full_name' => 'Doctor Status Test']);
        $doctor->staff->update(['employment_status_option_id' => $activeStatus->id]);

        $this->actingAs($this->admin)
            ->patch($this->roleRoute('role.doctors.deactivate', 'hospital-admin', ['doctor' => $doctor->id]))
            ->assertRedirect($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertSessionHas('success', 'Doctor deactivated.');
        $this->assertSame($inactiveStatus->id, $doctor->staff->fresh()->employment_status_option_id);

        $this->actingAs($this->admin)
            ->patch($this->roleRoute('role.doctors.reactivate', 'hospital-admin', ['doctor' => $doctor->id]))
            ->assertRedirect($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertSessionHas('success', 'Doctor reactivated.');
        $this->assertSame($activeStatus->id, $doctor->staff->fresh()->employment_status_option_id);
    }

    public function test_staff_and_doctor_creation_use_one_shared_employee_code_sequence(): void
    {
        $nurseRole = Role::firstOrCreate(['name' => 'Nurse', 'guard_name' => 'web']);
        $nurse = app(\App\Services\Staffs::class)->create([
            'full_name' => 'Sequential Nurse',
            'employee_code' => 'MANUAL-CODE-IGNORED',
            'role_id' => $nurseRole->id,
        ]);

        $this->actingAs($this->admin)
            ->post($this->roleRoute('role.doctors.store', 'hospital-admin'), [
                'full_name' => 'Sequential Doctor',
                'employee_code' => 'MANUAL-DOCTOR-CODE',
                'license_number' => 'LIC-SEQUENTIAL-DOCTOR',
                'consultation_fee' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $doctorStaff = Staff::query()->where('full_name', 'Sequential Doctor')->firstOrFail();
        $this->assertSame('EMP-0001', $nurse->employee_code);
        $this->assertSame('EMP-0002', $doctorStaff->employee_code);
        $this->assertSame(8, strlen($nurse->employee_code));
        $this->assertSame(8, strlen($doctorStaff->employee_code));
        $this->assertSame(2, Staff::query()->whereIn('employee_code', ['EMP-0001', 'EMP-0002'])->count());
    }

    public function test_doctor_profile_shows_staff_address_read_only_and_blocks_address_mutations(): void
    {
        $doctorRole = Role::query()->where('name', 'Doctor')->firstOrFail();
        $doctorUser = User::factory()->create();
        $doctorUser->assignRole($doctorRole);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'role_id' => $doctorRole->id,
            'full_name' => $doctorUser->name,
            'employee_code' => 'DOC-PROFILE-ADDRESS',
        ]);
        $address = new Address(['address_line_1' => '55 Staff Street', 'country_id' => $country->id]);
        $address->addressable()->associate($staff);
        $address->save();
        $staff->forceFill(['residential_address_id' => $address->id])->save();
        DoctorProfile::create(['staff_id' => $staff->id, 'license_number' => 'LIC-PROFILE-ADDRESS', 'consultation_fee' => 100]);

        $slug = \App\Support\AdminDashboardAccess::slugFor($doctorRole);
        $this->actingAs($doctorUser)
            ->get(route('role.profile', ['roleSlug' => $slug]))
            ->assertOk()
            ->assertSee('55 Staff Street')
            ->assertSee('Myanmar')
            ->assertSee('Staff address')
            ->assertDontSee('Add address')
            ->assertDontSee(route('addresses.store'), false);

        $this->actingAs($doctorUser)
            ->post(route('addresses.store'), [
                'country_id' => $country->id,
                'address_line_1' => 'Unauthorized address',
            ])
            ->assertForbidden();

        $this->actingAs($doctorUser)
            ->get(route('addresses.create'))
            ->assertForbidden();

        $this->actingAs($doctorUser)
            ->put(route('addresses.update', $address), [
                'country_id' => $country->id,
                'address_line_1' => 'Attempted edit',
            ])
            ->assertForbidden();

        $this->actingAs($doctorUser)
            ->delete(route('addresses.destroy', $address))
            ->assertForbidden();

        $this->assertDatabaseMissing('addresses', ['address_line_1' => 'Unauthorized address']);
        $this->assertDatabaseHas('addresses', ['id' => $address->id, 'address_line_1' => '55 Staff Street']);
    }

    private function createDoctor(array $overrides = []): DoctorProfile
    {
        $staff = Staff::create([
            'user_id' => null,
            'full_name' => $overrides['full_name'] ?? 'Dr. Sample',
            'employee_code' => $overrides['employee_code'] ?? 'DOC-' . strtoupper(str()->random(6)),
            'department_id' => $this->department->id,
            'phone' => $overrides['phone'] ?? null,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => $overrides['license_number'] ?? 'LIC-' . strtoupper(str()->random(6)),
            'specialization' => $overrides['specialization'] ?? null,
            'qualification' => $overrides['qualification'] ?? null,
            'consultation_fee' => $overrides['consultation_fee'] ?? 100,
        ]);
    }
}
