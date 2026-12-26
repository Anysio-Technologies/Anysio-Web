<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\SiteDomain;
use App\Rules\CustomDomain;
use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use App\Services\Sites\ThemeCss;
use App\Support\Csp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** What visitors get at <name>.anysio.com. No session, no cookies, strict CSP. */
class PublicSiteController extends Controller
{
    /** <name>.anysio.com. Once the customer's own domain works, visitors and Google are sent there (301). */
    public function show(string $subdomain, SiteRenderer $renderer): Response|RedirectResponse
    {
        $site = Site::with(['subscription', 'domain'])->where('subdomain', strtolower($subdomain))->first();
        if ($site?->domain?->isReady() && $site->isPublished() && $site->canBeLive()) {
            return redirect()->away($site->domain->url().'/', 301);
        }

        return $this->render($site, $renderer);
    }

    /** The customer's own domain (any host that is not the portal or an anysio name). */
    public function showOwnDomain(Request $request, SiteRenderer $renderer): Response|RedirectResponse
    {
        $domain = SiteDomain::serving($request->getHost())->with(['site.subscription', 'site.domain'])->first();
        if ($domain?->isReady() && $domain->host !== strtolower($request->getHost())) {
            return redirect()->away($domain->url().'/', 301); // www. and bare domain: one address for Google
        }

        return $this->render($domain?->site, $renderer);
    }

    public function robots(Request $request, ?string $subdomain = null): Response
    {
        $site = $this->siteFor($request, $subdomain);
        $body = $site?->isPublished() && $site->canBeLive()
            ? "User-agent: *\nAllow: /\nSitemap: ".$site->publicUrl()."/sitemap.xml\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /** One page per website for now: its home page, dated by the last publish. */
    public function sitemap(Request $request, ?string $subdomain = null): Response
    {
        $site = $this->siteFor($request, $subdomain);
        abort_unless($site?->isPublished() && $site->canBeLive(), 404);

        return response()->view('sites.public.sitemap', ['site' => $site], 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    /**
     * Asked by the web server (Caddy on-demand TLS) before it gets an HTTPS certificate for a host:
     * yes only for verified own domains, so nobody can make us issue certificates for other names.
     */
    public function tlsAsk(Request $request): Response
    {
        abort_unless(in_array($request->ip(), config('sites.custom_domains.tls_ask_ips'), true), 403);
        $host = CustomDomain::normalize((string) $request->query('domain'));

        return response('', $host !== '' && SiteDomain::serving($host)->exists() ? 200 : 404);
    }

    /** Our own question (sites:connect-domains) whether a domain already reaches this app over HTTPS. */
    public function domainCheck(Request $request): Response
    {
        $domain = SiteDomain::serving($request->getHost())->firstOrFail();

        return response($domain->id, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
    }

    private function siteFor(Request $request, ?string $subdomain): ?Site
    {
        return $subdomain !== null
            ? Site::with(['subscription', 'domain'])->where('subdomain', strtolower($subdomain))->first()
            : SiteDomain::serving($request->getHost())->with(['site.subscription', 'site.domain'])->first()?->site;
    }

    private function render(?Site $site, SiteRenderer $renderer): Response
    {
        if (! $site || ! $site->isPublished()) {
            return $this->page('sites.public.missing', 404);
        }
        // Free month not started, or over and not paid yet (or paused): the website is off.
        if (! $site->canBeLive()) {
            return $this->page('sites.public.unavailable', 503, ['name' => $site->published['name'] ?? $site->name])
                ->header('Retry-After', '86400');
        }

        $nonce = Csp::nonce();

        return Csp::apply(response($renderer->published($site, $nonce)), $nonce)
            ->header('Cache-Control', 'public, max-age=60');
    }

    /** CSS, SVG and image files of a design, e.g. /site-assets/sarah-guest-house/css/site.css. */
    public function asset(string $template, string $path, TemplateCatalog $templates): BinaryFileResponse
    {
        abort_unless($templates->exists($template) && preg_match('#^(css|img)/[a-z0-9][a-z0-9_-]*\.(css|svg|png|jpe?g|webp)$#', $path), 404);
        $file = config('sites.templates_path').'/'.$template.'/assets/'.$path;
        abort_unless(is_file($file), 404);

        $type = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'css' => 'text/css; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return response()->file($file, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
            // An SVG opened on its own runs no script.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }

    /** The customer's own colours (see ThemeCss). */
    public function theme(string $primary, string $accent): Response
    {
        return response(ThemeCss::css('#'.strtolower($primary), '#'.strtolower($accent)), 200, [
            'Content-Type' => 'text/css; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function page(string $view, int $status, array $data = []): Response
    {
        $nonce = Csp::nonce();

        return Csp::apply(response()->view($view, $data + ['nonce' => $nonce], $status), $nonce);
    }
}
