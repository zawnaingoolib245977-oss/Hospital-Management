<?php

namespace App\Http\Middleware;

use App\Support\ReCaptcha;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyRecaptcha
{
    public function handle(Request $request, Closure $next, string $action): Response
    {
        if (ReCaptcha::verify($request->input('recaptcha_token'), $action)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Security verification failed. Please try again.',
                'reason_code' => 'recaptcha_failed',
            ], 422);
        }

        return back()
            ->withInput($request->except('recaptcha_token'))
            ->withErrors(['recaptcha_token' => 'Security verification failed. Please try again.']);
    }
}
