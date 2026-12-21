<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Appointment\GuestBookingService;
use App\Services\RegistrationService;
use App\Support\AdminDashboardAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class OAuthController extends Controller
{
    public function redirectToGoogle()
    {
        if (! $this->googleIsConfigured()) {
            return $this->googleConfigurationError();
        }

        try {
            return Socialite::driver('google')->redirect();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['oauth' => 'Google sign-in could not be started. Please try again.']);
        }
    }

    public function handleGoogleCallback()
    {
        if (! $this->googleIsConfigured()) {
            return $this->googleConfigurationError();
        }

        try {
            return $this->loginOrRegister(Socialite::driver('google')->user(), 'google');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['oauth' => 'Google sign-in could not be completed. Please try again.']);
        }
    }

    public function redirectToGithub()
    {
        return Socialite::driver('github')->redirect();
    }

    public function handleGithubCallback()
    {
        try {
            return $this->loginOrRegister(Socialite::driver('github')->user(), 'github');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['oauth' => 'GitHub sign-in could not be completed. Please try again.']);
        }
    }

    private function loginOrRegister($providerUser, string $provider)
    {
        if (! is_string($providerUser->email) || trim($providerUser->email) === '') {
            return redirect()->route('login')
                ->withErrors(['oauth' => 'This provider account did not return an email address.']);
        }

        $email = strtolower(trim($providerUser->email));

        if ($provider === 'google' && data_get($providerUser->getRaw(), 'verified_email') !== true) {
            return redirect()->route('login')
                ->withErrors(['oauth' => 'Google must verify your email address before you can continue.']);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            if (! $user->is_active) {
                return redirect()->route('login')
                    ->withErrors(['oauth' => 'This account is inactive. Contact the hospital administrator.']);
            }

            if ($user->requiresTemporaryPasswordChange()) {
                return redirect()->route('login')
                    ->withErrors(['oauth' => 'Sign in with your temporary password before using Google sign-in.']);
            }

            if ($provider === 'google' && ! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $action = 'login';
        } elseif ($provider === 'google') {
            $name = trim((string) ($providerUser->name ?: $providerUser->nickname));
            $user = app(RegistrationService::class)->registerVerifiedOAuthUser($name, $email);

            if (! $user) {
                return redirect()->route('login')
                    ->withErrors(['oauth' => 'This email is already linked to an account that cannot be registered again.']);
            }

            $action = 'register';
        } else {
            $user = User::query()->create([
                'name' => $providerUser->name ?? $providerUser->nickname ?? Str::before($email, '@'),
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'email_verified_at' => now(),
            ]);
            $action = 'register';
        }

        session([
            'login_method' => $provider,
            'login_action' => $action,
        ]);

        if ($user->two_factor_enabled) {
            session()->regenerate();
            session(['2fa:web:user:id' => $user->getKey()]);

            return redirect()->route('twofactor.verify');
        }

        Auth::login($user);
        session()->regenerate();

        if ($resume = $this->guestAppointmentResumeUrl()) {
            return redirect()->to($resume);
        }

        return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
    }

    private function googleIsConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function googleConfigurationError()
    {
        return redirect()->route('login')
            ->withErrors(['oauth' => 'Google sign-in is not configured. Please contact the administrator.']);
    }

    private function guestAppointmentResumeUrl(): ?string
    {
        $invitation = session()->get(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);

        if (! is_array($invitation)
            || ($invitation['pending_id'] ?? 0) <= 0
            || ($invitation['matched_patient_id'] ?? 0) <= 0
            || ! isset($invitation['nonce_hash'], $invitation['expires_at'])
        ) {
            return null;
        }

        if ((int) $invitation['expires_at'] < now()->timestamp) {
            session()->forget(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);

            return null;
        }

        $nonce = is_string($invitation['nonce'] ?? null) ? (string) $invitation['nonce'] : Str::random(64);
        session()->put(GuestBookingService::LOGIN_INVITATION_SESSION_KEY, [
            'pending_id' => (int) $invitation['pending_id'],
            'matched_patient_id' => (int) $invitation['matched_patient_id'],
            'nonce' => $nonce,
            'nonce_hash' => hash('sha256', $nonce),
            'expires_at' => (int) $invitation['expires_at'],
        ]);

        return URL::signedRoute('guest.appointments.login.resume', [
            'pendingId' => (int) $invitation['pending_id'],
            'nonce' => $nonce,
        ], now()->createFromTimestamp((int) $invitation['expires_at']));
    }
}
