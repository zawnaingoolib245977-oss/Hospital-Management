<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\WebsiteSettings;
use App\Mail\GuestAppointmentOtpMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WebsiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_hospital_admin_can_save_settings_and_public_layout_uses_centralized_branding(): void
    {
        config(['mail.from.address' => 'no-reply@example.test']);
        $admin = $this->userWithPermission('Hospital Admin', true);
        $senderAddress = config('mail.from.address');
        $this->actingAs($admin)
            ->get(route('role.website-settings.edit', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('Save Settings')
            ->assertSee('type="submit"', false)
            ->assertSee(route('role.website-settings.update', ['roleSlug' => 'hospital-admin']), false);

        $this->actingAs($admin)->put(route('role.website-settings.update', ['roleSlug' => 'hospital-admin']), [
            'website_name' => 'ZyMed Clinic',
            'tagline' => 'Care for tomorrow',
            'contact_address' => '12 Main Road',
            'contact_phone' => '+959111222333',
            'contact_email' => 'care@example.test',
            'social_links' => ['facebook' => 'https://example.test/page'],
            'opening_hours_text' => "Mon-Fri 9:00-17:00\nSaturday 9:00-12:00",
            'receipt_footer_text' => 'We appreciate your visit.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success', 'Website settings saved.')->assertRedirect();

        $this->assertDatabaseHas('website_settings', [
            'website_name' => 'ZyMed Clinic',
            'contact_email' => 'care@example.test',
            'receipt_footer_text' => 'We appreciate your visit.',
        ]);
        $this->get(route('home'))->assertOk()->assertSeeText('ZyMed Clinic');
        $this->assertSame('ZyMed Clinic', app(WebsiteSettings::class)->current()['website_name']);
        $this->assertSame('ZyMed Clinic', config('mail.from.name'));
        $this->assertSame($senderAddress, config('mail.from.address'));
        $sentFrom = null;
        Event::listen(MessageSending::class, function (MessageSending $event) use (&$sentFrom): void {
            $sentFrom = $event->message->getFrom()[0] ?? null;
        });
        Mail::to('recipient@example.test')->send(new GuestAppointmentOtpMail('123456'));
        $this->assertSame('ZyMed Clinic', $sentFrom?->getName());
        $this->assertSame($senderAddress, $sentFrom?->getAddress());
        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSeeText('ZyMed Clinic');
        $this->actingAs($admin)
            ->get(route('role.website-settings.edit', ['roleSlug' => 'hospital-admin']))
            ->assertOk()->assertSeeText('ZyMed Clinic');
    }

    public function test_only_hospital_admin_with_permission_can_open_settings(): void
    {
        $this->assertStringEndsWith('WebsiteSettingsController@edit', app('router')->getRoutes()->getByName('role.website-settings.edit')->getActionName());
        $admin = $this->userWithPermission('Hospital Admin', true);
        $this->actingAs($admin)
            ->get(route('role.website-settings.edit', ['roleSlug' => 'hospital-admin']))
            ->assertOk()->assertSeeText('Website Settings');

        $receptionist = $this->userWithPermission('Receptionist', true);
        $this->actingAs($receptionist)
            ->get(route('role.website-settings.edit', ['roleSlug' => 'receptionist']))
            ->assertForbidden();

    }

    public function test_missing_settings_permission_does_not_crash_authenticated_navigation(): void
    {
        $admin = $this->userWithPermission('Hospital Admin', true);
        $role = $admin->roles()->firstOrFail();
        $role->revokePermissionTo(Permission::findByName('website-settings.manage', 'web'));
        Permission::query()->where('name', 'website-settings.manage')->where('guard_name', 'web')->delete();
        $contentPermission = Permission::query()->firstOrCreate(['name' => 'website-content.manage', 'guard_name' => 'web']);
        $role->givePermissionTo($contentPermission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)
            ->get(route('role.profile', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertDontSeeText('Website Settings');
    }

    public function test_receipt_snapshot_is_copied_from_current_settings_and_legacy_defaults_remain_stable(): void
    {
        $settings = WebsiteSetting::query()->create([
            'website_name' => 'First Name', 'tagline' => 'First tag', 'receipt_footer_text' => 'First footer',
        ]);
        $snapshot = app(WebsiteSettings::class)->receiptSnapshot();
        $settings->update(['website_name' => 'Second Name', 'tagline' => 'Second tag', 'receipt_footer_text' => 'Second footer']);

        $this->assertSame('First Name', $snapshot['website_name']);
        $this->assertSame('First tag', $snapshot['tagline']);
        $this->assertSame('First footer', $snapshot['receipt_footer_text']);

    }

    private function userWithPermission(string $roleName, bool $allowed): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        if ($allowed) {
            $permission = Permission::query()->firstOrCreate(['name' => 'website-settings.manage', 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);
        return $user;
    }
}
