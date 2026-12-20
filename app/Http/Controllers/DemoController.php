<?php

namespace App\Http\Controllers;

use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use App\Support\Csp;
use Illuminate\Http\Response;

/** The demo website Anysio prepared for a business, with the "Demo" bar and a "Start my free month" link. */
class DemoController extends Controller
{
    public function __invoke(string $template, TemplateCatalog $templates, SiteRenderer $renderer): Response
    {
        abort_unless($templates->exists($template), 404);
        $nonce = Csp::nonce();

        return Csp::apply(response($renderer->demo($template, $nonce, config('hub.signup_url'))), $nonce, frameable: true)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
