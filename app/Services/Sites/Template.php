<?php

namespace App\Services\Sites;

/**
 * One website design: resources/sites/templates/<slug>/ with index.php (layout), site.json (fields with
 * defaults, theme) and assets/. The 50 demo sites are the first templates.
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
}
