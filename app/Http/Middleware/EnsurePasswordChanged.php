<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->requiresTemporaryPasswordChange()) {
            if ($request->routeIs(
                'password.change.form',
                'password.change.update',
                'logout',
                'verification.notice',
                'verification.verify',
                'verification.send'
            )) {
                return $next($request);
            }

            return redirect()->route('password.change.form');
        }

        return $next($request);
    }
}
