<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use App\Services\Appointment\GuestBookingService;
use App\Support\AdminDashboardAccess;
use App\Support\ReCaptcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! ReCaptcha::verify($request->input('recaptcha_token'), 'login')) {
            return back()->withInput($request->only('email'))
                ->withErrors(['recaptcha_token' => 'Security verification failed. Please try again.']);
        }

        $user = $request->validateCredentials();

        if (! $user->hasVerifiedEmail()) {
            $request->authenticate();
            $request->session()->regenerate();

            return redirect()
                ->route('verification.notice')
                ->with('status', 'Please verify your email address before continuing.');
        }

        if ($user->must_change_password) {
            $request->authenticate();
            $request->session()->regenerate();

            return redirect()
                ->route('profile.edit')
                ->with('warning', 'Please change your temporary password before continuing.');
        }

        if ($user->two_factor_enabled) {
            $request->session()->regenerate();
            $request->session()->put('2fa:web:user:id', $user->getKey());

            return redirect()->route('twofactor.verify');
        }

        $request->authenticate();
        $request->session()->regenerate();

        if ($resume = $this->guestAppointmentResumeUrl($request)) {
            return redirect()->to($resume);
        }

        return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function apiLogin(LoginRequest $request)
    {
        $credentials = $request->validated();

        return $this->authService->apiLogin($credentials, $request);
    }

    public function apiLogout(Request $request)
    {
        return $this->authService->apiLogout($request);
    }

    private function guestAppointmentResumeUrl(Request $request): ?string
    {
        $invitation = $request->session()->get(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);

        if (! is_array($invitation)
            || ($invitation['pending_id'] ?? 0) <= 0
            || ($invitation['matched_patient_id'] ?? 0) <= 0
            || ! isset($invitation['nonce_hash'], $invitation['expires_at'])
        ) {
            return null;
        }

        if ((int) $invitation['expires_at'] < now()->timestamp) {
            $request->session()->forget(GuestBookingService::LOGIN_INVITATION_SESSION_KEY);
            return null;
        }

        $nonce = is_string($invitation['nonce'] ?? null) ? (string) $invitation['nonce'] : Str::random(64);
        $request->session()->put(GuestBookingService::LOGIN_INVITATION_SESSION_KEY, [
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
