<?php
/**
 * Floating WhatsApp or Call button for quick contact on phones (business details: float_button).
 *
 * @var array<string, mixed> $settings
 * @var \App\Services\Sites\Builder\PageLinks $links
 */
$mode = (string) ($settings['float_button'] ?? 'whatsapp');
if ($mode === 'none' || $links->phones === []) {
    return;
}
$wa = $links->whatsapp();
if ($mode === 'whatsapp' && $wa !== null): ?>
<a class="float-btn" href="https://wa.me/<?= e(ltrim($wa['e164'], '+')) ?>" rel="noopener" target="_blank" aria-label="Chat on WhatsApp"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"></use></svg><span>WhatsApp</span></a>
<?php else: ?>
<a class="float-btn float-btn--call" href="tel:<?= e($links->phones[0]['e164']) ?>" aria-label="Call <?= e($links->phones[0]['display'] ?? '') ?>"><svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg><span>Call us</span></a>
<?php endif;
