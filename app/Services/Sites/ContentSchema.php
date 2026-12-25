<?php

namespace App\Services\Sites;

use Illuminate\Validation\ValidationException;

/**
 * Checks what a customer typed against their design's fields (site.json) and returns clean content.
 * Unknown keys are dropped, lengths and list sizes capped, links and numbers checked, rich text sanitised.
 * Layouts still escape every value when they print it; this is the second line of defence.
 */
class ContentSchema
{
    public const PHONE_PATTERN = '/^\+[1-9]\d{6,14}$/';

    private const DEFAULT_MAX = 300;

    /** Picture values: an upload of this website, or one of the design's own pictures. */
    public const MEDIA_PATTERN = '/^media:[0-9a-hjkmnp-tv-z]{26}$/';

    public const ASSET_PATTERN = '/^asset:img\/[a-z0-9][a-z0-9_-]*\.(svg|png|jpe?g|webp)$/';

    /** Where a button can go: one of the contact shortcuts, a section of the page, or a web link. */
    public const ACTION_SHORTCUTS = ['call', 'whatsapp', 'email'];

    /** @var array<string, string> */
    private array $errors = [];

    /** @var list<string> media ids the website owns (lower case) */
    private array $media = [];

    /** @var (callable(string): bool)|null */
    private $assetExists = null;

    public function __construct(private readonly RichText $richText, private readonly IconSet $icons) {}

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $input  as posted by the editor
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function clean(array $fields, array $input): array
    {
        $this->errors = [];
        $out = [];
        foreach ($fields as $key => $field) {
            if (! array_key_exists($key, $input)) {
                continue; // not on the form: keep using the design's default
            }
            $out[$key] = $this->value($key, $field, $input[$key]);
        }

        if ($this->errors !== []) {
            throw ValidationException::withMessages($this->errors);
        }

        return $out;
    }

    /**
     * Like clean(), but leaves out fields that are not valid yet instead of refusing all of them.
     * For the editor's live preview, where a field can be half typed.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    /**
     * The pictures fields may use: this website's uploads and the design's own pictures.
     *
     * @param  list<string>  $mediaIds
     * @param  callable(string): bool  $assetExists  given e.g. "img/hero.svg"
     */
    public function withPictures(array $mediaIds, callable $assetExists): static
    {
        $clone = clone $this;
        $clone->media = array_map('strtolower', $mediaIds);
        $clone->assetExists = $assetExists;

        return $clone;
    }

    public function cleanValid(array $fields, array $input): array
    {
        $out = [];
        foreach ($fields as $key => $field) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $this->errors = [];
            $value = $this->value($key, $field, $input[$key]);
            if ($this->errors === []) {
                $out[$key] = $value;
            }
        }
        $this->errors = [];

        return $out;
    }

    private function value(string $key, array $field, mixed $value): mixed
    {
        return match ($field['type']) {
            'list' => $this->list($key, $field, $value),
            'richtext' => $this->richText->clean(RichText::fromPlain($this->text($key, $value, (int) ($field['max'] ?? 4000)))),
            'url' => $this->url($key, $value, (array) ($field['hosts'] ?? [])),
            'email' => $this->email($key, $value),
            'image' => $this->image($key, $value),
            'icon' => $this->icon($key, $value),
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'select' => $this->select($key, $value, (array) ($field['options'] ?? [])),
            'action' => $this->action($key, $value),
            default => $this->text($key, $value, (int) ($field['max'] ?? self::DEFAULT_MAX)),
        };
    }

    private function image(string $path, mixed $value): string
    {
        $ref = is_string($value) ? strtolower(trim($value)) : '';
        if ($ref === '') {
            return '';
        }
        $ok = (preg_match(self::MEDIA_PATTERN, $ref) === 1 && in_array(substr($ref, 6), $this->media, true))
            || (preg_match(self::ASSET_PATTERN, $ref) === 1 && $this->assetExists !== null && ($this->assetExists)(substr($ref, 6)));
        if (! $ok) {
            $this->errors[$path] = 'Choose one of your pictures.';

            return '';
        }

        return $ref;
    }

    /** @param  array<string, string>  $options */
    private function select(string $path, mixed $value, array $options): string
    {
        if (is_string($value) && array_key_exists($value, $options)) {
            return $value;
        }
        if ($value !== null && $value !== '') {
            $this->errors[$path] = 'Choose one of the options.';
        }

        return (string) array_key_first($options);
    }

    /** @return array{label: string, to: string} */
    private function action(string $path, mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $label = $this->text("{$path}.label", $value['label'] ?? '', 40);
        $to = $this->text("{$path}.to", $value['to'] ?? '', 300);
        if ($to !== '' && ! in_array($to, self::ACTION_SHORTCUTS, true) && preg_match('/^#[a-z0-9][a-z0-9-]{0,39}$/', $to) !== 1) {
            $to = $this->url("{$path}.to", $to, []);
        }
        if ($label !== '' && $to === '') {
            $this->errors["{$path}.to"] = 'Choose where this button goes.';
        }

        return ['label' => $label, 'to' => $to];
    }

    private function list(string $key, array $field, mixed $value): array
    {
        $items = array_values(array_filter(is_array($value) ? $value : [], fn ($item) => $item !== null));
        $max = (int) ($field['max_items'] ?? 10);
        if (count($items) > $max) {
            $this->errors[$key] = "Up to {$max} items.";
            $items = array_slice($items, 0, $max);
        }

        $out = [];
        foreach ($items as $i => $item) {
            $path = "{$key}.{$i}";
            if (is_string($field['item'])) {
                $clean = $this->scalar($path, $field['item'], $item);
                if ($clean !== '') {
                    $out[] = $clean;
                }

                continue;
            }

            $row = [];
            foreach ($field['item'] as $name => $type) {
                $row[$name] = $this->scalar("{$path}.{$name}", $type, is_array($item) ? ($item[$name] ?? null) : null);
            }
            // Rows left empty in the editor are dropped.
            if (array_filter($row, fn ($v) => $v !== '' && $v !== false) !== []) {
                $out[] = $row;
            }
        }

        return $out;
    }

    private function scalar(string $path, string $type, mixed $value): string|bool
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'icon' => $this->icon($path, $value),
            'phone' => $this->phone($path, $value),
            'email' => $this->email($path, $value),
            'image' => $this->image($path, $value),
            'textarea' => $this->text($path, $value, 600),
            default => $this->text($path, $value, 200),
        };
    }

    private function text(string $path, mixed $value, int $max): string
    {
        $text = is_scalar($value) ? trim(str_replace("\0", '', (string) $value)) : '';
        if (mb_strlen($text) > $max) {
            $this->errors[$path] = "Keep this to {$max} characters or fewer.";
        }

        return mb_substr($text, 0, $max);
    }

    private function email(string $path, mixed $value): string
    {
        $email = $this->text($path, $value, 254);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$path] = 'Enter a valid email address.';
        }

        return $email;
    }

    private function phone(string $path, mixed $value): string
    {
        $phone = preg_replace('/[\s().-]/', '', $this->text($path, $value, 20));
        if ($phone !== '' && preg_match(self::PHONE_PATTERN, $phone) !== 1) {
            $this->errors[$path] = 'Use the international format with country code, e.g. +60123456789.';
        }

        return $phone;
    }

    private function url(string $path, mixed $value, array $hosts): string
    {
        $url = $this->text($path, $value, 300);
        if ($url === '') {
            return '';
        }
        $host = parse_url($url, PHP_URL_HOST);
        if (! str_starts_with($url, 'https://') || filter_var($url, FILTER_VALIDATE_URL) === false
            || ($hosts !== [] && ! in_array($host, $hosts, true))) {
            $this->errors[$path] = $hosts !== []
                ? 'Use a link that starts with https://'.$hosts[0].'/'
                : 'Use a link that starts with https://';
        }

        return $url;
    }

    private function icon(string $path, mixed $value): string
    {
        $icon = is_string($value) ? $value : '';
        if ($icon !== '' && ! $this->icons->has($icon)) {
            $this->errors[$path] = 'Pick an icon from the list.';

            return '';
        }

        return $icon;
    }
}
