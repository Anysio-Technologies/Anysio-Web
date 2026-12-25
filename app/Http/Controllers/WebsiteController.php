<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddWebsiteRequest;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubException;
use App\Services\Sites\SiteProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** "My websites": the portal's home, and adding a website with a package code. */
class WebsiteController extends Controller
{
    /**
     * Straight into the designer: a subscription without a website gets one, and a customer with
     * one website goes directly to it. A system admin starts at every customer's websites.
     */
    public function home(Request $request, SiteProvisioner $provisioner): RedirectResponse|View
    {
        $user = $request->user();
        if ($user->is_platform_admin && ! $request->boolean('all')) {
            return redirect()->route('admin.websites.index');
        }
        try {
            $provisioner->ensureSites($user);
        } catch (HubException $e) {
            report($e);
            session()->now('error', $e->getMessage());
        }

        $sites = $user->sites()->with('subscription')->latest()->get();
        if ($sites->isEmpty()) {
            return redirect()->route('websites.create');
        }
        if ($sites->count() === 1 && ! $request->boolean('all')) {
            $site = $sites->first();

            return redirect()->route($site->template ? 'sites.edit' : 'sites.design', $site);
        }

        return view('websites.index', ['sites' => $sites]);
    }

    public function create(Request $request): View
    {
        return view('websites.create', [
            'code' => (string) $request->query('code', ''),
            'first' => ! $request->user()->sites()->exists(),
        ]);
    }

    public function store(AddWebsiteRequest $request, SiteProvisioner $provisioner, HubClient $hub): RedirectResponse
    {
        // Codes are short: slow guessing down (Hub limits this too).
        $key = 'package-code:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['code' => 'Too many tries. Please wait a few minutes.']);
        }
        RateLimiter::hit($key, 600);

        try {
            $site = $provisioner->addWebsite($request->user(), $request->string('code')->trim()->upper()->value(), $request->string('name')->trim()->value(), $request->ip());
        } catch (HubException $e) {
            throw ValidationException::withMessages(['code' => $e->getMessage()]);
        }

        return redirect()->route('sites.design', $site);
    }
}
