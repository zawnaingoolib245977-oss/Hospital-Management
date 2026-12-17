<?php

namespace Tests\Feature;

use App\Support\ReCaptcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReCaptchaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);
    }

    public function test_token_must_pass_google_score_and_action_checks(): void
    {
        Http::fake([
            'www.google.com/*' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'login',
            ]),
        ]);

        $this->assertTrue(ReCaptcha::verify('valid-token', 'login'));
        $this->assertFalse(ReCaptcha::verify('valid-token', 'register'));

        Http::assertSentCount(2);
    }

    public function test_token_without_action_is_rejected(): void
    {
        Http::fake([
            'www.google.com/*' => Http::response([
                'success' => true,
                'score' => 0.9,
            ]),
        ]);

        $this->assertFalse(ReCaptcha::verify('valid-token', 'login'));
    }

    public function test_public_guest_booking_requires_and_verifies_recaptcha(): void
    {
        $this->postJson(route('guest.appointments.booking.submit'), [])
            ->assertUnprocessable()
            ->assertJsonPath('reason_code', 'recaptcha_failed');

        Http::fake([
            'www.google.com/*' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'guest_booking_submit',
            ]),
        ]);

        $this->postJson(route('guest.appointments.booking.submit'), [
            'recaptcha_token' => 'valid-token',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['doctor_profile_id']);

        Http::assertSent(fn (Request $request): bool => $request['response'] === 'valid-token');
    }

    public function test_guest_and_public_layouts_load_recaptcha_for_auth_and_booking_forms(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-recaptcha-action="login"', false)
            ->assertSee('google.com/recaptcha/api.js?render=test-site-key', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('window.zenvoraRecaptchaToken', false)
            ->assertSee('id="bookingForm"', false);
    }
}
