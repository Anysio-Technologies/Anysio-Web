<?php

namespace App\Services\Sites\Builder;

use InvalidArgumentException;

/**
 * The building blocks a customer can put on their website. Each block type has layouts (variants), and every
 * block can have a background, an alignment and a menu label. Its fields use the ContentSchema field format,
 * so the editor form, the server-side checks and the renderer (resources/sites/sections/<type>.php) all read
 * the same definition. Only types listed here are ever rendered.
 */
final class SectionLibrary
{
    public const BACKGROUNDS = ['plain' => 'White', 'soft' => 'Soft', 'primary' => 'Main colour', 'dark' => 'Dark', 'accent' => 'Highlight colour'];

    public const ALIGNS = ['left' => 'Left', 'center' => 'Centre'];

    public const MAX_SECTIONS = 30;

    /** @return array<string, array{label: string, description: string, icon: string, menu: string, variants: array<string, string>, bg: string, align: string, fields: array<string, array<string, mixed>>}> */
    public static function all(): array
    {
        $action = static fn (string $label): array => ['type' => 'action', 'label' => $label];
        $kicker = ['type' => 'text', 'label' => 'Small line above the title', 'max' => 40];

        return [
            'hero' => [
                'label' => 'Top banner',
                'description' => 'Your headline, a short introduction and buttons.',
                'icon' => 'star',
                'menu' => '',
                'variants' => ['split' => 'Picture right', 'split-left' => 'Picture left', 'center' => 'Centred, no picture', 'banner' => 'Picture behind the text', 'stacked' => 'Picture below'],
                'bg' => 'primary',
                'align' => 'left',
                'fields' => [
                    'eyebrow' => ['type' => 'text', 'label' => 'Small line above the headline', 'max' => 90],
                    'title' => ['type' => 'text', 'label' => 'Headline', 'max' => 90],
                    'text' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 300],
                    'image' => ['type' => 'image', 'label' => 'Picture'],
                    'image_alt' => ['type' => 'text', 'label' => 'What the picture shows (for blind visitors and Google)', 'max' => 150],
                    'primary' => $action('Main button'),
                    'secondary' => $action('Second button'),
                    'facts' => ['type' => 'list', 'label' => 'Quick facts', 'max_items' => 4, 'item' => ['icon' => 'icon', 'text' => 'text']],
                ],
            ],
            'about' => [
                'label' => 'About',
                'description' => 'Text about your business, with a picture or a short list beside it.',
                'icon' => 'users',
                'menu' => 'About',
                'variants' => ['aside' => 'Text and list', 'image-right' => 'Text, picture right', 'image-left' => 'Picture left, text', 'text' => 'Text only'],
                'bg' => 'plain',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 90],
                    'body' => ['type' => 'richtext', 'label' => 'Text', 'max' => 4000, 'help' => 'Leave an empty line between paragraphs.'],
                    'image' => ['type' => 'image', 'label' => 'Picture'],
                    'image_alt' => ['type' => 'text', 'label' => 'What the picture shows', 'max' => 150],
                    'list_title' => ['type' => 'text', 'label' => 'List title', 'max' => 60],
                    'list' => ['type' => 'list', 'label' => 'List', 'max_items' => 8, 'item' => 'text'],
                ],
            ],
            'cards' => [
                'label' => 'Services or products',
                'description' => 'Boxes for your services, rooms, menu or products.',
                'icon' => 'box',
                'menu' => 'Services',
                'variants' => ['grid-3' => '3 per row', 'grid-2' => '2 per row', 'grid-4' => '4 per row', 'list' => 'List', 'photos' => 'Photo cards', 'people' => 'People'],
                'bg' => 'soft',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'intro' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 300],
                    'items' => ['type' => 'list', 'label' => 'Boxes', 'max_items' => 12, 'item' => ['icon' => 'icon', 'image' => 'image', 'name' => 'text', 'text' => 'textarea', 'price' => 'text']],
                ],
            ],
            'highlights' => [
                'label' => 'Highlights',
                'description' => 'Short reasons to choose you, in a row.',
                'icon' => 'check',
                'menu' => '',
                'variants' => ['boxes' => 'Boxes', 'inline' => 'One line', 'big' => 'Big numbers or words'],
                'bg' => 'soft',
                'align' => 'left',
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title (leave empty to hide)', 'max' => 60],
                    'icon' => ['type' => 'icon', 'label' => 'Icon'],
                    'items' => ['type' => 'list', 'label' => 'Highlights', 'max_items' => 6, 'item' => 'text'],
                ],
            ],
            'gallery' => [
                'label' => 'Photo gallery',
                'description' => 'Your own photos in a grid.',
                'icon' => 'sun',
                'menu' => 'Gallery',
                'variants' => ['grid-3' => '3 per row', 'grid-2' => '2 per row', 'grid-4' => '4 per row', 'feature' => 'First photo big'],
                'bg' => 'plain',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'intro' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 300],
                    'images' => ['type' => 'list', 'label' => 'Photos', 'max_items' => 24, 'item' => ['image' => 'image', 'caption' => 'text']],
                ],
            ],
            'image' => [
                'label' => 'Big picture',
                'description' => 'One wide photo with a caption.',
                'icon' => 'map',
                'menu' => '',
                'variants' => ['wide' => 'Full width', 'contained' => 'Inside the page', 'caption-side' => 'Caption beside it'],
                'bg' => 'plain',
                'align' => 'center',
                'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Picture'],
                    'image_alt' => ['type' => 'text', 'label' => 'What the picture shows', 'max' => 150],
                    'caption' => ['type' => 'textarea', 'label' => 'Caption', 'max' => 300],
                ],
            ],
            'testimonials' => [
                'label' => 'What customers say',
                'description' => 'Quotes from happy customers.',
                'icon' => 'heart',
                'menu' => 'Reviews',
                'variants' => ['cards' => 'Boxes', 'quote' => 'Big quotes'],
                'bg' => 'soft',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'items' => ['type' => 'list', 'label' => 'Quotes', 'max_items' => 9, 'item' => ['quote' => 'textarea', 'name' => 'text', 'detail' => 'text']],
                ],
            ],
            'faq' => [
                'label' => 'Questions and answers',
                'description' => 'Common questions, opened with a tap.',
                'icon' => 'book',
                'menu' => 'FAQ',
                'variants' => ['list' => 'One column', 'two-column' => 'Two columns'],
                'bg' => 'plain',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                    'items' => ['type' => 'list', 'label' => 'Questions', 'max_items' => 15, 'item' => ['question' => 'text', 'answer' => 'textarea']],
                ],
            ],
            'text' => [
                'label' => 'Text',
                'description' => 'A title and paragraphs.',
                'icon' => 'briefcase',
                'menu' => '',
                'variants' => ['narrow' => 'Narrow', 'wide' => 'Wide', 'columns' => 'Two columns'],
                'bg' => 'plain',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 90],
                    'body' => ['type' => 'richtext', 'label' => 'Text', 'max' => 6000, 'help' => 'Leave an empty line between paragraphs.'],
                ],
            ],
            'cta' => [
                'label' => 'Call to action',
                'description' => 'A short message with buttons.',
                'icon' => 'arrow',
                'menu' => '',
                'variants' => ['band' => 'Centred band', 'split' => 'Text left, buttons right', 'boxed' => 'Box'],
                'bg' => 'primary',
                'align' => 'center',
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 90],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 300],
                    'primary' => $action('Main button'),
                    'secondary' => $action('Second button'),
                ],
            ],
            'contact' => [
                'label' => 'Contact',
                'description' => 'Phones, WhatsApp, email, address and opening hours from your business details.',
                'icon' => 'phone',
                'menu' => 'Contact',
                'variants' => ['split' => 'Details and hours side by side', 'cards' => 'Boxes', 'centered' => 'Centred'],
                'bg' => 'plain',
                'align' => 'left',
                'fields' => [
                    'kicker' => $kicker,
                    'title' => ['type' => 'text', 'label' => 'Title', 'max' => 90],
                    'intro' => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 300],
                    'note' => ['type' => 'textarea', 'label' => 'Note', 'max' => 300, 'help' => 'e.g. Parking available behind the building.'],
                    'show_hours' => ['type' => 'toggle', 'label' => 'Show opening hours'],
                ],
            ],
        ];
    }

    public static function has(mixed $type): bool
    {
        return is_string($type) && array_key_exists($type, self::all());
    }

    /** @return array<string, mixed> */
    public static function get(string $type): array
    {
        return self::all()[$type] ?? throw new InvalidArgumentException("Unknown section type {$type}.");
    }

    /** A new, empty block of this type, as "Add section" inserts it. */
    public static function blank(string $type, string $id): array
    {
        $def = self::get($type);
        $props = [];
        foreach ($def['fields'] as $key => $field) {
            $props[$key] = match ($field['type']) {
                'list' => [],
                'toggle' => true,
                'action' => ['label' => '', 'to' => ''],
                default => '',
            };
        }
        $props = array_replace($props, match ($type) {
            'hero' => ['title' => 'Your headline'],
            'cta' => ['title' => 'Ready to talk?', 'primary' => ['label' => 'WhatsApp us', 'to' => 'whatsapp']],
            'contact' => ['title' => 'Get in touch'],
            default => isset($props['title']) ? ['title' => $def['label']] : [],
        });

        return [
            'id' => $id, 'type' => $type, 'variant' => array_key_first($def['variants']), 'bg' => $def['bg'],
            'align' => $def['align'], 'hidden' => false, 'menu' => $def['menu'], 'props' => $props,
        ];
    }
}
