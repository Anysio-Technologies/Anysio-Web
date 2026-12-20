<?php

namespace App\Services\Sites;

use InvalidArgumentException;
use JsonException;

/** Finds and checks the website designs in config('sites.templates_path'). */
class TemplateCatalog
{
    public const SLUG_PATTERN = '/^[a-z0-9](?:[a-z0-9-]{1,58})[a-z0-9]$/';

    public const FIELD_TYPES = ['text', 'textarea', 'richtext', 'list', 'email', 'phone', 'url'];

    /** @var array<string, Template> */
    private array $loaded = [];

    public function __construct(private readonly string $root) {}

    public function exists(?string $slug): bool
    {
        return is_string($slug) && preg_match(self::SLUG_PATTERN, $slug) === 1 && is_file($this->root.'/'.$slug.'/site.json');
    }

    public function find(string $slug): Template
    {
        if (isset($this->loaded[$slug])) {
            return $this->loaded[$slug];
        }
        if (! $this->exists($slug)) {
            throw new InvalidArgumentException('Unknown template.');
        }

        try {
            $data = json_decode((string) file_get_contents($this->root.'/'.$slug.'/site.json'), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException("site.json for {$slug} is not valid JSON.", 0, $e);
        }
        $this->validate($slug, $data);

        return $this->loaded[$slug] = new Template($this->root.'/'.$slug, $data);
    }

    /** @return list<Template> sorted by business type, then name */
    public function all(): array
    {
        $templates = [];
        foreach (glob($this->root.'/*/site.json') ?: [] as $file) {
            $templates[] = $this->find(basename(dirname($file)));
        }
        $order = array_flip(array_keys(self::categories()));
        usort($templates, fn (Template $a, Template $b) => [$order[$a->category()] ?? 99, $a->businessType(), $a->name()]
            <=> [$order[$b->category()] ?? 99, $b->businessType(), $b->name()]);

        return $templates;
    }

    /** Categories with a person-friendly label, in display order. */
    public static function categories(): array
    {
        return [
            'stay' => 'Accommodation', 'trade' => 'Trades & auto', 'pro' => 'Legal & accounting', 'school' => 'Schools',
            'food' => 'Food', 'clinic' => 'Clinics', 'tailor' => 'Tailors & fashion', 'industrial' => 'Manufacturing',
        ];
    }

    private function validate(string $slug, array $data): void
    {
        foreach (['slug', 'name', 'business_type', 'category', 'country', 'currency', 'fields'] as $key) {
            if (! array_key_exists($key, $data)) {
                throw new InvalidArgumentException("site.json for {$slug} is missing \"{$key}\".");
            }
        }
        if ($data['slug'] !== $slug) {
            throw new InvalidArgumentException("site.json slug does not match folder {$slug}.");
        }
        foreach ($data['fields'] as $key => $field) {
            if (! is_array($field) || ! in_array($field['type'] ?? null, self::FIELD_TYPES, true)) {
                throw new InvalidArgumentException("Field \"{$key}\" in {$slug} has an unknown type.");
            }
        }
    }
}
