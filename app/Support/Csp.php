<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/** Strict security headers for rendered websites: no inline styles, scripts only with this page's nonce. */
final class Csp
{
    public static function nonce(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function apply(Response $response, string $nonce, bool $frameable = false): Response
    {
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'none'",
            "style-src 'self'",
            "img-src 'self' data:",
            "script-src 'nonce-{$nonce}'",
            "base-uri 'none'",
            "form-action 'none'",
            // Only the designer's own preview may show a website in a frame.
            'frame-ancestors '.($frameable ? "'self'" : "'none'"),
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        if (! $frameable) {
            $response->headers->set('X-Frame-Options', 'DENY');
        }

        return $response;
    }
}
