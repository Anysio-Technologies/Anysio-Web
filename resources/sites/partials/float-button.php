<?php
/**
 * Floating "WhatsApp" (or "Call") button for quick contact on mobile.
 *
 * @var array<string, mixed> $content
 * @var string $mode  whatsapp | call
 */
$phones = array_values(array_filter((array) ($content['phones'] ?? []), static fn ($p) => is_array($p) && preg_match('/^\+[1-9]\d{6,14}$/', (string) ($p['e164'] ?? '')) === 1));
if ($phones === []) {
    return;
}
$wa = null;
foreach ($phones as $p) {
    if (! empty($p['whatsapp'])) {
        $wa = $p;
        break;
    }
}
if (($mode ?? 'whatsapp') === 'whatsapp' && $wa !== null): ?>
<a class="float-btn" href="https://wa.me/<?= e(ltrim($wa['e164'], '+')) ?>" rel="noopener" target="_blank" aria-label="Chat on WhatsApp"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"></use></svg><span>WhatsApp</span></a>
<?php else: ?>
<a class="float-btn float-btn--call" href="tel:<?= e($phones[0]['e164']) ?>" aria-label="Call <?= e($phones[0]['display'] ?? '') ?>"><svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg><span>Call us</span></a>
<?php endif;
