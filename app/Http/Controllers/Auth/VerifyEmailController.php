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
        $destination = $request->user()->requiresTemporaryPasswordChange()
            ? route('password.change.form')
            : AdminDashboardAccess::dashboardUrlFor($request->user());

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->to(url()->query($destination, ['verified' => 1]));
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->to(url()->query($destination, ['verified' => 1]));
    }
}
