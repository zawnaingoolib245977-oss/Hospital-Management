<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ForcePasswordChangeController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->requiresTemporaryPasswordChange()) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        return view('auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->requiresTemporaryPasswordChange()) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        $validated = $request->validateWithBag('forcePasswordChange', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $request->session()->forget('active_role_id');

        return redirect()
            ->to(AdminDashboardAccess::dashboardUrlFor($user->fresh()))
            ->with('status', 'password-updated');
    }
}
