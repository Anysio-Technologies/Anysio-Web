<?php

namespace App\Services\Sites;

/**
 * The customer's own colours. Served as a tiny stylesheet from /site-theme/<primary>-<accent>.css, so pages keep a
 * strict Content Security Policy with no inline styles. The address holds only two checked hex colours.
 */
final class ThemeCss
{
    public const HEX = '/^#[0-9a-f]{6}$/';

    /** @param array{primary?: string, accent?: string} $theme  @param array<string, string> $defaults */
    public static function url(array $theme, array $defaults): ?string
    {
        $primary = self::color($theme['primary'] ?? null) ?? ($defaults['primary'] ?? null);
        $accent = self::color($theme['accent'] ?? null) ?? ($defaults['accent'] ?? null);
        if (! $primary || ! $accent || ($primary === ($defaults['primary'] ?? null) && $accent === ($defaults['accent'] ?? null))) {
            return null; // the design's own colours: nothing to add
        }

        return '/site-theme/'.substr($primary, 1).'-'.substr($accent, 1).'.css';
    }

    public static function color(mixed $value): ?string
    {
        $value = is_string($value) ? strtolower(trim($value)) : '';

        return preg_match(self::HEX, $value) === 1 ? $value : null;
    }

    public static function css(string $primary, string $accent): string
    {
        $vars = [
            '--c-primary' => $primary, '--c-on-primary' => self::onColor($primary),
            '--c-accent' => $accent, '--c-on-accent' => self::onColor($accent),
            '--c-hero-from' => self::shade($primary, 0.55), '--c-hero-to' => $primary, '--c-on-hero' => '#ffffff',
        ];
        $lines = array_map(fn ($k, $v) => "  {$k}: {$v};", array_keys($vars), $vars);

        return ":root {\n".implode("\n", $lines)."\n}\n";
    }

    /** Black or white text, whichever reads better on this colour (WCAG relative luminance). */
    public static function onColor(string $hex): string
    {
        [$r, $g, $b] = array_map(function (string $c) {
            $c = hexdec($c) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));
        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return $luminance > 0.179 ? '#111111' : '#ffffff';
    }

    private static function shade(string $hex, float $factor): string
    {
        return '#'.implode('', array_map(
            fn (string $c) => str_pad(dechex((int) round(hexdec($c) * $factor)), 2, '0', STR_PAD_LEFT),
            str_split(substr($hex, 1), 2)
        ));
    }
}
