<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\DoctorProfile;
use App\Models\Staff;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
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

    public function test_patient_can_enter_a_residential_address_when_no_saved_address_is_available(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);

        $this->actingAs($user)
            ->get($this->roleRoute('role.patients.create', $slug))
            ->assertOk()
            ->assertSee('Permanent Address')
            ->assertSee('Region / State')
            ->assertSee('name="permanent_address[region_text]"', false)
            ->assertSee('name="permanent_address[district_text]"', false)
            ->assertSee('name="permanent_address[township_text]"', false)
            ->assertSee('name="permanent_address[street]"', false)
            ->assertSee('value="'.$country->id.'"', false);

        $this->actingAs($user)
            ->post($this->roleRoute('role.patients.store', $slug), [
                'full_name' => 'Patient With Address',
                'address_line_1' => '12 Inya Road, Yangon',
                'address_line_2' => 'Near the lake',
                'country_id' => $country->id,
            ])
            ->assertRedirect($this->roleRoute('role.patients.index', $slug))
            ->assertSessionHasNoErrors();

        $patient = Patient::query()->where('full_name', 'Patient With Address')->firstOrFail();
        $address = Address::query()->findOrFail($patient->residential_address_id);
        $this->assertSame(Patient::class, $address->addressable_type);
        $this->assertSame($patient->id, (int) $address->addressable_id);
        $this->assertSame('12 Inya Road, Yangon', $address->address_line_1);
        $this->assertSame($country->id, (int) $address->country_id);
    }

    public function test_patient_create_links_permanent_and_same_current_address(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();
        [$country, $state, $district, $township] = $this->createAddressHierarchy();

        $this->actingAs($user)->get($this->roleRoute('role.patients.create', $slug))
            ->assertOk()->assertSee('name="permanent_address[state_id]"', false)->assertSee('Yangon Region');
        $this->actingAs($user)->get(route('address-locations.states', ['country' => $country->id]))
            ->assertOk()->assertJsonFragment(['id' => $state->id, 'name' => 'Yangon Region']);
        $this->actingAs($user)->get(route('address-locations.districts', ['state' => $state->id]))
            ->assertOk()->assertJsonFragment(['id' => $district->id, 'name' => 'Yangon District']);
        $this->actingAs($user)->get(route('address-locations.townships', ['district' => $district->id]))
            ->assertOk()->assertJsonFragment(['id' => $township->id, 'name' => 'Kamayut Township']);

        $this->actingAs($user)->post($this->roleRoute('role.patients.store', $slug), [
            'full_name' => 'Same Address Patient',
            'country_id' => $country->id,
            'permanent_address' => [
                'state_id' => $state->id, 'district_id' => $district->id, 'township_id' => $township->id,
                'ward' => 'Ward 3', 'street' => 'Inya Road', 'house_number' => '12A', 'postal_code' => '11011', 'additional_details' => 'Near the lake',
            ],
            'current_address_same_as_permanent' => '1',
        ])->assertRedirect($this->roleRoute('role.patients.index', $slug))->assertSessionHasNoErrors();

        $patient = Patient::query()->where('full_name', 'Same Address Patient')->firstOrFail();
        $address = $patient->permanentAddress()->firstOrFail();
        $this->assertSame($address->id, $patient->current_address_id);
        $this->assertSame($address->id, $patient->residential_address_id);
        $this->assertSame($state->id, $address->state_id);
        $this->assertSame($district->id, $address->district_id);
        $this->assertSame($township->id, $address->township_id);
        $this->assertSame('Ward 3', $address->landmark);
        $this->assertSame('12A', $address->unit_number);
        $this->assertSame('11011', $address->postal_code);
        $this->assertSame('Near the lake', $address->address_line_2);
    }

    public function test_patient_can_edit_distinct_addresses_and_then_link_current_to_permanent(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create', 'patients.update']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();
        [$country, $state, $district, $township] = $this->createAddressHierarchy();
        $patient = $this->createPatient(['full_name' => 'Editable Address Patient']);

        $payload = [
            'full_name' => $patient->full_name,
            'country_id' => $country->id,
            'permanent_address' => ['state_id' => $state->id, 'district_id' => $district->id, 'township_id' => $township->id, 'street' => 'Permanent Road', 'house_number' => '20'],
            'current_address' => ['state_id' => $state->id, 'district_id' => $district->id, 'township_id' => $township->id, 'street' => 'Current Road', 'house_number' => '55'],
        ];
        $this->actingAs($user)->put($this->roleRoute('role.patients.update', $slug, ['patient' => $patient->id]), $payload)->assertSessionHasNoErrors();
        $patient->refresh();
        $oldPermanentId = $patient->permanent_address_id;
        $oldCurrentId = $patient->current_address_id;
        $this->assertNotSame($oldPermanentId, $oldCurrentId);

        $this->actingAs($user)->get($this->roleRoute('role.patients.edit', $slug, ['patient' => $patient->id]))
            ->assertOk()->assertSee('Permanent Road')->assertSee('Current Road')->assertSee('Current Address is the same as Permanent Address');

        $payload['permanent_address']['street'] = 'Updated Permanent Road';
        $payload['current_address'] = [];
        $payload['current_address_same_as_permanent'] = '1';
        $this->actingAs($user)->put($this->roleRoute('role.patients.update', $slug, ['patient' => $patient->id]), $payload)->assertSessionHasNoErrors();

        $patient->refresh();
        $this->assertSame($patient->permanent_address_id, $patient->current_address_id);
        $this->assertSame('Updated Permanent Road', $patient->permanentAddress->address_line_1);
        $this->assertDatabaseHas('addresses', ['id' => $oldPermanentId, 'address_line_1' => 'Permanent Road']);
        $this->assertDatabaseHas('addresses', ['id' => $oldCurrentId, 'address_line_1' => 'Current Road']);
    }

    public function test_patient_address_validation_rejects_a_district_outside_the_selected_region(): void
    {
        $role = $this->createPatientRole(['patients.view', 'patients.create']);
        $user = $this->createPatientUser($role);
        $slug = str($role->name)->slug()->toString();
        [$country, $state, $district] = $this->createAddressHierarchy();
        $otherState = State::create(['country_id' => $country->id, 'source_id' => 'state-other', 'name' => 'Other Region']);
        $otherDistrict = District::create(['state_id' => $otherState->id, 'source_id' => 'district-other', 'name' => 'Other District']);
        $township = Township::create(['district_id' => $otherDistrict->id, 'source_id' => 'township-other', 'name' => 'Other Township']);

        $this->actingAs($user)->post($this->roleRoute('role.patients.store', $slug), [
            'full_name' => 'Invalid Address Patient',
            'country_id' => $country->id,
            'permanent_address' => ['state_id' => $state->id, 'district_id' => $otherDistrict->id, 'township_id' => $township->id, 'street' => 'Invalid Road'],
        ])->assertSessionHasErrors('permanent_address.district_id');

        $this->assertDatabaseMissing('patients', ['full_name' => 'Invalid Address Patient']);
    }

    private function createAddressHierarchy(): array
    {
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $state = State::create(['country_id' => $country->id, 'source_id' => 'state-yangon', 'name' => 'Yangon Region']);
        $district = District::create(['state_id' => $state->id, 'source_id' => 'district-yangon', 'name' => 'Yangon District']);
        $township = Township::create(['district_id' => $district->id, 'source_id' => 'township-kamayut', 'name' => 'Kamayut Township']);

        return [$country, $state, $district, $township];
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
