<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the session when Hub paused the account or the email is not verified (Hub's webhook keeps these current). */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (! $user->isActive() || ! $user->email_verified_at)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->view('auth.hub-error', [
                'message' => $user->isActive()
                    ? 'Please verify your email in your Anysio account first, then open Anysio Web again.'
                    : 'Your Anysio account is paused. Please contact Anysio support.',
                'actionUrl' => null, 'actionLabel' => null,
            ], 403);
        }

        return $next($request);
    }
}
