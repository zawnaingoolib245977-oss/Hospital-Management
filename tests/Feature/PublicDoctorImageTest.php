<?php

namespace Tests\Feature;

use App\Models\DoctorProfile;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Staff;
use App\Models\User;
use App\Traits\HasMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicDoctorImageTest extends TestCase
{
    use RefreshDatabase;

    private MasterDataItem $activeStatus;
    private MasterDataItem $inactiveStatus;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');

        $category = MasterDataCategory::firstOrCreate([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->activeStatus = MasterDataItem::firstOrCreate([
            'master_data_category_id' => $category->id,
            'key' => 'active',
        ], [
            'value' => 'Active',
            'label' => 'Active',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->inactiveStatus = MasterDataItem::firstOrCreate([
            'master_data_category_id' => $category->id,
            'key' => 'inactive',
        ], [
            'value' => 'Inactive',
            'label' => 'Inactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);
    }

    public function test_active_doctors_public_image_endpoint_serves_the_uploaded_image(): void
    {
        $doctor = $this->createDoctor($this->activeStatus);
        $path = $this->uploadImage($doctor->staff->user, 'active-doctor.jpg');

        Storage::disk('private')->assertExists($path);

        $response = $this->get(route('public.doctors.image', ['doctor' => $doctor->id]));

        $response->assertOk();

        $this->assertStringContainsString(
            'max-age=3600',
            $response->headers->get('Cache-Control')
        );
        $this->assertStringContainsString(
            'public',
            $response->headers->get('Cache-Control')
        );
        $this->assertSame(
            Storage::disk('private')->get($path),
            $response->streamedContent()
        );
        $this->assertStringContainsString(
            'active-doctor.jpg',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_replacing_a_doctors_image_changes_the_public_image_version_and_serves_the_new_image(): void
    {
        $doctor = $this->createDoctor($this->activeStatus);
        $user = $doctor->staff->user;
        $publicUrl = route('public.doctors.image', ['doctor' => $doctor->id]);

        $firstPath = $this->uploadImage($user, 'first-photo.jpg');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.$publicUrl.'?v='.sha1($firstPath).'"', false);

        $replacementPath = $this->uploadImage($user, 'replacement-photo.jpg');

        $this->assertNotSame($firstPath, $replacementPath);
        Storage::disk('private')->assertMissing($firstPath);
        Storage::disk('private')->assertExists($replacementPath);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.$publicUrl.'?v='.sha1($replacementPath).'"', false)
            ->assertDontSee('?v='.sha1($firstPath), false);

        $response = $this->get(route('public.doctors.image', ['doctor' => $doctor->id]));

        $response->assertOk();
        $this->assertSame(
            Storage::disk('private')->get($replacementPath),
            $response->streamedContent()
        );
        $this->assertStringContainsString(
            'replacement-photo.jpg',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_inactive_doctors_public_image_endpoint_returns_404(): void
    {
        $doctor = $this->createDoctor($this->inactiveStatus);
        $this->uploadImage($doctor->staff->user, 'inactive-doctor.jpg');

        $this->get(route('public.doctors.image', ['doctor' => $doctor->id]))
            ->assertNotFound();
    }

    public function test_removing_a_doctors_photo_displays_the_initials_fallback(): void
    {
        $doctor = $this->createDoctor($this->activeStatus);
        $user = $doctor->staff->user;
        $publicUrl = route('public.doctors.image', ['doctor' => $doctor->id]);

        $path = $this->uploadImage($user, 'doctor-before-removal.jpg');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('src="'.$publicUrl.'?v='.sha1($path).'"', false);

        $this->mediaManager()->deleteMedia($user);

        $this->assertNull($user->fresh()->profileImage());
        Storage::disk('private')->assertMissing($path);

        $this->get(route('public.doctors.image', ['doctor' => $doctor->id]))
            ->assertNotFound();

        $initial = strtoupper(substr($doctor->staff->user->name ?: $doctor->staff->user->email, 0, 1));

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('?v='.sha1($path), false)
            ->assertSee(
                'bg-gradient-to-br from-[#E5F5F3] to-[#EEF6FF] text-4xl font-light text-[#07345F]">'.$initial,
                false
            );
    }

    private function createDoctor(MasterDataItem $employmentStatus): DoctorProfile
    {
        $user = User::factory()->create();

        $staff = Staff::create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'employee_code' => 'DOC-'.strtoupper(str()->random(12)),
            'employment_status_option_id' => $employmentStatus->id,
        ]);

        return DoctorProfile::create([
            'staff_id' => $staff->id,
            'license_number' => 'LIC-'.strtoupper(str()->random(12)),
            'specialization' => 'Cardiology',
            'consultation_fee' => 100,
        ]);
    }

    private function uploadImage(User $user, string $filename): string
    {
        $this->mediaManager()->updateMedia(
            $user,
            UploadedFile::fake()->image($filename, 300, 300)
        );

        return $user->fresh()->profileImage()->url;
    }

    private function mediaManager(): object
    {
        return new class
        {
            use HasMedia;
        };
    }
}
