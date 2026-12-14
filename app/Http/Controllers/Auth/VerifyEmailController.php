<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->to(
                url()->query(AdminDashboardAccess::dashboardUrlFor($request->user()), ['verified' => 1])
            );
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        if ($request->user()->must_change_password) {
            return redirect()
                ->route('profile.edit')
                ->with('warning', 'Please change your temporary password before continuing.');
        }

        return redirect()->to(
            url()->query(AdminDashboardAccess::dashboardUrlFor($request->user()), ['verified' => 1])
        );
    }
}
