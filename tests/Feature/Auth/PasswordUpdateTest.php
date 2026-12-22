<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->followingRedirects()
            ->actingAs($user)
            ->from('/profile?tab=overview')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertOk()
            ->assertSeeText('Password Updated Successfully')
            ->assertSeeText('Your password has been changed successfully.')
            ->assertDontSeeText('password-updated')
            ->assertDontSeeText('Saved.')
            ->assertSee('id="password-update-section"', false)
            ->assertSee('id="password-update-success"', false)
            ->assertSee("sessionStorage.setItem('profile-password-scroll-y'", false)
            ->assertSee("window.scrollTo({ top: previousScrollY, left: 0, behavior: 'instant' })", false)
            ->assertDontSee('requestAnimationFrame', false)
            ->assertDontSee('scrollIntoView', false)
            ->assertDontSee('autofocus', false);

        $renderedHtml = $response->getContent();
        $this->assertLessThan(
            strpos($renderedHtml, 'id="update_password_current_password"'),
            strpos($renderedHtml, 'id="password-update-success"'),
            'The success alert must be rendered above the password form fields.',
        );
        $this->assertStringContainsString("activeTab: 'profile'", $renderedHtml);

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');
    }
}
