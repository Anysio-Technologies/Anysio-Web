<?php

namespace App\Services\Sites;

/** How the designer groups and names a design's fields. Fields not listed go under "More". */
final class EditorFields
{
    public const GROUPS = [
        'Top of the page' => ['tagline', 'hero_title', 'hero_text', 'hero_facts', 'highlights'],
        'About you' => ['about_title', 'about_html', 'aside_title', 'aside_items'],
        'What you offer' => ['services_title', 'services_intro', 'services', 'extra_title', 'extra'],
        'Call to action band' => ['cta_title', 'cta_text'],
        'Contact details' => ['contact_title', 'contact_intro', 'phones', 'emails', 'locations', 'hours', 'facebook', 'contact_note'],
        'How you show on Google' => ['seo_title', 'seo_description'],
    ];

    public const LABELS = [
        'tagline' => ['Short line above your headline', 'e.g. Family-run guest house in Penang'],
        'hero_title' => ['Headline', 'The first thing visitors read.'],
        'hero_text' => ['Introduction', 'One or two sentences about what you do.'],
        'hero_facts' => ['Quick facts under the headline', null],
        'highlights' => ['Highlights', 'Short reasons to choose you.'],
        'about_title' => ['About: title', null],
        'about_html' => ['About: text', 'Leave an empty line between paragraphs.'],
        'aside_title' => ['About: side list title', null],
        'aside_items' => ['About: side list', null],
        'services_title' => ['Services / rooms: title', null],
        'services_intro' => ['Services / rooms: introduction', null],
        'services' => ['Services / rooms', null],
        'extra_title' => ['Extra list: title', null],
        'extra' => ['Extra list', null],
        'cta_title' => ['Band title', null],
        'cta_text' => ['Band text', null],
        'contact_title' => ['Contact: title', null],
        'contact_intro' => ['Contact: introduction', null],
        'contact_note' => ['Contact: note', 'e.g. Parking available behind the building.'],
        'phones' => ['Phone numbers', 'International format, e.g. +60123456789. Tick WhatsApp if the number takes WhatsApp.'],
        'emails' => ['Email addresses', null],
        'locations' => ['Addresses', 'Visitors get an "Open in Google Maps" link.'],
        'hours' => ['Opening hours', null],
        'facebook' => ['Facebook page', 'https://www.facebook.com/yourpage'],
        'seo_title' => ['Title on Google', 'Up to 70 characters.'],
        'seo_description' => ['Description on Google', 'Up to 160 characters.'],
    ];

    public const ITEM_LABELS = [
        'name' => 'Name', 'text' => 'Text', 'icon' => 'Icon', 'label' => 'Label', 'display' => 'Shown as',
        'e164' => 'Number', 'whatsapp' => 'WhatsApp', 'address' => 'Address', 'days' => 'Days', 'time' => 'Hours',
    ];

    /** @return array<string, list<string>> group => field keys present in this design */
    public static function groupsFor(Template $template): array
    {
        $fields = array_keys($template->fields());
        $groups = [];
        foreach (self::GROUPS as $group => $keys) {
            $present = array_values(array_intersect($keys, $fields));
            if ($present !== []) {
                $groups[$group] = $present;
            }
        }
        $other = array_values(array_diff($fields, array_merge(...array_values(self::GROUPS))));
        if ($other !== []) {
            $groups['More'] = $other;
        }

        return $groups;
    }

    /** @return array{0: string, 1: ?string} label and help */
    public static function label(string $key): array
    {
        return self::LABELS[$key] ?? [ucfirst(str_replace('_', ' ', $key)), null];
    }
}
