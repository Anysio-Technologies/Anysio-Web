<?php

namespace App\Rules;

use App\Models\SiteDomain;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A customer's own domain: a real public host name that is not Anysio's and not used by another website. */
class CustomDomain implements ValidationRule
{
    private const HOST = '/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

    public function __construct(private readonly ?string $ignoreSiteId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = is_string($value) ? $value : '';
        if (preg_match(self::HOST, $host) !== 1) {
            $fail('Enter a domain like mybusiness.com or www.mybusiness.com, without https://.');

            return;
        }
        $ours = array_filter([config('sites.public_domain'), config('app.portal_host'), 'anysio.com']);
        foreach ($ours as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                $fail('This is an Anysio address. Use the website address setting for '.config('sites.public_domain').' names.');

                return;
            }
        }
        $twin = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.'.$host;
        $taken = SiteDomain::whereIn('host', [$host, $twin])
            ->when($this->ignoreSiteId, fn ($q) => $q->where('site_id', '!=', $this->ignoreSiteId))->exists();
        if ($taken) {
            $fail('This domain is already connected to another website.');
        }
    }

    /** "https://WWW.MyBusiness.com/" -> "www.mybusiness.com" (international names become punycode). */
    public static function normalize(?string $input): string
    {
        $host = strtolower(trim((string) $input));
        $host = (string) preg_replace('#^[a-z]+://#', '', $host);
        $host = rtrim(explode('/', $host)[0], '.');
        $host = (string) preg_replace('/:\d+$/', '', $host);
        if ($host !== '' && preg_match('/[^\x20-\x7e]/', $host) && function_exists('idn_to_ascii')) {
            $host = (string) idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        }

        return $host;
    }
}
