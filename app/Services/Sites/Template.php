<?php

namespace App\Services\Sites;

/**
 * One website design: resources/sites/templates/<slug>/ with site.json (sample content as fields with
 * defaults, and "design": look and starting sections) and assets/ (colours in css/theme.css, pictures in img/).
 * The sample business is made up; "sources" says whose website the look was first drawn for, and is never shown.
 * The 50 demo sites are the first designs. Pages are drawn by the shared renderer, never by design code.
 */
final class Template
{
    /** @param array<string, mixed> $data site.json */
    public function __construct(public readonly string $directory, public readonly array $data) {}

    public function slug(): string
    {
        return $this->data['slug'];
    }

    public function name(): string
    {
        return $this->data['name'];
    }

    public function businessType(): string
    {
        return $this->data['business_type'];
    }

    public function category(): string
    {
        return $this->data['category'];
    }

    public function color(): string
    {
        return $this->data['theme']['color'] ?? '#1f4e79';
    }

    /** @return array<string, array<string, mixed>> field key => definition */
    public function fields(): array
    {
        return $this->data['fields'];
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        $out = [];
        foreach ($this->fields() as $key => $field) {
            if (array_key_exists('default', $field)) {
                $out[$key] = $field['default'];
            }
        }

        return $out;
    }

    /** The template's own colour tokens (assets/css/theme.css), used as the starting theme. */
    public function themeTokens(): array
    {
        $css = (string) @file_get_contents($this->directory.'/assets/css/theme.css');
        preg_match_all('/--c-(primary|accent):\s*(#[0-9a-fA-F]{6})\s*;/', $css, $m, PREG_SET_ORDER);
        $tokens = [];
        foreach ($m as [, $name, $value]) {
            $tokens[$name] = strtolower($value);
        }

        return $tokens;
    }

    /** The design's look and starting sections (site.json "design"). */
    public function design(): array
    {
        return (array) ($this->data['design'] ?? []);
    }

    /** Whether the design ships a picture at assets/<path> (e.g. img/hero.svg). */
    public function hasAsset(string $path): bool
    {
        return preg_match('#^img/[a-z0-9][a-z0-9_-]*\.(svg|png|jpe?g|webp)$#', $path) === 1 && is_file($this->directory.'/assets/'.$path);
    }
}
