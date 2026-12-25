<?php

namespace App\Services\Sites\Builder;

use App\Models\Site;
use App\Services\Sites\ContentSchema;
use App\Services\Sites\Template;
use App\Services\Sites\ThemeCss;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Checks a whole website document from the editor and returns a clean copy:
 *   theme     look (style, fonts, header, corners, colours)
 *   settings  business details used across the page (contact, hours, social, Google)
 *   sections  ordered blocks: type, layout, background, alignment, menu label, content
 * Only known block types, layouts and options survive; content goes through ContentSchema.
 */
class PageSchema
{
    public const VERSION = 2;

    public const STYLES = [
        'classic' => 'Classic', 'modern' => 'Modern', 'bold' => 'Bold',
        'elegant' => 'Elegant', 'soft' => 'Soft', 'minimal' => 'Minimal',
    ];

    public const FONTS = [
        '' => 'Design default', 'sans' => 'Clean', 'serif' => 'Classic serif', 'humanist' => 'Friendly',
        'geometric' => 'Geometric', 'rounded' => 'Rounded', 'slab' => 'Strong',
    ];

    /** Header colour. Older pages may say "center": that is now logo_at=center + menu_at=below (see headerLook). */
    public const HEADERS = ['bar' => 'Light', 'dark' => 'Coloured'];

    public const LOGO_AT = ['left' => 'Left', 'center' => 'Middle', 'right' => 'Right'];

    public const MENU_AT = ['beside' => 'Same line', 'below' => 'Own line'];

    public const LOGO_SIZES = ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large', 'xl' => 'Extra large'];

    public const BRAND_TEXT = ['both' => 'Name and words', 'name' => 'Name only', 'none' => 'Logo only'];

    public const HEADER_BUTTON = ['show' => 'Show', 'hide' => 'Hide'];

    public const CORNERS = ['round' => 'Round', 'soft' => 'Slightly round', 'square' => 'Square'];

    /** Section ids become anchors (#about); these are taken by the page itself. */
    private const RESERVED_IDS = ['main', 'top', 'menu'];

    public function __construct(private readonly ContentSchema $content) {}

    /** @return array<string, array<string, mixed>> business details, in the ContentSchema field format */
    public static function settingsFields(): array
    {
        return [
            'tagline' => ['type' => 'text', 'label' => 'What you do, in a few words', 'max' => 90, 'help' => 'Shown under your name, e.g. Family-run guest house in Penang.'],
            'logo' => ['type' => 'image', 'label' => 'Logo', 'help' => 'Any shape works: it is made smaller to fit the header. Without one, your initials are shown.'],
            'phones' => ['type' => 'list', 'label' => 'Phone numbers', 'max_items' => 5, 'item' => ['label' => 'text', 'display' => 'text', 'e164' => 'phone', 'whatsapp' => 'boolean'],
                'help' => 'International format, e.g. +60123456789. Tick WhatsApp if the number takes WhatsApp.'],
            'emails' => ['type' => 'list', 'label' => 'Email addresses', 'max_items' => 3, 'item' => 'email'],
            'locations' => ['type' => 'list', 'label' => 'Addresses', 'max_items' => 6, 'item' => ['name' => 'text', 'address' => 'text'],
                'help' => 'Visitors get an "Open in Google Maps" link.'],
            'hours' => ['type' => 'list', 'label' => 'Opening hours', 'max_items' => 7, 'item' => ['days' => 'text', 'time' => 'text']],
            'facebook' => ['type' => 'url', 'label' => 'Facebook page', 'hosts' => ['www.facebook.com']],
            'instagram' => ['type' => 'url', 'label' => 'Instagram', 'hosts' => ['www.instagram.com']],
            'float_button' => ['type' => 'select', 'label' => 'Floating button in the corner', 'options' => ['whatsapp' => 'WhatsApp', 'call' => 'Call', 'none' => 'None']],
            'seo_title' => ['type' => 'text', 'label' => 'Title on Google', 'max' => 70],
            'seo_description' => ['type' => 'textarea', 'label' => 'Description on Google', 'max' => 160],
        ];
    }

    /** @return array<string, array<string, string>> the look options, for the editor */
    public static function themeOptions(): array
    {
        return [
            'style' => self::STYLES, 'font' => self::FONTS, 'header' => self::HEADERS, 'logo_at' => self::LOGO_AT,
            'menu_at' => self::MENU_AT, 'logo_size' => self::LOGO_SIZES, 'brand_text' => self::BRAND_TEXT,
            'header_button' => self::HEADER_BUTTON, 'corners' => self::CORNERS,
        ];
    }

    /**
     * The header choices, each one of its list (the first, or medium for the logo size, by default). The old "center" header becomes a light header
     * with the logo in the middle and the menu on its own line.
     *
     * @param  array<string, mixed>  $theme
     * @return array{header: string, logo_at: string, menu_at: string, logo_size: string, brand_text: string, header_button: string}
     */
    public static function headerLook(array $theme): array
    {
        $centred = ($theme['header'] ?? null) === 'center';

        return [
            'header' => self::pick($theme['header'] ?? null, self::HEADERS),
            'logo_at' => self::pick($theme['logo_at'] ?? ($centred ? 'center' : null), self::LOGO_AT),
            'menu_at' => self::pick($theme['menu_at'] ?? ($centred ? 'below' : null), self::MENU_AT),
            'logo_size' => self::pick($theme['logo_size'] ?? null, self::LOGO_SIZES, 'm'),
            'brand_text' => self::pick($theme['brand_text'] ?? null, self::BRAND_TEXT),
            'header_button' => self::pick($theme['header_button'] ?? null, self::HEADER_BUTTON),
        ];
    }

    /**
     * @param  bool  $lenient  for the live preview: leave out what is not valid yet instead of refusing it
     *
     * @throws ValidationException keys like page.sections.2.props.title
     */
    public function clean(array $doc, Template $template, Site $site, bool $lenient = false): array
    {
        $schema = $this->content->withPictures(
            $site->exists ? $site->media()->pluck('id')->all() : [],
            fn (string $path): bool => $template->hasAsset($path),
        );
        $errors = [];
        $clean = function (string $prefix, array $fields, array $input) use ($schema, $lenient, &$errors): array {
            if ($lenient) {
                return $schema->cleanValid($fields, $input);
            }
            try {
                return $schema->clean($fields, $input);
            } catch (ValidationException $e) {
                foreach ($e->errors() as $key => $messages) {
                    $errors["{$prefix}.{$key}"] = $messages;
                }

                return [];
            }
        };

        $theme = (array) ($doc['theme'] ?? []);
        $out = [
            'v' => self::VERSION,
            'theme' => [
                'style' => self::pick($theme['style'] ?? null, self::STYLES),
                'font' => self::pick($theme['font'] ?? null, self::FONTS),
                ...self::headerLook($theme),
                'corners' => self::pick($theme['corners'] ?? null, self::CORNERS),
                'primary' => ThemeCss::color($theme['primary'] ?? null),
                'accent' => ThemeCss::color($theme['accent'] ?? null),
            ],
            'settings' => $clean('page.settings', self::settingsFields(), (array) ($doc['settings'] ?? [])),
            'sections' => [],
        ];

        $sections = array_values(array_filter((array) ($doc['sections'] ?? []), 'is_array'));
        if (count($sections) > SectionLibrary::MAX_SECTIONS) {
            $errors['page.sections'] = ['Up to '.SectionLibrary::MAX_SECTIONS.' sections.'];
            $sections = array_slice($sections, 0, SectionLibrary::MAX_SECTIONS);
        }
        $ids = [];
        foreach ($sections as $i => $section) {
            if (! SectionLibrary::has($section['type'] ?? null)) {
                continue;
            }
            $def = SectionLibrary::get($section['type']);
            $id = self::validId($section['id'] ?? null) && ! isset($ids[$section['id']]) ? $section['id'] : self::newId($ids);
            $ids[$id] = true;
            $menu = is_string($section['menu'] ?? null) ? mb_substr(trim($section['menu']), 0, 30) : '';

            $out['sections'][] = [
                'id' => $id,
                'type' => $section['type'],
                'variant' => self::pick($section['variant'] ?? null, $def['variants']),
                'bg' => array_key_exists($section['bg'] ?? null, SectionLibrary::BACKGROUNDS) ? $section['bg'] : $def['bg'],
                'align' => array_key_exists($section['align'] ?? null, SectionLibrary::ALIGNS) ? $section['align'] : $def['align'],
                'hidden' => filter_var($section['hidden'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'menu' => $menu,
                'props' => $clean("page.sections.{$i}.props", $def['fields'], (array) ($section['props'] ?? [])),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $out;
    }

    public static function validId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[a-z][a-z0-9-]{1,23}$/', $id) === 1
            && ! in_array($id, self::RESERVED_IDS, true) && ! str_starts_with($id, 'i-');
    }

    /** @param  array<string, true>  $taken */
    public static function newId(array $taken = []): string
    {
        do {
            $id = 's'.Str::lower(Str::random(7));
        } while (isset($taken[$id]) || ! self::validId($id));

        return $id;
    }

    /** @param  array<string, string>  $options */
    private static function pick(mixed $value, array $options, ?string $default = null): string
    {
        return is_string($value) && array_key_exists($value, $options) ? $value : ($default ?? (string) array_key_first($options));
    }
}
