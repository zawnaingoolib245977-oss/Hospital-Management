<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WebsitePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Permission $managePermission;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = Permission::firstOrCreate(['name' => 'website-content.manage', 'guard_name' => 'web']);
        $this->managePermission = $permission;
        $adminRole = Role::firstOrCreate(['name' => 'Hospital Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($permission);
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole($adminRole);
    }

    public function test_only_hospital_admin_with_existing_permission_can_manage_and_preview_pages(): void
    {
        $this->actingAs($this->admin)
            ->get(route('role.website-content.index', ['roleSlug' => 'hospital-admin']))
            ->assertOk()
            ->assertSeeText('Website Content')
            ->assertSeeText('Contact Us');

        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $doctorRole->givePermissionTo(Permission::findByName('website-content.manage', 'web'));
        $doctor = User::factory()->create(['email_verified_at' => now()]);
        $doctor->assignRole($doctorRole);

        $this->actingAs($doctor)
            ->get(route('role.website-content.index', ['roleSlug' => 'doctor']))
            ->assertForbidden();

        $adminWithoutPermission = User::factory()->create(['email_verified_at' => now()]);
        $adminWithoutPermission->assignRole(Role::firstOrCreate(['name' => 'Receptionist', 'guard_name' => 'web']));

        $this->actingAs($adminWithoutPermission)
            ->get(route('role.website-content.index', ['roleSlug' => 'receptionist']))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('role.website-content.preview', ['roleSlug' => 'hospital-admin', 'page' => 'home']))
            ->assertOk()
            ->assertSeeText('Draft preview');

        $this->admin->roles()->first()->revokePermissionTo($this->managePermission);
        $this->actingAs($this->admin)
            ->get(route('role.website-content.index', ['roleSlug' => 'hospital-admin']))
            ->assertForbidden();
    }

    public function test_draft_save_does_not_change_public_content_and_preview_uses_the_draft(): void
    {
        WebsitePage::query()->create([
            'slug' => 'about',
            'draft_content' => ['hero_eyebrow' => 'Old draft label'],
            'published_content' => ['hero_eyebrow' => 'Public label'],
            'is_published' => true,
        ]);

        $this->actingAs($this->admin)
            ->put(route('role.website-content.draft.update', ['roleSlug' => 'hospital-admin', 'page' => 'about']), [
                'content' => ['hero_eyebrow' => 'New private draft'],
            ])
            ->assertRedirect();

        $page = WebsitePage::query()->where('slug', 'about')->firstOrFail();
        $this->assertSame('New private draft', $page->draft_content['hero_eyebrow']);
        $this->assertSame('Public label', $page->published_content['hero_eyebrow']);

        $this->actingAs($this->admin)
            ->get(route('role.website-content.preview', ['roleSlug' => 'hospital-admin', 'page' => 'about']))
            ->assertOk()
            ->assertSeeText('New private draft')
            ->assertSeeText('Draft preview');

        $this->get(route('about'))->assertOk()->assertSeeText('Public label')->assertDontSeeText('New private draft');
    }

    public function test_publish_copies_the_current_draft_and_unpublish_hides_it_without_deleting_snapshots(): void
    {
        WebsitePage::query()->create([
            'slug' => 'about',
            'draft_content' => ['hero_eyebrow' => 'Ready to publish'],
            'published_content' => ['hero_eyebrow' => 'Previous published copy'],
            'is_published' => true,
        ]);

        $this->actingAs($this->admin)
            ->post(route('role.website-content.publish', ['roleSlug' => 'hospital-admin', 'page' => 'about']))
            ->assertRedirect();

        $page = WebsitePage::query()->where('slug', 'about')->firstOrFail();
        $this->assertSame($page->draft_content, $page->published_content);
        $this->get(route('about'))->assertOk()->assertSeeText('Ready to publish');

        $this->actingAs($this->admin)
            ->patch(route('role.website-content.unpublish', ['roleSlug' => 'hospital-admin', 'page' => 'about']))
            ->assertRedirect();

        $page->refresh();
        $this->assertFalse($page->is_published);
        $this->assertSame('Ready to publish', $page->draft_content['hero_eyebrow']);
        $this->assertSame('Ready to publish', $page->published_content['hero_eyebrow']);
        $this->get(route('about'))->assertOk()->assertSeeText('About ZENVORA')->assertDontSeeText('Ready to publish');
    }

    public function test_public_home_uses_published_content_for_home_departments_services_and_contact_only(): void
    {
        WebsitePage::query()->insert([
            ['slug' => 'home', 'draft_content' => json_encode(['hero_eyebrow' => 'Hidden home draft']), 'published_content' => json_encode(['hero_eyebrow' => 'Published home label']), 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'departments', 'draft_content' => json_encode(['heading' => 'Hidden department draft']), 'published_content' => json_encode(['heading' => 'Published department heading']), 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'services', 'draft_content' => json_encode(['heading' => 'Hidden service draft']), 'published_content' => json_encode(['heading' => 'Published services heading']), 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'contact', 'draft_content' => json_encode(['heading' => 'Hidden contact draft']), 'published_content' => json_encode(['heading' => 'Published contact heading']), 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Published home label')
            ->assertSeeText('Published department heading')
            ->assertSeeText('Published services heading')
            ->assertSeeText('Published contact heading')
            ->assertDontSeeText('Hidden home draft')
            ->assertDontSeeText('Hidden department draft')
            ->assertDontSeeText('Hidden service draft')
            ->assertDontSeeText('Hidden contact draft');
    }

    public function test_faq_and_service_card_editors_render_separate_repeatable_fields(): void
    {
        $this->actingAs($this->admin)
            ->get(route('role.website-content.edit', ['roleSlug' => 'hospital-admin', 'page' => 'home']))
            ->assertOk()
            ->assertSeeText('Question')
            ->assertSeeText('Answer')
            ->assertSee('x-model="item.question"', false)
            ->assertSee('x-model="item.answer"', false)
            ->assertSee('items.push', false)
            ->assertSeeText('Remove item')
            ->assertDontSee('&quot;question&quot;', false);

        $this->actingAs($this->admin)
            ->get(route('role.website-content.edit', ['roleSlug' => 'hospital-admin', 'page' => 'services']))
            ->assertOk()
            ->assertSeeText('Title')
            ->assertSeeText('Description')
            ->assertSee('x-model="item.title"', false)
            ->assertSee('x-model="item.description"', false)
            ->assertSee('items.push', false);
    }

    public function test_repeatable_faq_and_service_card_fields_save_the_existing_json_array_shape(): void
    {
        $faqs = [
            ['question' => 'How can I book?', 'answer' => 'Use the appointment form.'],
            ['question' => 'Can I select a doctor?', 'answer' => 'Yes, based on availability.'],
        ];
        $cards = [
            ['title' => 'Care', 'description' => 'Coordinated treatment.'],
            ['title' => 'Diagnostics', 'description' => 'Testing and imaging.'],
        ];

        $this->actingAs($this->admin)
            ->put(route('role.website-content.draft.update', ['roleSlug' => 'hospital-admin', 'page' => 'home']), [
                'content' => ['faqs' => json_encode($faqs)],
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->put(route('role.website-content.draft.update', ['roleSlug' => 'hospital-admin', 'page' => 'services']), [
                'content' => ['cards' => json_encode($cards)],
            ])
            ->assertRedirect();

        $this->assertSame($faqs, WebsitePage::query()->where('slug', 'home')->firstOrFail()->draft_content['faqs']);
        $this->assertSame($cards, WebsitePage::query()->where('slug', 'services')->firstOrFail()->draft_content['cards']);
    }

    public function test_newly_published_home_draft_renders_on_public_landing_page_but_draft_only_content_does_not(): void
    {
        $payload = ['content' => ['hero_eyebrow' => 'New ZENVORA landing copy']];

        $this->actingAs($this->admin)
            ->put(route('role.website-content.draft.update', ['roleSlug' => 'hospital-admin', 'page' => 'home']), $payload)
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('New ZENVORA landing copy')
            ->assertSeeText('Intelligent Healthcare');

        $this->actingAs($this->admin)
            ->post(route('role.website-content.publish', ['roleSlug' => 'hospital-admin', 'page' => 'home']))
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('New ZENVORA landing copy');
    }

    public function test_published_faq_json_replaces_the_landing_page_faq_fallback(): void
    {
        $faqs = [
            ['question' => 'Where is the new FAQ?', 'answer' => 'This answer was just published.'],
        ];

        $this->actingAs($this->admin)
            ->put(route('role.website-content.draft.update', ['roleSlug' => 'hospital-admin', 'page' => 'home']), [
                'content' => ['faqs' => json_encode($faqs)],
            ])
            ->assertRedirect();

        $this->get(route('home'))->assertOk()->assertDontSeeText('Where is the new FAQ?');

        $this->actingAs($this->admin)
            ->post(route('role.website-content.publish', ['roleSlug' => 'hospital-admin', 'page' => 'home']))
            ->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeText('Where is the new FAQ?')
            ->assertSeeText('This answer was just published.')
            ->assertDontSeeText('How do I schedule an appointment?');
    }

    public function test_draft_editor_preserves_scroll_and_keeps_publish_actions_after_save(): void
    {
        $editUrl = route('role.website-content.edit', ['roleSlug' => 'hospital-admin', 'page' => 'home']);

        $this->actingAs($this->admin)
            ->get($editUrl)
            ->assertOk()
            ->assertSee('fetch(form.action', false)
            ->assertSee('new FormData(form)', false)
            ->assertDontSee('scrollTo(', false)
            ->assertDontSee('scrollIntoView(', false)
            ->assertSee('data-website-content-validation-errors', false)
            ->assertSeeText('Save Draft')
            ->assertSeeText('Publish Draft');

        $this->put(route('role.website-content.draft.update', ['roleSlug' => 'hospital-admin', 'page' => 'home']), [
            'content' => ['hero_eyebrow' => 'Saved draft keeps my position'],
        ])->assertRedirect($editUrl);

        $this->get($editUrl)
            ->assertOk()
            ->assertSeeText('Draft saved. Public content has not changed.')
            ->assertSeeText('Publish Draft');
    }
}
