<?php

namespace Tests\Feature;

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

        set_error_handler(fn ($no, $msg, $file, $line) => throw new \ErrorException($msg, 0, $no, $file, $line));
        try {
            foreach ($templates as $template) {
                $hostile = [];
                foreach ($template->fields() as $key => $field) {
                    $hostile[$key] = match ($field['type']) {
                        'list' => [is_string($field['item']) ? $evil : array_map(fn () => $evil, $field['item'])],
                        'richtext' => '<p>safe</p>',
                        default => $evil,
                    };
                }

                $live = $renderer->render($template->slug(), $evil, $hostile, [], 'nonce123');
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

    public function test_built_stylesheets_are_up_to_date(): void
    {
        $this->artisan('sites:build-css', ['--check' => true])->assertSuccessful();
    }
}
