<?php

namespace App\Services\Sites\Builder;

use App\Services\Sites\RichText;

/**
 * What the editor (resources/js/builder.js) needs: the block library, the business-detail fields and look
 * options, and the website document with rich text shown as plain paragraphs (it is cleaned again on save).
 */
final class EditorPayload
{
    /** The document as the editor edits it: rich text as plain text with blank lines between paragraphs. */
    public static function document(array $doc): array
    {
        foreach ($doc['sections'] ?? [] as $i => $section) {
            if (! SectionLibrary::has($section['type'] ?? null)) {
                continue;
            }
            foreach (SectionLibrary::get($section['type'])['fields'] as $key => $field) {
                if ($field['type'] === 'richtext' && is_string($section['props'][$key] ?? null)) {
                    $doc['sections'][$i]['props'][$key] = RichText::toPlain($section['props'][$key]);
                }
            }
        }

        return $doc;
    }

    /** @return array<string, mixed> */
    public static function library(): array
    {
        $types = [];
        foreach (SectionLibrary::all() as $key => $def) {
            $types[$key] = $def + ['blank' => SectionLibrary::blank($key, 'new')];
        }

        return [
            'types' => $types,
            'backgrounds' => SectionLibrary::BACKGROUNDS,
            'aligns' => SectionLibrary::ALIGNS,
            'maxSections' => SectionLibrary::MAX_SECTIONS,
            'settings' => PageSchema::settingsFields(),
            'theme' => PageSchema::themeOptions(),
            'itemLabels' => self::ITEM_LABELS,
        ];
    }

    /** Labels for the parts of a list row (list fields with several parts). */
    public const ITEM_LABELS = [
        'icon' => 'Icon', 'image' => 'Picture', 'name' => 'Name', 'text' => 'Text', 'price' => 'Price',
        'caption' => 'Caption', 'quote' => 'What they said', 'detail' => 'e.g. Guest from Singapore',
        'question' => 'Question', 'answer' => 'Answer', 'label' => 'Label (e.g. Office)', 'display' => 'Number as shown',
        'e164' => '+60123456789', 'whatsapp' => 'WhatsApp', 'address' => 'Address', 'days' => 'Days', 'time' => 'Hours',
    ];
}
