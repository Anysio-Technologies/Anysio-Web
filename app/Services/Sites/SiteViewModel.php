<?php

namespace App\Services\Sites;

/** Read-only facts about a website that layouts may print (always through e()). */
final class SiteViewModel
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $businessType,
        public readonly string $category,
        public readonly string $schemaType,
        public readonly string $country,
        public readonly string $currency,
        public readonly string $locale,
        public readonly string $city,
        public readonly string $initials,
        public readonly string $themeColor,
        public readonly array $lead = [],
        public readonly ?string $claimUrl = null,
        public readonly ?string $themeCssUrl = null,
        // The one address Google should index (own domain, else <name>.anysio.com). Null for previews and demos.
        public readonly ?string $canonicalUrl = null,
        public readonly ?string $googleVerification = null,
        // Look classes on <body>: style-*, header-*, corners-*, font-* (see resources/sites/css/base.css).
        public readonly string $bodyClass = 'site',
        // Anysio's credit link in the footer, and its ad above it.
        public readonly string $productUrl = 'https://anysio.com/products/web',
        public readonly bool $showAd = true,
    ) {}

    /** Turns a root-relative path into a full URL on the canonical address (Open Graph needs full URLs). */
    public function absolute(string $path): string
    {
        return $this->canonicalUrl ? rtrim($this->canonicalUrl, '/').$path : $path;
    }
}
