<?php

namespace App\Services\Sites\Builder;

use App\Services\Sites\ContentSchema;

/**
 * Read-only helper the renderer gives to layouts: turns a button's target (call, whatsapp, email, #section
 * or an https link) into a safe href, using the website's own business details. Targets that cannot work
 * (no phone number yet, a hidden or deleted section) give null, so the button is left out.
 */
final class PageLinks
{
    /** @var list<array{label?: string, display?: string, e164: string, whatsapp?: bool}> */
    public readonly array $phones;

    /** @var list<string> */
    public readonly array $emails;

    /** @var array<string, true> */
    private array $anchors;

    public function __construct(array $settings, array $visibleSectionIds)
    {
        $this->phones = array_values(array_filter((array) ($settings['phones'] ?? []),
            static fn ($p) => is_array($p) && preg_match(ContentSchema::PHONE_PATTERN, (string) ($p['e164'] ?? '')) === 1));
        $this->emails = array_values(array_filter((array) ($settings['emails'] ?? []),
            static fn ($m) => is_string($m) && filter_var($m, FILTER_VALIDATE_EMAIL) !== false));
        $this->anchors = array_fill_keys($visibleSectionIds, true);
    }

    public function whatsapp(): ?array
    {
        foreach ($this->phones as $p) {
            if (! empty($p['whatsapp'])) {
                return $p;
            }
        }

        return null;
    }

    public function hasAnchor(string $id): bool
    {
        return isset($this->anchors[$id]);
    }

    /** @return array{href: string, label: string, icon: string|null, external: bool}|null */
    public function button(mixed $action): ?array
    {
        if (! is_array($action) || trim((string) ($action['label'] ?? '')) === '') {
            return null;
        }
        $to = (string) ($action['to'] ?? '');
        $label = trim((string) $action['label']);
        $wa = $this->whatsapp();

        return match (true) {
            $to === 'call' && $this->phones !== [] => ['href' => 'tel:'.$this->phones[0]['e164'], 'label' => $label, 'icon' => 'phone', 'external' => false],
            $to === 'whatsapp' && $wa !== null => ['href' => 'https://wa.me/'.ltrim($wa['e164'], '+'), 'label' => $label, 'icon' => 'whatsapp', 'external' => true],
            $to === 'email' && $this->emails !== [] => ['href' => 'mailto:'.$this->emails[0], 'label' => $label, 'icon' => 'mail', 'external' => false],
            str_starts_with($to, '#') && $this->hasAnchor(substr($to, 1)) => ['href' => $to, 'label' => $label, 'icon' => null, 'external' => false],
            str_starts_with($to, 'https://') && filter_var($to, FILTER_VALIDATE_URL) !== false => ['href' => $to, 'label' => $label, 'icon' => 'arrow', 'external' => true],
            default => null,
        };
    }
}
