<?php

namespace Tests\Feature;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DoctorShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorShowcaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        foreach ([
            ['key' => 'active', 'label' => 'Active', 'sort_order' => 1],
            ['key' => 'inactive', 'label' => 'Inactive', 'sort_order' => 2],
        ] as $status) {
            MasterDataItem::create([
                'master_data_category_id' => $statusCategory->id,
                'key' => $status['key'],
                'value' => $status['label'],
                'label' => $status['label'],
                'sort_order' => $status['sort_order'],
                'is_active' => true,
            ]);
        }

        Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
    }

    public function test_it_creates_showcase_profile_image_when_doctor_has_no_existing_media(): void
    {
        Storage::fake('private');

        (new DoctorShowcaseSeeder())->run();

        $user = User::query()->where('email', 'ava.morgan@zenvora.local')->firstOrFail();

        $this->assertCount(1, $user->media);
        $media = $user->media->first();
        $this->assertSame('uploads/doctor-showcase/doctor-1.jpg', $media->url);
        $this->assertSame('doctor 1.jpg', $media->original_filename);
        Storage::disk('private')->assertExists('uploads/doctor-showcase/doctor-1.jpg');
    }

    public function test_it_does_not_overwrite_existing_uploaded_profile_image(): void
    {
        Storage::fake('private');

        // Pre-create the user and an existing uploaded profile image (simulating a real upload).
        $user = User::factory()->create([
            'email' => 'ava.morgan@zenvora.local',
            'first_name' => 'Ava',
            'last_name' => 'Morgan',
        ]);

        Storage::disk('private')->put('uploads/profile/user-uploaded-avatar.jpg', 'original-uploaded-content');

        $existingMedia = $user->media()->create([
            'url' => 'uploads/profile/user-uploaded-avatar.jpg',
            'original_filename' => 'user-uploaded-avatar.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 24,
            'uploaded_at' => now()->subDay(),
        ]);

        (new DoctorShowcaseSeeder())->run();

        $user->refresh();
        $user->load('media');

        $this->assertCount(1, $user->media);
        $media = $user->media->first();
        $this->assertSame($existingMedia->id, $media->id);
        $this->assertSame('uploads/profile/user-uploaded-avatar.jpg', $media->url);
        $this->assertSame('user-uploaded-avatar.jpg', $media->original_filename);
        $this->assertSame(24, $media->size);

        Storage::disk('private')->assertExists('uploads/profile/user-uploaded-avatar.jpg');
        $this->assertSame('original-uploaded-content', Storage::disk('private')->get('uploads/profile/user-uploaded-avatar.jpg'));
        // Showcase image should NOT have been written over / created as the user's media record.
        $this->assertDatabaseMissing('media', [
            'mediable_type' => $user->getMorphClass(),
            'mediable_id' => $user->id,
            'url' => 'uploads/doctor-showcase/doctor-1.jpg',
        ]);
    }
}
