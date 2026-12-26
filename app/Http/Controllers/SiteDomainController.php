<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteDomainRequest;
use App\Models\Site;
use App\Services\Sites\Builder\SitePages;
use App\Services\Sites\DnsLookup;
use App\Services\Sites\FreeMonthGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Connecting the customer's own domain (e.g. mybusiness.com) and the Google Search Console code. */
class SiteDomainController extends Controller
{
    public function store(StoreSiteDomainRequest $request, Site $site): RedirectResponse
    {
        // Changing the domain starts the check again with a new code.
        $site->domain()->delete();
        $site->domain()->create([
            'host' => $request->validated('host'),
            'verification_token' => Str::lower(Str::random(32)),
        ]);

        return back()->with('tab', 'publish')->with('status', 'Domain added. Add the DNS records shown, then press Check DNS.');
    }

    public function verify(Site $site, DnsLookup $dns, FreeMonthGuard $freeMonth, SitePages $pages): RedirectResponse
    {
        $this->authorize('update', $site);
        $domain = $site->domain;
        abort_unless($domain, 404);

        $found = in_array($domain->txtValue(), array_map('trim', $dns->txt($domain->txtName())), true);
        if ($found && $site->isPublished()) {
            // The domain is live at once.
            $freeMonth->check($site, (array) ($pages->published($site)['page']['settings'] ?? []), [...$site->publicHosts(), $domain->host]);
        }
        // On cPanel the domain still has to be added and get its certificate (sites:connect-domains).
        $readyAt = config('sites.cpanel.document_root') === '' ? now() : null;
        $domain->forceFill([
            'last_checked_at' => now(),
            'verified_at' => $found ? ($domain->verified_at ?? now()) : null,
            'ready_at' => $found ? ($domain->ready_at ?? $readyAt) : null,
        ])->save();

        if (! $found) {
            throw ValidationException::withMessages([
                'host' => 'The TXT record was not found yet. DNS changes can take up to a few hours; check again later.',
            ])->errorBag('domain');
        }

        if (! $domain->isReady()) {
            return back()->with('tab', 'publish')->with('status', $domain->host.' is yours. We are setting up its HTTPS certificate; your website keeps its current address until it is ready.');
        }

        return back()->with('tab', 'publish')->with('status', $domain->host.' is connected. Visitors to '.preg_replace('#^https?://#', '', (string) $site->subdomainUrl()).' are now sent there.');
    }

    public function destroy(Site $site): RedirectResponse
    {
        $this->authorize('view', $site);
        $site->domain()->delete();

        return back()->with('tab', 'publish')->with('status', 'Your own domain was removed. Your website is back at '.$site->subdomainUrl());
    }

    public function updateGoogle(Request $request, Site $site): RedirectResponse
    {
        $this->authorize('update', $site);
        $data = $request->validateWithBag('google', [
            // The content="..." part of Search Console's HTML tag, or the whole tag pasted in.
            'google_verification' => ['nullable', 'string', 'max:300'],
        ]);
        $code = trim((string) ($data['google_verification'] ?? ''));
        if (preg_match('/content=["\']([^"\']+)["\']/', $code, $m)) {
            $code = $m[1];
        }
        if ($code !== '' && preg_match('/^[A-Za-z0-9_-]{10,100}$/', $code) !== 1) {
            throw ValidationException::withMessages(['google_verification' => 'Paste the code from Google Search Console\'s "HTML tag" option.'])->errorBag('google');
        }
        $site->update(['google_verification' => $code ?: null]);

        return back()->with('tab', 'publish')->with('status', $code ? 'Saved. Publish, then press Verify in Google Search Console.' : 'Google code removed.');
    }
}
