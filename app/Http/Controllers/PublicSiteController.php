<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use App\Services\Sites\ThemeCss;
use App\Support\Csp;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** What visitors get at <name>.anysio.com. No session, no cookies, strict CSP. */
class PublicSiteController extends Controller
{
    public function show(string $subdomain, SiteRenderer $renderer): Response
    {
        $site = Site::with('subscription')->where('subdomain', strtolower($subdomain))->first();

        if (! $site || ! $site->isPublished()) {
            return $this->page('sites.public.missing', 404);
        }
        // Free month over and not paid yet (or paused): the website is off until the invoice is paid.
        if (! $site->isUsable()) {
            return $this->page('sites.public.unavailable', 503, ['name' => $site->published['name'] ?? $site->name])
                ->header('Retry-After', '86400');
        }

        $nonce = Csp::nonce();

        return Csp::apply(response($renderer->published($site, $nonce)), $nonce)
            ->header('Cache-Control', 'public, max-age=60');
    }

    public function robots(string $subdomain): Response
    {
        $published = Site::where('subdomain', strtolower($subdomain))->whereNotNull('published')->exists();

        return response($published ? "User-agent: *\nAllow: /\n" : "User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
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
