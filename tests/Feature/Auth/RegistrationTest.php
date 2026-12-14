<?php

namespace Tests\Feature\Auth;

use App\Models\Patient;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
        Notification::assertSentTo(User::first(), VerifyEmail::class);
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
