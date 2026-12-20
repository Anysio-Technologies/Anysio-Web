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
    ) {}
}
