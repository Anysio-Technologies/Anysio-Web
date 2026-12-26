<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Services\Sites\Builder\DesignPreset;
use App\Services\Sites\Builder\PageLinks;
use App\Services\Sites\Builder\PageSchema;
use App\Services\Sites\Builder\SectionLibrary;
use App\Services\Sites\Builder\SitePages;
use InvalidArgumentException;
use Throwable;

/**
 * Draws a website from its document (Builder\PageSchema): resources/sites/layout.php with the header,
 * each visible section through resources/sites/sections/<type>.php (only types in SectionLibrary), and the
 * footer. Layout files get only $site, $page, $settings, $links, $asset, $picture, $partial, $section,
 * $nonce, $isDemo and $isEditing; no database, request or network access from inside them, and every value goes through e().
 */
class SiteRenderer
{
    public function __construct(
        private readonly TemplateCatalog $templates,
        private readonly string $partialsRoot,
        private readonly string $sitesRoot,
        private readonly SitePages $pages,
        private readonly DesignPreset $presets,
        private readonly string $productUrl,
        private readonly bool $showAd,
    ) {}

    /** What visitors see: the copy taken when the customer last published. */
    public function published(Site $site, string $nonce): string
    {
        $published = $this->pages->published($site);

        return $this->render($published['template'], $published['name'], $published['page'], $nonce,
            canonicalUrl: $site->publicUrl(), googleVerification: $site->google_verification);
    }

    /** The editor's preview: the saved draft, or (live preview) what is in the editor right now. */
    public function draft(Site $site, string $nonce, ?array $page = null, ?string $name = null): string
    {
        return $this->render((string) $site->template, $name ?? $site->name, $page ?? $this->pages->draft($site), $nonce, isEditing: true);
    }

    /** A design with its made-up sample business (with the "Demo" bar and noindex). */
    public function demo(string $slug, string $nonce, ?string $claimUrl): string
    {
        return $this->render($slug, null, $this->presets->build($this->templates->find($slug)), $nonce, isDemo: true, claimUrl: $claimUrl);
    }

    public function render(
        string $slug, ?string $name, array $page, string $nonce, bool $isDemo = false, ?string $claimUrl = null,
        ?string $canonicalUrl = null, ?string $googleVerification = null, bool $isEditing = false,
    ): string {
        $template = $this->templates->find($slug);
        $data = $template->data;
        $name = $name ?? $data['name'];
        $theme = (array) ($page['theme'] ?? []);
        $settings = (array) ($page['settings'] ?? []);
        $colours = array_filter(['primary' => $theme['primary'] ?? null, 'accent' => $theme['accent'] ?? null]);
        $sections = array_values(array_filter((array) ($page['sections'] ?? []),
            static fn ($s) => is_array($s) && empty($s['hidden']) && SectionLibrary::has($s['type'] ?? null)));
        $asset = $this->assetResolver($slug);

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
                // The business a design was first made for keeps the initials it uses itself (e.g. AGO).
                initials: $name === ($data['sources']['business'] ?? null) ? $data['sources']['initials'] : self::initials($name),
                themeColor: $colours['primary'] ?? $template->color(),
                lead: $isDemo ? ($data['lead'] ?? []) : [],
                claimUrl: $claimUrl,
                themeCssUrl: ThemeCss::url($colours, $template->themeTokens()),
                canonicalUrl: $isDemo ? null : $canonicalUrl,
                googleVerification: $isDemo ? null : $googleVerification,
                bodyClass: self::bodyClass($template->category(), $theme),
                productUrl: $this->productUrl,
                showAd: $this->showAd,
            ),
            'page' => ['sections' => $sections],
            'settings' => $settings,
            'links' => new PageLinks($settings, array_column($sections, 'id')),
            'asset' => $asset,
            'picture' => self::pictureResolver($asset),
            'nonce' => $nonce,
            'isDemo' => $isDemo,
            // The editor's preview: empty sections show a hint instead of disappearing.
            'isEditing' => $isEditing,
        ];
        $vars['partial'] = $this->partialRenderer($vars);
        $vars['section'] = $this->sectionRenderer($vars);

        return $this->capture($this->sitesRoot.'/layout.php', $vars);
    }

    /** Look classes for <body>; only known values, whatever the document says. */
    private static function bodyClass(string $category, array $theme): string
    {
        $pick = static fn (string $key, array $options, string $default): string => is_string($theme[$key] ?? null) && array_key_exists($theme[$key], $options) ? $theme[$key] : $default;
        $font = $pick('font', PageSchema::FONTS, '');
        $header = PageSchema::headerLook($theme);

        return implode(' ', array_filter([
            'site', 'site--'.$category,
            'style-'.$pick('style', PageSchema::STYLES, 'classic'),
            'header-'.$header['header'],
            'logo-'.$header['logo_at'],
            'menu-'.$header['menu_at'],
            'logo-size-'.$header['logo_size'],
            'brand-'.$header['brand_text'],
            'header-button-'.$header['header_button'],
            'corners-'.$pick('corners', PageSchema::CORNERS, 'round'),
            $font !== '' ? 'font-'.$font : null,
        ]));
    }

    /** "media:<id>" (an upload) or "asset:img/x.svg" (the design's own) to a URL; anything else gives null. */
    private static function pictureResolver(callable $asset): callable
    {
        return static function (mixed $ref) use ($asset): ?string {
            if (! is_string($ref)) {
                return null;
            }
            if (preg_match(ContentSchema::MEDIA_PATTERN, $ref) === 1) {
                return '/site-media/'.substr($ref, 6);
            }
            if (preg_match(ContentSchema::ASSET_PATTERN, $ref) === 1) {
                return $asset(substr($ref, 6));
            }

            return null;
        };
    }

    /** @return callable(array): void */
    private function sectionRenderer(array &$shared): callable
    {
        $root = $this->sitesRoot.'/sections';
        $self = $this;

        return static function (array $section) use ($root, &$shared, $self): void {
            $type = (string) ($section['type'] ?? '');
            if (! SectionLibrary::has($type)) {
                return; // never include a file named by content
            }
            $def = SectionLibrary::get($type);
            $props = (array) ($section['props'] ?? []);
            $variant = array_key_exists($section['variant'] ?? '', $def['variants']) ? $section['variant'] : array_key_first($def['variants']);
            $bg = array_key_exists($section['bg'] ?? '', SectionLibrary::BACKGROUNDS) ? $section['bg'] : $def['bg'];
            $align = array_key_exists($section['align'] ?? '', SectionLibrary::ALIGNS) ? $section['align'] : $def['align'];
            $id = PageSchema::validId($section['id'] ?? null) ? $section['id'] : 'section';

            echo $self->capture("{$root}/{$type}.php", array_replace($shared, [
                'block' => ['id' => $id, 'type' => $type, 'variant' => $variant, 'bg' => $bg, 'align' => $align,
                    'class' => "block block--{$type} block--{$type}-{$variant} bg-{$bg} align-{$align}"],
                'props' => $props,
            ]));
        };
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
        $folder = config('sites.templates_path').'/'.$slug.'/assets/';

        return static function (string $path) use ($base, $folder): string {
            if (preg_match('#^[a-z0-9][a-z0-9_./-]*$#', $path) !== 1 || str_contains($path, '..')) {
                throw new InvalidArgumentException('Invalid asset path.');
            }

            // Browsers keep design files for a day: a version from the file's date makes them fetch a changed file at once.
            $modified = @filemtime($folder.$path);

            return $base.$path.($modified ? '?v='.base_convert((string) $modified, 10, 36) : '');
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
