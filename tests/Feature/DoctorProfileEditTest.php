<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DoctorProfile;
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
            ->assertSee($editUrl, false);

        $this->actingAs($this->admin)
            ->get($editUrl)
            ->assertOk()
            ->assertViewIs('doctors.edit')
            ->assertViewHas('doctor', fn (DoctorProfile $doctor) => $doctor->is($targetDoctor))
            ->assertSee($updateUrl, false)
            ->assertSee('Dr. Target Doctor')
            ->assertSee('DOC-202')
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
                'department_id' => $this->department->id,
                'license_number' => 'LIC-404-UPDATED',
                'specialization' => 'Pediatrics',
                'qualification' => 'MBBS, DCH',
                'consultation_fee' => 175.50,
            ])
            ->assertRedirect($this->roleRoute('role.doctors.index', 'hospital-admin'))
            ->assertSessionHasNoErrors();

        $doctor->refresh()->load('staff');

        $this->assertSame('Dr. After Update', $doctor->staff->full_name);
        $this->assertSame('DOC-404-UPDATED', $doctor->staff->employee_code);
        $this->assertSame('LIC-404-UPDATED', $doctor->license_number);
        $this->assertSame('Pediatrics', $doctor->specialization);
        $this->assertSame('MBBS, DCH', $doctor->qualification);
        $this->assertSame('175.50', $doctor->consultation_fee);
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
