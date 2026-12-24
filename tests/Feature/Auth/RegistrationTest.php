<?php

namespace Tests\Feature\Auth;

use App\Models\Patient;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        config(['services.recaptcha.site_key' => 'registration-test-site-key']);
        $response = $this->get('/register');

        $response->assertStatus(200)
            ->assertSee('id="regForm"', false)
            ->assertSee('id="terms-client-error"', false)
            ->assertSee('event.preventDefault()', false)
            ->assertSee('recaptcha:before-submit', false)
            ->assertSee('finalValidationEvent', false)
            ->assertDontSee("old('password')", false)
            ->assertDontSee("old('password_confirmation')", false);
    }

    public function test_new_users_can_register(): void
    {
        Event::fake();
        Redis::shouldReceive('setex')
            ->once()
            ->with('register:web:test@example.com', 3600, Mockery::on(function (string $payload): bool {
                $pending = json_decode($payload, true);

                return is_array($pending)
                    && ($pending['name'] ?? null) === 'Test User'
                    && ($pending['email'] ?? null) === 'test@example.com'
                    && Hash::check('ValidPassword123!', (string) ($pending['password'] ?? ''));
            }));
        Redis::shouldReceive('del')->twice();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!',
            'terms' => '1',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('register.otp', absolute: false));
    }

    public function test_registration_backend_rejects_missing_terms_without_flashing_passwords(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Terms Required User',
            'email' => 'terms-required@example.com',
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors('terms')
            ->assertSessionHas('_old_input.name', 'Terms Required User')
            ->assertSessionHas('_old_input.email', 'terms-required@example.com')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'terms-required@example.com']);
    }

    public function test_other_server_validation_errors_restore_only_safe_registration_fields(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Safe Old Input User',
            'email' => 'not-an-email',
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!',
            'terms' => '1',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors('email')
            ->assertSessionHas('_old_input.name', 'Safe Old Input User')
            ->assertSessionHas('_old_input.email', 'not-an-email')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');
    }

    public function test_public_registration_cannot_assign_roles_or_permissions(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'member@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'super-admin',
            'roles' => ['super-admin'],
            'permissions' => ['manage users', 'manage roles', 'manage permissions'],
        ])->assertRedirect(route('home', absolute: false));

        $user = User::query()->where('email', 'member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasAnyRole());
        $this->assertTrue($user->getAllPermissions()->isEmpty());
    }

    public function test_new_users_can_register_as_linked_patients(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('register.otp'));
        $this->assertGuest();

        $pending = json_decode(Redis::get('register:web:test@example.com'), true);
        $pending['otp_hash'] = Hash::make('123456');
        Redis::setex('register:web:test@example.com', 3600, json_encode($pending));

        $user = app(RegistrationService::class)->verifyWebCode('test@example.com', '123456');

        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->hasRole('Patient'));
        $this->assertDatabaseHas('patients', [
            'user_id' => $user->id,
            'email' => 'test@example.com',
        ]);
    }

    public function test_public_registration_cannot_assign_administrative_roles_or_permissions(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'New Member',
            'email' => 'member@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
            'role' => 'super-admin',
            'roles' => ['super-admin'],
            'permissions' => ['manage users', 'manage roles', 'manage permissions'],
        ])->assertRedirect(route('register.otp'));

        $pending = json_decode(Redis::get('register:web:member@example.com'), true);
        $pending['otp_hash'] = Hash::make('654321');
        Redis::setex('register:web:member@example.com', 3600, json_encode($pending));

        $user = app(RegistrationService::class)->verifyWebCode('member@example.com', '654321');

        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->hasRole('Patient'));
        $this->assertFalse($user->hasRole('super-admin'));
        $this->assertFalse($user->can('manage users'));
        $this->assertDatabaseHas('patients', [
            'user_id' => $user->id,
            'email' => 'member@example.com',
        ]);
    }

    public function test_web_otp_links_existing_unlinked_patient_record(): void
    {
        Notification::fake();

        $patient = Patient::create([
            'patient_code' => 'PT-LINK-WEB-OTP',
            'full_name' => 'Linked Patient',
            'email' => 'linked@example.com',
        ]);

        $this->post('/register', [
            'name' => 'Linked Patient',
            'email' => 'linked@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ])->assertRedirect(route('register.otp'));

        $pending = json_decode(Redis::get('register:web:linked@example.com'), true);
        $pending['otp_hash'] = Hash::make('111222');
        Redis::setex('register:web:linked@example.com', 3600, json_encode($pending));

        $user = app(RegistrationService::class)->verifyWebCode('linked@example.com', '111222');

        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->hasRole('Patient'));
        $this->assertSame($user->id, $patient->fresh()->user_id);
    }
}
