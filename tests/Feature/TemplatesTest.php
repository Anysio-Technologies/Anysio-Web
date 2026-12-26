<?php

namespace Tests\Feature;

use App\Services\Sites\Builder\DesignPreset;
use App\Services\Sites\Builder\PageSchema;
use App\Services\Sites\Builder\SectionLibrary;
use App\Services\Sites\SiteRenderer;
use App\Services\Sites\TemplateCatalog;
use Tests\TestCase;

/** Every design renders cleanly, keeps the strict CSP rules and escapes whatever a customer types. */
class TemplatesTest extends TestCase
{
    public function test_every_design_renders_safely_with_hostile_content(): void
    {
        $catalog = app(TemplateCatalog::class);
        $renderer = app(SiteRenderer::class);
        $templates = $catalog->all();
        $this->assertCount(50, $templates);
        $evil = '"><script>alert(1)</script><img src=x onerror=alert(2)>';

        // Every block type, every layout, every field hostile, on top of the design's own sections.
        $hostileProps = function (array $fields) use ($evil): array {
            $props = [];
            foreach ($fields as $key => $field) {
                $props[$key] = match ($field['type']) {
                    'list' => [is_string($field['item']) ? $evil : array_map(fn () => $evil, $field['item'])],
                    'richtext' => '<p>safe</p>',
                    'action' => ['label' => $evil, 'to' => 'https://example.com/"><script>alert(1)</script>'],
                    'toggle' => true,
                    default => $evil,
                };
            }

            return $props;
        };
        $extra = [];
        foreach (SectionLibrary::all() as $type => $def) {
            foreach (array_keys($def['variants']) as $variant) {
                foreach (['plain', 'dark'] as $bg) {
                    $extra[] = ['id' => "{$type}-{$variant}-{$bg}", 'type' => $type, 'variant' => $variant, 'bg' => $bg, 'align' => 'center',
                        'menu' => $evil, 'hidden' => false, 'props' => $hostileProps($def['fields'])];
                }
            }
        }

        set_error_handler(fn ($no, $msg, $file, $line) => throw new \ErrorException($msg, 0, $no, $file, $line));
        try {
            foreach ($templates as $template) {
                $flat = [];
                foreach ($template->fields() as $key => $field) {
                    $flat[$key] = match ($field['type']) {
                        'list' => [is_string($field['item']) ? $evil : array_map(fn () => $evil, $field['item'])],
                        'richtext' => '<p>safe</p>',
                        default => $evil,
                    };
                }
                $page = app(DesignPreset::class)->build($template, $flat);
                $page['sections'] = array_merge($page['sections'], $extra);
                $page['settings'] = $hostileProps(PageSchema::settingsFields());
                $page['theme'] = ['style' => $evil, 'header' => $evil, 'logo_at' => $evil, 'menu_at' => $evil, 'logo_size' => $evil, 'brand_text' => $evil, 'header_button' => $evil, 'corners' => 'round', 'font' => $evil];

                $live = $renderer->render($template->slug(), $evil, $page, 'nonce123');
                $this->assertStringNotContainsString('<script>alert', $live, $template->slug());
                $this->assertStringNotContainsString('<img src=x', $live, $template->slug());
                $this->assertStringNotContainsString('style="', $live, $template->slug().' has an inline style');
                $this->assertStringNotContainsString('Demo prepared by Anysio', $live);
                $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*nonce="nonce123")/', $live, $template->slug().' has a script without the nonce');

                $demo = $renderer->demo($template->slug(), 'nonce123', 'https://hub.example/register/web');
                $this->assertStringContainsString('Demo prepared by Anysio', $demo);
                $this->assertStringContainsString('noindex', $demo);
            }
        } finally {
            restore_error_handler();
        }
    }

    public function test_sample_businesses_are_made_up(): void
    {
        $templates = app(TemplateCatalog::class)->all();
        $names = array_map(fn ($t) => $t->name(), $templates);
        $this->assertCount(count($templates), array_unique($names));

        foreach ($templates as $template) {
            $sample = $template->defaults();
            $shown = json_encode([$template->name(), $sample, $template->design()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $this->assertStringNotContainsString($template->data['sources']['business'], $shown, $template->slug());
            $this->assertSame(['hello@example.com'], $sample['emails'], $template->slug());
            $this->assertSame('', $sample['facebook'] ?? '', $template->slug());
            $this->assertSame(['1 Example Street, Your Town'], array_column($sample['locations'], 'address'), $template->slug());
            foreach ($sample['phones'] as $phone) {
                // 555-0100 to 555-0199 are kept for examples and never belong to anyone.
                $this->assertMatchesRegularExpression('/^\+120255501\d{2}$/', $phone['e164'], $template->slug());
            }
        }
    }

    public function test_the_designs_really_differ(): void
    {
        $looks = [];
        foreach (app(TemplateCatalog::class)->all() as $template) {
            $page = app(DesignPreset::class)->build($template);
            $looks[] = implode('|', [$page['theme']['style'], $page['theme']['header'],
                implode(',', array_map(fn ($s) => $s['type'].':'.$s['variant'].':'.$s['bg'], $page['sections']))]);
        }
        $this->assertCount(6, array_unique(array_map(fn ($l) => explode('|', $l)[0], $looks)), 'six styles in use');
        $this->assertGreaterThan(40, count(array_unique($looks)), 'almost every design has its own look and layout');
    }

    public function test_the_old_centred_header_keeps_its_look(): void
    {
        $this->assertSame(
            ['header' => 'bar', 'logo_at' => 'center', 'menu_at' => 'below', 'logo_size' => 'm', 'brand_text' => 'both', 'header_button' => 'show'],
            PageSchema::headerLook(['header' => 'center']),
        );
        $this->assertSame('left', PageSchema::headerLook(['header' => 'dark', 'logo_at' => 'nope'])['logo_at']);
    }

    public function test_built_stylesheets_are_up_to_date(): void
    {
        $this->artisan('sites:build-css', ['--check' => true])->assertSuccessful();
    }
}
