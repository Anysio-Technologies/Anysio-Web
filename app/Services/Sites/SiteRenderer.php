<?php

namespace App\Services\Sites;

use App\Models\Site;
use InvalidArgumentException;
use Throwable;

/**
 * Renders a design's index.php with the site template contract: layouts get only $site, $content, $asset,
 * $partial, $nonce and $isDemo. No database, request or network access from inside a layout.
 */
class SiteRenderer
{
    public function __construct(
        private readonly TemplateCatalog $templates,
        private readonly string $partialsRoot,
    ) {}

    /** What visitors see: the copy taken when the customer last published. */
    public function published(Site $site, string $nonce): string
    {
        $published = (array) $site->published;

        return $this->render($published['template'], $published['name'], (array) $published['content'], (array) $published['theme'], $nonce,
            canonicalUrl: $site->publicUrl(), googleVerification: $site->google_verification);
    }

    /** The editor's preview of unpublished changes. */
    public function draft(Site $site, string $nonce): string
    {
        return $this->render((string) $site->template, $site->name, (array) $site->content, (array) $site->theme, $nonce);
    }

    /** A design as Anysio prepared it for a business (sales demo, with the "Demo" bar and noindex). */
    public function demo(string $slug, string $nonce, ?string $claimUrl): string
    {
        return $this->render($slug, null, [], [], $nonce, isDemo: true, claimUrl: $claimUrl);
    }

    public function render(
        string $slug, ?string $name, array $content, array $theme, string $nonce, bool $isDemo = false, ?string $claimUrl = null,
        ?string $canonicalUrl = null, ?string $googleVerification = null,
    ): string {
        $template = $this->templates->find($slug);
        $data = $template->data;
        $name = $name ?? $data['name'];

        $vars = [
            'site' => new SiteViewModel(
                slug: $slug,
                name: $name,
                businessType: $data['business_type'],
                category: $data['category'],
                schemaType: $data['schema_type'] ?? 'LocalBusiness',
                country: $data['country'],
                currency: $data['currency'],
                locale: $data['locale'] ?? 'en',
                city: $data['city'] ?? '',
                initials: $name === $data['name'] ? ($data['initials'] ?? self::initials($name)) : self::initials($name),
                themeColor: $theme['primary'] ?? $template->color(),
                lead: $isDemo ? ($data['lead'] ?? []) : [],
                claimUrl: $claimUrl,
                themeCssUrl: ThemeCss::url($theme, $template->themeTokens()),
                canonicalUrl: $isDemo ? null : $canonicalUrl,
                googleVerification: $isDemo ? null : $googleVerification,
            ),
            'content' => array_replace($template->defaults(), $content),
            'asset' => $this->assetResolver($slug),
            'nonce' => $nonce,
            'isDemo' => $isDemo,
        ];
        $vars['partial'] = $this->partialRenderer($vars);

        return $this->capture($template->directory.'/index.php', $vars);
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/[\s&.,-]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['A'];
        $letters = array_map(fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 3));

        return implode('', $letters);
    }

    /** @return callable(string): string */
    private function assetResolver(string $slug): callable
    {
        $base = '/site-assets/'.rawurlencode($slug).'/';

        return static function (string $path) use ($base): string {
            if (preg_match('#^[a-z0-9][a-z0-9_./-]*$#', $path) !== 1 || str_contains($path, '..')) {
                throw new InvalidArgumentException('Invalid asset path.');
            }

            return $base.$path;
        };
    }

    /** @return callable(string, array<string, mixed>=): void */
    private function partialRenderer(array &$shared): callable
    {
        $root = $this->partialsRoot;
        $self = $this;

        return static function (string $name, array $args = []) use ($root, &$shared, $self): void {
            if (preg_match('/^[a-z0-9-]+$/', $name) !== 1 || ! is_file("{$root}/{$name}.php")) {
                throw new InvalidArgumentException("Unknown partial {$name}.");
            }
            // Shared inputs win over args, so a partial can never be handed a fake $site or $content.
            echo $self->capture("{$root}/{$name}.php", array_replace($args, $shared));
        };
    }

    public function capture(string $__file, array $vars): string
    {
        $level = ob_get_level();
        ob_start();
        try {
            (static function () use ($__file, $vars): void {
                extract($vars, EXTR_SKIP);
                require $__file;
            })();

            return (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
    }
}
