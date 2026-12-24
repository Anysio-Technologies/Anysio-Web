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

    /** @var array<string, string> */
    private array $errors = [];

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
            default => $this->text($key, $value, (int) ($field['max'] ?? self::DEFAULT_MAX)),
        };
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
