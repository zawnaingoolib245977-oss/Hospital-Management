<?php

namespace Tests\Feature\Auth;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_registration_pages_render_the_google_sign_in_button(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('href="'.route('google').'"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee('href="'.route('google').'"', false);
    }

    public function test_google_redirect_starts_socialite_authorization(): void
    {
        $this->configureGoogle();
        $driver = \Mockery::mock(Provider::class);
        $driver->shouldReceive('redirect')->once()->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->get(route('google'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_google_callback_logs_in_an_existing_active_account(): void
    {
        $this->configureGoogle();
        $user = User::factory()->create(['email' => 'existing.patient@example.test']);
        $user->assignRole(Role::firstOrCreate(['name' => 'Patient', 'guard_name' => 'web']));
        $this->mockGoogleUser('existing.patient@example.test', 'Existing Patient');

        $this->get(route('google.callback'))
            ->assertRedirect(route('home', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_google_callback_registers_a_verified_email_as_a_patient_account(): void
    {
        $this->configureGoogle();
        $this->mockGoogleUser('new.patient@example.test', 'New Patient');

        $this->get(route('google.callback'))
            ->assertRedirect(route('home', absolute: false));

        $user = User::query()->where('email', 'new.patient@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('Patient'));
        $this->assertSame('New Patient', $user->patientRecord()->value('full_name'));
        $this->assertSame(1, Patient::query()->where('user_id', $user->id)->count());
    }

    public function test_google_callback_rejects_an_unverified_email(): void
    {
        $this->configureGoogle();
        $this->mockGoogleUser('unverified@example.test', 'Unverified User', false);

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');

        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.test']);
        $this->assertGuest();
    }

    public function test_google_redirect_shows_a_clear_error_when_credentials_are_missing(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);
        config()->set('services.google.redirect', null);

        $this->get(route('google'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('oauth');
    }

    private function configureGoogle(): void
    {
        config()->set('services.google.client_id', 'test-client-id');
        config()->set('services.google.client_secret', 'test-client-secret');
        config()->set('services.google.redirect', route('google.callback'));
    }

    private function mockGoogleUser(string $email, string $name, bool $verified = true): void
    {
        $providerUser = (new SocialiteUser)
            ->map([
                'id' => 'google-'.sha1($email),
                'name' => $name,
                'nickname' => $name,
                'email' => $email,
                'avatar' => null,
            ])
            ->setRaw(['verified_email' => $verified]);

        $driver = \Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($providerUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);
    }
}
