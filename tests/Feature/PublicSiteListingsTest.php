<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as LaravelCarbon;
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
            'key' => 'status', 'name' => 'Status', 'sort_order' => 1, 'is_active' => true,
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
            ->assertDontSeeText('View All Doctors');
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

    public function test_landing_doctor_cards_show_available_profile_details_without_inventing_missing_experience(): void
    {
        $department = $this->department('Cardiology');
        $doctor = $this->doctor('Complete Doctor', $department);
        $doctor->update(['qualification' => 'MBBS, MD', 'consultation_fee' => 45000]);
        $bookingUrl = url()->query(\App\Support\AdminDashboardAccess::publicAppointmentBookingUrlFor(null), [
            'department_id' => $department->id,
            'doctor_profile_id' => $doctor->id,
        ]);

        $response = $this->get(route('home'))->assertOk();

        $response->assertSeeText('MBBS, MD')
            ->assertSeeText('Consultation Fee: 45,000.00 MMK')
            ->assertDontSeeText('Experience:')
            ->assertDontSeeText('4.9')
            ->assertDontSeeText('View Profile')
            ->assertDontSee(route('public.doctors.show', ['doctor' => $doctor->id]), false)
            ->assertSee('href="'.e($bookingUrl).'"', false)
            ->assertSeeText('Book Appointment');

        $response->assertDontSeeText('Department: Cardiology');
    }

    public function test_landing_doctor_card_hides_unconfigured_optional_profile_details(): void
    {
        $doctor = $this->doctor('Incomplete Doctor', $this->department('Incomplete Department'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-doctor-id="'.$doctor->id.'"', false)
            ->assertDontSeeText('Qualification:')
            ->assertDontSeeText('Experience:')
            ->assertDontSeeText('Consultation Fee:')
            ->assertDontSeeText('Next Available Appointment:');
    }

    public function test_public_doctor_profile_uses_existing_data_and_rejects_inactive_doctors(): void
    {
        $department = $this->department('Profile Department');
        $doctor = $this->doctor('Public Profile Doctor', $department);
        $doctor->update(['qualification' => 'MBBS', 'consultation_fee' => 30000]);

        $this->get(route('public.doctors.show', ['doctor' => $doctor->id]))
            ->assertOk()
            ->assertSeeText('MBBS')
            ->assertSeeText('30,000.00 MMK')
            ->assertSee(route('public.doctors.index'), false);

        $inactiveDoctor = $this->doctor('Inactive Profile Doctor', $department, false);
        $this->get(route('public.doctors.show', ['doctor' => $inactiveDoctor->id]))->assertStatus(404);
    }

    public function test_landing_availability_badges_use_bookable_slots_and_next_available_slot(): void
    {
        $timezone = 'Asia/Yangon';
        config(['hospital.timezone' => $timezone]);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-23 08:00:00', $timezone));
        LaravelCarbon::setTestNow(LaravelCarbon::parse('2026-12-23 08:00:00', $timezone));
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $department = $this->department('Availability Department');
        $availableDoctor = $this->doctor('Available Doctor', $department);
        $bookedDoctor = $this->doctor('Booked Doctor', $department);
        $nextDoctor = $this->doctor('Next Doctor', $department);
        $unavailableDoctor = $this->doctor('Unavailable Doctor', $department);

        foreach ([$availableDoctor, $bookedDoctor] as $doctor) {
            DoctorSchedule::create([
                'doctor_profile_id' => $doctor->id,
                'day_of_week' => $today->dayOfWeek,
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'slot_duration_minutes' => 30,
                'is_active' => true,
            ]);
        }
        DoctorSchedule::create([
            'doctor_profile_id' => $nextDoctor->id,
            'day_of_week' => $today->addDay()->dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'slot_duration_minutes' => 30,
            'is_active' => true,
        ]);

        $appointmentStatusCategory = MasterDataCategory::create([
            'key' => 'appointment-status', 'name' => 'Appointment Status', 'sort_order' => 2, 'is_active' => true,
        ]);
        $pendingStatus = MasterDataItem::create([
            'master_data_category_id' => $appointmentStatusCategory->id, 'key' => 'pending', 'value' => 'Pending', 'label' => 'Pending', 'sort_order' => 1, 'is_active' => true,
        ]);
        $confirmedStatus = MasterDataItem::create([
            'master_data_category_id' => $appointmentStatusCategory->id, 'key' => 'confirmed', 'value' => 'Confirmed', 'label' => 'Confirmed', 'sort_order' => 2, 'is_active' => true,
        ]);
        $patient = Patient::create(['patient_code' => 'PT-LANDING-BOOKED', 'full_name' => 'Booked Patient']);
        Appointment::create([
            'appointment_code' => 'APT-LANDING-BOOKED',
            'patient_id' => $patient->id,
            'doctor_profile_id' => $bookedDoctor->id,
            'appointment_date' => $today->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'status_option_id' => $confirmedStatus->id,
        ]);
        $this->assertNotSame($pendingStatus->id, $confirmedStatus->id);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-doctor-id="'.$availableDoctor->id.'"', false)
            ->assertSee('data-doctor-id="'.$bookedDoctor->id.'"', false)
            ->assertSee('data-doctor-id="'.$nextDoctor->id.'"', false)
            ->assertSee('data-doctor-id="'.$unavailableDoctor->id.'"', false)
            ->assertSeeText('Available Today')
            ->assertSeeText('Fully Booked Today')
            ->assertSeeText('Next Available')
            ->assertSeeText('Unavailable Today')
            ->assertSeeText('Next Available Appointment: Dec 24 · 9:00 AM');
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
