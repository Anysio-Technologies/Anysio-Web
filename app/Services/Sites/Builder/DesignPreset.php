<?php

namespace App\Services\Sites\Builder;

use App\Services\Sites\Template;

/**
 * Builds a website document (see PageSchema) from a design: its look and starting sections
 * (site.json "design") filled with the design's sample content, or with a website's content from before
 * the page builder (flat fields such as hero_title and services, same keys as site.json "fields").
 */
class DesignPreset
{
    /**
     * @param  array<string, mixed>  $content  flat field values; missing ones use the design's samples
     * @param  array{primary?: string, accent?: string}  $colours  chosen colours, if any
     */
    public function build(Template $template, array $content = [], array $colours = []): array
    {
        $c = array_replace($template->defaults(), $content);
        $design = $template->design();
        $sections = [];
        foreach ((array) ($design['sections'] ?? self::fallbackSections()) as $spec) {
            $type = $spec['type'] ?? null;
            if (! SectionLibrary::has($type)) {
                continue;
            }
            $def = SectionLibrary::get($type);
            $sections[] = [
                'id' => $spec['id'] ?? PageSchema::newId(),
                'type' => $type,
                'variant' => $spec['variant'] ?? array_key_first($def['variants']),
                'bg' => $spec['bg'] ?? $def['bg'],
                'align' => $spec['align'] ?? $def['align'],
                'hidden' => false,
                'menu' => $spec['menu'] ?? $def['menu'],
                'props' => array_replace($this->bind($type, $spec['from'] ?? null, $c, $template), (array) ($spec['props'] ?? [])),
            ];
        }

        return [
            'v' => PageSchema::VERSION,
            'theme' => [
                'style' => $design['style'] ?? 'classic',
                'font' => $design['font'] ?? '',
                'header' => $design['header'] ?? 'bar',
                'corners' => $design['corners'] ?? 'round',
                'primary' => $colours['primary'] ?? null,
                'accent' => $colours['accent'] ?? null,
            ],
            'settings' => array_filter([
                'tagline' => $c['tagline'] ?? '',
                'logo' => '',
                'phones' => $c['phones'] ?? [],
                'emails' => $c['emails'] ?? [],
                'locations' => $c['locations'] ?? [],
                'hours' => $c['hours'] ?? [],
                'facebook' => $c['facebook'] ?? '',
                'instagram' => '',
                'float_button' => $design['float_button'] ?? 'whatsapp',
                'seo_title' => $c['seo_title'] ?? '',
                'seo_description' => $c['seo_description'] ?? '',
            ], fn ($v) => $v !== null),
            'sections' => $sections,
        ];
    }

    /** Where each block type finds its content among the flat fields. */
    private function bind(string $type, ?string $from, array $c, Template $template): array
    {
        return match ($type) {
            'hero' => [
                'eyebrow' => $c['tagline'] ?? '', 'title' => $c['hero_title'] ?? '', 'text' => $c['hero_text'] ?? '',
                'image' => $template->hasAsset('img/hero.svg') ? 'asset:img/hero.svg' : '', 'image_alt' => '',
                'facts' => $c['hero_facts'] ?? [],
            ],
            'highlights' => ['title' => '', 'icon' => 'check', 'items' => $c['highlights'] ?? []],
            'about' => [
                'kicker' => 'About us', 'title' => $c['about_title'] ?? '', 'body' => $c['about_html'] ?? '',
                'list_title' => $c['aside_title'] ?? '', 'list' => $c['aside_items'] ?? [], 'image' => '', 'image_alt' => '',
            ],
            'cards' => $from === 'extra'
                ? ['title' => $c['extra_title'] ?? '', 'intro' => '', 'items' => $c['extra'] ?? []]
                : ['title' => $c['services_title'] ?? '', 'intro' => $c['services_intro'] ?? '', 'items' => $c['services'] ?? []],
            'cta' => ['title' => $c['cta_title'] ?? '', 'text' => $c['cta_text'] ?? ''],
            'contact' => [
                'kicker' => 'Contact', 'title' => $c['contact_title'] ?? 'Get in touch', 'intro' => $c['contact_intro'] ?? '',
                'note' => $c['contact_note'] ?? '', 'show_hours' => true,
            ],
            default => [],
        };
    }

    private static function fallbackSections(): array
    {
        return [
            ['id' => 'top-banner', 'type' => 'hero', 'props' => ['primary' => ['label' => 'Contact us', 'to' => '#contact'], 'secondary' => ['label' => 'Call us', 'to' => 'call']]],
            ['id' => 'highlights', 'type' => 'highlights'],
            ['id' => 'about', 'type' => 'about'],
            ['id' => 'services', 'type' => 'cards'],
            ['id' => 'contact', 'type' => 'contact'],
        ];
    }
}
