<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\DepartmentIcon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDepartmentIconTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_department_cards_keep_dynamic_content_and_show_recognized_or_fallback_icons(): void
    {
        $activeStatus = $this->activeStatus();
        $departments = [
            ['name' => 'Cardiology', 'description' => 'Heart and ECG care.', 'icon' => 'cardiology'],
            ['name' => 'NEURO Sciences', 'description' => 'Brain and nerve care.', 'icon' => 'neurology'],
            ['name' => 'Orthopaedic Joint Centre', 'description' => 'Bone and joint care.', 'icon' => 'orthopedics'],
            ['name' => 'Pediatrics', 'description' => 'Care for children.', 'icon' => 'pediatrics'],
            ['name' => 'Dermatology', 'description' => 'Skin care.', 'icon' => 'dermatology'],
            ['name' => 'Dentistry', 'description' => 'Dental care.', 'icon' => 'dentistry'],
            ['name' => 'Ophthalmology', 'description' => 'Eye care.', 'icon' => 'ophthalmology'],
            ['name' => 'Gastroenterology', 'description' => 'Digestive system care.', 'icon' => 'gastroenterology'],
            ['name' => 'Urology', 'description' => 'Kidney, ureter, and urinary health.', 'icon' => 'urology'],
            ['name' => 'Obstetrics & Gynecology', 'description' => 'Maternity and women\'s health.', 'icon' => 'obstetrics-gynecology'],
            ['name' => 'Sleep Health', 'description' => 'A new specialty with no icon mapping.', 'icon' => 'general-medicine'],
        ];

        foreach ($departments as $index => $data) {
            Department::create([
                'department_code' => 'DEP-PUBLIC-ICON-'.$index,
                'name' => $data['name'],
                'description' => $data['description'],
                'status_option_id' => $activeStatus->id,
            ]);
        }

        $response = $this->get(route('home'))->assertOk();

        foreach ($departments as $data) {
            $response
                ->assertSee('data-department-icon="'.$data['icon'].'"', false)
                ->assertSee('data-dept="'.e($data['name']).'"', false)
                ->assertSee($data['name'])
                ->assertSee($data['description']);
        }

        $response
            ->assertSee('h-20 w-20', false)
            ->assertSee('h-12 w-12', false)
            ->assertSee('shadow-md', false)
            ->assertSee('fill="#f5a3b7"', false);
    }

    public function test_department_icon_matching_handles_case_and_name_variations(): void
    {
        $this->assertSame('cardiology', DepartmentIcon::forName('CARDIO Vascular Care')['key']);
        $this->assertSame('neurology', DepartmentIcon::forName('Neuro-science Clinic')['key']);
        $this->assertSame('orthopedics', DepartmentIcon::forName('Bone & Joint Centre')['key']);
        $this->assertSame('pediatrics', DepartmentIcon::forName('Children Healthcare')['key']);
        $this->assertSame('dentistry', DepartmentIcon::forName('Oral Health Clinic')['key']);
        $this->assertSame('cardiology', DepartmentIcon::forName('Specialist Clinic', 'Cardiac imaging and heart care')['key']);
        $this->assertSame('dentistry', DepartmentIcon::forName('Community Care', 'Dental and oral health services')['key']);
        $this->assertSame('otorhinolaryngology', DepartmentIcon::forName('ENT Clinic')['key']);
        $this->assertSame('urology', DepartmentIcon::forName('UROLOGY')['key']);
        $this->assertSame('urology', DepartmentIcon::forName('Urinary Tract Clinic')['key']);
        $this->assertSame('obstetrics-gynecology', DepartmentIcon::forName('Obstetrics & Gynecology')['key']);
        $this->assertSame('general-medicine', DepartmentIcon::forName('New Sleep Service')['key']);
    }

    public function test_hospital_admin_can_create_an_unmapped_department_that_appears_with_the_matching_generic_icon(): void
    {
        $activeStatus = $this->activeStatus();
        $adminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo(Permission::firstOrCreate([
            'name' => 'departments.manage',
            'guard_name' => 'web',
        ]));
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $this->actingAs($admin)
            ->post(route('role.departments.store', ['roleSlug' => 'hospital-admin']), [
                'department_code' => 'DEPT-999',
                'name' => 'Sleep Wellness',
                'description' => 'A new specialty without a specific illustration.',
                'status_option_id' => $activeStatus->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('departments', [
            'department_code' => 'DEPT-001',
            'name' => 'Sleep Wellness',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-department-icon="general-medicine"', false)
            ->assertSee('data-dept="Sleep Wellness"', false)
            ->assertSee('A new specialty without a specific illustration.');
    }

    private function activeStatus(): MasterDataItem
    {
        $category = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }
}

