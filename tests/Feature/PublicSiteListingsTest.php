<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteListingsTest extends TestCase
{
    use RefreshDatabase;

    private MasterDataItem $active;
    private MasterDataItem $inactive;

    protected function setUp(): void
    {
        parent::setUp();

        $category = MasterDataCategory::query()->create([
            'key' => 'employment-status', 'name' => 'Employment Status', 'sort_order' => 1, 'is_active' => true,
        ]);
        $this->active = MasterDataItem::query()->create([
            'master_data_category_id' => $category->id, 'key' => 'active', 'value' => 'Active', 'label' => 'Active', 'is_active' => true,
        ]);
        $this->inactive = MasterDataItem::query()->create([
            'master_data_category_id' => $category->id, 'key' => 'inactive', 'value' => 'Inactive', 'label' => 'Inactive', 'is_active' => true,
        ]);
    }

    public function test_landing_limits_newest_active_records_and_shows_view_all_only_over_twelve(): void
    {
        $department = null;
        for ($i = 1; $i <= 13; $i++) {
            $department = $this->department(sprintf('Department %02d', $i));
        }
        $this->department('Inactive Department', false);

        $doctors = [];
        for ($i = 1; $i <= 13; $i++) {
            $doctors[] = $this->doctor(sprintf('Doctor %02d', $i), $department);
        }
        $inactiveDoctor = $this->doctor('Inactive Doctor', $department, false);

        $response = $this->get(route('home'))->assertOk();
        $this->assertSame(12, substr_count($response->getContent(), 'data-landing-department'));
        $this->assertSame(12, substr_count($response->getContent(), 'data-landing-doctor'));
        $response->assertSeeText('Department 13')
            ->assertDontSeeText('Department 01')
            ->assertSeeText('Doctor 13')
            ->assertDontSeeText('Doctor 01')
            ->assertDontSeeText('Inactive Department')
            ->assertDontSeeText('Inactive Doctor')
            ->assertSee(route('public.departments.index'), false)
            ->assertSee(route('public.doctors.index'), false)
            ->assertSee('data-filter="'.$department->name.'"', false);

        $this->assertNotSame($doctors[0]->id, $doctors[12]->id);
        $this->assertNotSame($inactiveDoctor->id, $doctors[12]->id);
    }

    public function test_view_all_links_are_hidden_at_exactly_twelve_records(): void
    {
        $department = $this->department('Single Department');
        for ($i = 1; $i <= 12; $i++) {
            $this->doctor('Doctor '.$i, $department);
        }
        for ($i = 1; $i <= 11; $i++) {
            $this->department('Department '.$i);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('public.departments.index'), false)
            ->assertDontSee(route('public.doctors.index'), false);
    }

    public function test_public_department_and_doctor_pages_paginate_twelve_eligible_records_newest_first(): void
    {
        $department = null;
        for ($i = 1; $i <= 13; $i++) {
            $department = $this->department(sprintf('Department %02d', $i));
            $this->doctor(sprintf('Doctor %02d', $i), $department);
        }
        $this->department('Inactive Department', false);
        $this->doctor('Inactive Doctor', $department, false);

        $this->get(route('public.departments.index'))
            ->assertOk()
            ->assertViewHas('departments', fn ($page) => $page->count() === 12 && $page->total() === 13)
            ->assertSeeText('Department 13')
            ->assertDontSeeText('Department 01')
            ->assertDontSeeText('Inactive Department');

        $this->get(route('public.departments.index', ['page' => 2]))
            ->assertOk()
            ->assertSeeText('Department 01')
            ->assertDontSeeText('Department 13');

        $this->get(route('public.doctors.index'))
            ->assertOk()
            ->assertViewHas('doctors', fn ($page) => $page->count() === 12 && $page->total() === 13)
            ->assertSeeText('Doctor 13')
            ->assertDontSeeText('Doctor 01')
            ->assertDontSeeText('Inactive Doctor');

        $this->get(route('public.doctors.index', ['page' => 2]))
            ->assertOk()
            ->assertSeeText('Doctor 01')
            ->assertDontSeeText('Doctor 13');
    }

    public function test_doctor_listing_keeps_booking_route_and_selected_doctor_parameters(): void
    {
        $department = $this->department('Cardiology');
        $doctor = $this->doctor('Doctor Booking', $department);
        $bookingUrl = \App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(null);
        $expected = url()->query($bookingUrl, [
            'department_id' => $department->id,
            'doctor_profile_id' => $doctor->id,
        ]);

        $this->get(route('public.doctors.index'))
            ->assertOk()
            ->assertSee('href="'.e($expected).'"', false)
            ->assertSee('data-book', false);
    }

    private function department(string $name, bool $isActive = true): Department
    {
        return Department::query()->create([
            'department_code' => 'DEP-'.str()->upper(str()->random(10)),
            'name' => $name,
            'description' => $name.' care',
            'status_option_id' => ($isActive ? $this->active : $this->inactive)->id,
        ]);
    }

    private function doctor(string $name, Department $department, bool $isActive = true): DoctorProfile
    {
        $user = User::factory()->create(['first_name' => $name, 'last_name' => 'Public']);
        $staff = Staff::query()->create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => 'DOC-'.str()->upper(str()->random(10)),
            'department_id' => $department->id,
            'employment_status_option_id' => ($isActive ? $this->active : $this->inactive)->id,
        ]);

        return DoctorProfile::query()->create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.str()->upper(str()->random(10)),
            'specialization' => 'General Medicine',
        ]);
    }
}
