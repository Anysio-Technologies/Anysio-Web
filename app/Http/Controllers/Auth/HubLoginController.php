<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubException;
use App\Services\Hub\HubSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** "Sign in with Anysio": OAuth 2 authorization code + PKCE with Hub. Web never sees a password. */
class HubLoginController extends Controller
{
    public function __construct(private readonly HubClient $hub) {}

    public function show(): View
    {
        return view('auth.login', ['signupUrl' => config('hub.signup_url')]);
    }

    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put('hub.oauth', ['state' => $state, 'verifier' => $verifier]);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return redirect()->away($this->hub->authorizeUrl($state, $challenge));
    }

    public function callback(Request $request, HubSync $sync): RedirectResponse|Response
    {
        $pending = $request->session()->pull('hub.oauth');
        if (! is_array($pending) || ! hash_equals($pending['state'], (string) $request->query('state'))) {
            return $this->failed('Your sign-in expired. Please try again.');
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->failed('Sign-in was cancelled.');
        }

        try {
            $me = $this->hub->me($this->hub->exchangeCode((string) $request->query('code'), $pending['verifier']));
        } catch (HubException $e) {
            return $this->failed($e->getMessage());
        }

        if (($me['user']['status'] ?? null) !== 'active') {
            return $this->failed('Your Anysio account is paused. Please contact Anysio support.');
        }
        if (empty($me['user']['email_verified_at'])) {
            return $this->failed('Please verify your email in your Anysio account first, then open Anysio Web again.', $this->hub->url('verify-email'), 'Verify my email');
        }

        $user = $sync->syncUser($me['user']);
        $sync->refresh($user, (array) ($me['subscriptions'] ?? []));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Single sign-out: Hub ends its session too, then comes back to our sign-in page.
        return redirect()->away($this->hub->url('sso/logout').'?'.http_build_query(['return_to' => route('login')]));
    }

    /** A page, not a redirect to "login", which would loop straight back to Hub. */
    private function failed(string $message, ?string $actionUrl = null, ?string $actionLabel = null): Response
    {
        return response()->view('auth.hub-error', compact('message', 'actionUrl', 'actionLabel'), 403);
    }
}
