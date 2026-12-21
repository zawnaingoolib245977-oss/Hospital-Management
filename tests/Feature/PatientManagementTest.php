<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\DoctorProfile;
use App\Models\Staff;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        $_ENV['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
        $_SERVER['APP_KEY'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

        parent::setUp();
    }

    private function createPatientRole(array $permissions = []): Role
    {
        $role = Role::firstOrCreate([
            'name' => 'patient-manager-' . uniqid(),
            'guard_name' => 'web',
        ]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
        }

        return $role;
    }

    private function createPatientUser(Role $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPatient(array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'user_id' => null,
            'patient_code' => 'PT-' . strtoupper(str()->random(10)),
            'full_name' => 'Riley Patient',
            'date_of_birth' => '1990-05-15',
            'gender_option_id' => null,
            'phone' => '0911111111',
            'email' => 'riley.patient@example.test',
            'residential_address_id' => null,
            'emergency_contact_name' => 'Taylor Patient',
            'emergency_contact_phone' => '0922222222',
            'emergency_contact_relationship' => 'Sibling',
        ], $overrides));
    }

    public function test_patient_routes_are_authorized_and_list_is_rendered(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create', 'patients.update']);
        $user = $this->createPatientUser($role);
        $patient = $this->createPatient();
        $slug = str($role->name)->slug()->toString();

        $this->actingAs($user)
            ->get($this->roleRoute('role.patients.index', $slug))
            ->assertOk()
            ->assertSee('Patient Management')
            ->assertSee($patient->full_name)
            ->assertSee($patient->patient_code);

        $this->actingAs(User::factory()->create())
            ->get($this->roleRoute('role.patients.index', $slug))
            ->assertForbidden();
    }

    public function test_patient_search_and_gender_filter_are_applied(): void
    {
        $role = $this->createPatientRole(['patients.view']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();

        $patient = $this->createPatient([
            'full_name' => 'Unique Search Patient',
            'patient_code' => 'PT-SEARCH-' . strtoupper(str()->random(6)),
            'phone' => '0998877665',
            'email' => 'unique.search@example.test',
        ]);

        foreach ([
            ['search' => 'Unique Search'],
            ['search' => $patient->patient_code],
            ['search' => '0998877665'],
            ['search' => 'unique.search@example.test'],
        ] as $query) {
            $this->actingAs($user)
                ->get($this->roleRoute('role.patients.index', $slug) . '?' . http_build_query($query))
                ->assertOk()
                ->assertSee($patient->full_name);
        }
    }

    public function test_doctor_patient_list_and_direct_details_are_scoped_to_their_own_visits(): void
    {
        $role = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $permission = Permission::firstOrCreate(['name' => 'patients.view', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $doctor = User::factory()->create();
        $doctor->assignRole($role);
        $this->createDoctorVisit($doctor, $this->createPatient());
        $otherDoctor = User::factory()->create();
        $unrelated = $this->createPatient();
        $this->createDoctorVisit($otherDoctor, $unrelated);

        $this->actingAs($doctor)
            ->get($this->roleRoute('role.patients.index', 'doctor'))
            ->assertOk()
            ->assertSee('Riley Patient')
            ->assertDontSee($unrelated->patient_code);

        $this->actingAs($doctor)
            ->get($this->roleRoute('role.patients.show', 'doctor', ['patient' => $unrelated->id]))
            ->assertNotFound();
    }

    private function createDoctorVisit(User $doctorUser, Patient $patient): PatientVisit
    {
        $staff = Staff::create([
            'user_id' => $doctorUser->id,
            'employee_code' => 'EMP-'.str()->upper(str()->random(8)),
            'full_name' => 'Dr Patient Scope',
        ]);
        $doctor = DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.str()->upper(str()->random(8)),
        ]);
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'visit-status'], ['name' => 'Visit Status', 'sort_order' => 1, 'is_active' => true]
        );
        $status = MasterDataItem::query()->firstOrCreate(
            ['master_data_category_id' => $category->id, 'key' => 'waiting'],
            ['value' => 'Waiting', 'label' => 'Waiting', 'is_active' => true]
        );

        return PatientVisit::create([
            'visit_code' => 'VIS-'.str()->upper(str()->random(8)),
            'patient_id' => $patient->id,
            'doctor_profile_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status_option_id' => $status->id,
        ]);
    }

    public function test_create_patient_sets_null_user_and_unique_code(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();

        $beforeUsers = User::count();
        $beforePatients = Patient::count();

        $this->actingAs($user)
            ->post($this->roleRoute('role.patients.store', $slug), [
                'full_name' => 'Created Through Test',
                'date_of_birth' => '1988-02-10',
                'gender_option_id' => null,
                'phone' => '0977000111',
                'email' => 'created.patient@example.test',
                'residential_address_id' => null,
                'emergency_contact_name' => 'Created Emergency',
                'emergency_contact_phone' => '0977000222',
                'emergency_contact_relationship' => 'Parent',
            ])
            ->assertRedirect($this->roleRoute('role.patients.index', $slug))
            ->assertSessionHasNoErrors();

        $created = Patient::where('email', 'created.patient@example.test')->firstOrFail();

        $this->assertNull($created->user_id);
        $this->assertSame($beforeUsers, User::count());
        $this->assertSame($beforePatients + 1, Patient::count());
        $this->assertStringStartsWith('PT-', $created->patient_code);
    }

    public function test_view_edit_and_update_preserve_patient_id_code_and_relationship_fields(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.update']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();
        $patient = $this->createPatient();

        $this->actingAs($user)
            ->get($this->roleRoute('role.patients.show', $slug, ['patient' => $patient->id]))
            ->assertOk()
            ->assertSee($patient->full_name)
            ->assertSee($patient->patient_code)
            ->assertSee('Emergency Contact');

        $this->actingAs($user)
            ->get($this->roleRoute('role.patients.edit', $slug, ['patient' => $patient->id]))
            ->assertOk()
            ->assertSee('Edit Patient')
            ->assertSee('value="Riley Patient"', false);

        $originalId = $patient->id;
        $originalCode = $patient->patient_code;

        $this->actingAs($user)
            ->put($this->roleRoute('role.patients.update', $slug, ['patient' => $patient->id]), [
                'full_name' => 'Riley Updated',
                'date_of_birth' => '1991-06-16',
                'gender_option_id' => null,
                'phone' => '0933333333',
                'email' => 'riley.updated@example.test',
                'residential_address_id' => null,
                'emergency_contact_name' => 'Taylor Updated',
                'emergency_contact_phone' => '0944444444',
                'emergency_contact_relationship' => 'Spouse',
            ])
            ->assertRedirect($this->roleRoute('role.patients.index', $slug))
            ->assertSessionHasNoErrors();

        $patient->refresh();

        $this->assertSame($originalId, $patient->id);
        $this->assertSame($originalCode, $patient->patient_code);
        $this->assertSame('Riley Updated', $patient->full_name);
    }

    public function test_create_validation_and_permanent_delete_route_are_unavailable(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();

        $this->actingAs($user)
            ->post($this->roleRoute('role.patients.store', $slug), [])
            ->assertSessionHasErrors(['full_name']);

        $this->assertFalse(app('router')->getRoutes()->getRoutesByName()['role.patients.destroy'] ?? false);
    }

    public function test_gender_filter_pagination_and_receptionist_access_are_preserved(): void
    {
        $genderCategory = \App\Models\MasterDataCategory::create([
            'key' => 'gender',
            'name' => 'Gender',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $gender = \App\Models\MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'test-female',
            'value' => 'Test Female',
            'label' => 'Test Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        for ($index = 1; $index <= 12; $index++) {
            $this->createPatient([
                'full_name' => "Paged Patient {$index}",
                'patient_code' => 'PT-PAGED-' . str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'email' => "paged{$index}@example.test",
                'gender_option_id' => $gender->id,
            ]);
        }

        $receptionist = $this->createPatientRole([
            'patients.view',
            'patients.create',
            'patients.update',
        ]);
        $receptionistRole = Role::find($receptionist->id);
        $receptionistRole->update(['name' => 'Receptionist']);
        $receptionistSlug = 'receptionist';
        $receptionistUser = $this->createPatientUser($receptionistRole);

        $response = $this->actingAs($receptionistUser)
            ->get($this->roleRoute('role.patients.index', $receptionistSlug, ['search' => 'Paged', 'gender' => $gender->id, 'page' => 2]))
            ->assertOk()
            ->assertSee('Paged Patient');

        $response->assertSee('search=Paged')
            ->assertSee('gender=' . $gender->id);

        $hospitalAdmin = $this->createPatientRole([
            'patients.view',
            'patients.create',
            'patients.update',
            'patients.manage-status',
        ]);
        $hospitalAdminRole = Role::find($hospitalAdmin->id);
        $hospitalAdminRole->update(['name' => 'Hospital Admin']);
        $hospitalAdminUser = $this->createPatientUser($hospitalAdminRole);

        $this->actingAs($hospitalAdminUser)
            ->get($this->roleRoute('role.patients.index', 'hospital-admin'))
            ->assertOk();
    }
}
