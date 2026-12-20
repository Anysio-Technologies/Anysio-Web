<?php
/**
 * Ngeri Omiti & Bush Advocates (Law firm, Kenya): improved demo website, CSV lead #41.
 *
 * Old site: https://nobadvocates.co.ke/
 * Problems fixed: Washed-out, very low contrast; text hard to read
 *
 * Follows the site template contract (docs/architecture.md, section 5.2):
 * inputs are only $site, $content, $asset, $partial, $nonce and $isDemo; every value is
 * escaped with e(); text comes from $content (defaults in site.json); shared markup lives in
 * resources/views/sites/partials. Edit content in site.json, layout here, styles in assets/css/theme.css.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $content
 * @var callable $partial
 * @var bool $isDemo
 */

$nav = [
    '#practice' => 'Practice areas',
    '#about' => 'About',
    '#contact' => 'Contact',
];

// Contact shortcuts used by the hero and call-to-action buttons.
$phones = array_values(array_filter((array) ($content['phones'] ?? []), 'is_array'));
$whatsapp = array_values(array_filter($phones, static fn (array $p): bool => ! empty($p['whatsapp'])))[0] ?? null;
$email = ((array) ($content['emails'] ?? []))[0] ?? null;
$call = isset($phones[0]['e164']) ? ['label' => 'Call ' . ($phones[0]['display'] ?? ''), 'href' => 'tel:' . $phones[0]['e164'], 'icon' => 'phone'] : null;
$chat = $whatsapp !== null ? ['label' => 'WhatsApp us', 'href' => 'https://wa.me/' . ltrim((string) $whatsapp['e164'], '+'), 'icon' => 'whatsapp'] : null;
$mail = is_string($email) ? ['label' => 'Email us', 'href' => 'mailto:' . $email, 'icon' => 'mail'] : null;
?>
<!DOCTYPE html>
<html lang="<?= e($site->locale) ?>">
<?php $partial('head') ?>
<body class="site site--pro">
<?php $partial('demo-banner') ?>
<?php $partial('header', ['nav' => $nav, 'cta' => ['label' => 'Contact us', 'href' => '#contact']]) ?>
<main id="main">
<?php $partial('hero', ['variant' => 'split', 'primary' => ['label' => 'Book a consultation', 'href' => '#contact', 'icon' => 'calendar'], 'secondary' => $call, 'facts' => $content['hero_facts'] ?? []]); ?>
<?php $partial('about', ['id' => 'about', 'kicker' => 'About us', 'asideTitle' => $content['aside_title'] ?? null, 'asideItems' => $content['aside_items'] ?? [], 'alt' => false]); ?>
<?php $partial('cards', ['id' => 'practice', 'kicker' => 'How we help', 'title' => $content['services_title'] ?? 'Practice areas', 'intro' => $content['services_intro'] ?? null, 'items' => $content['services'] ?? [], 'icon' => 'check', 'alt' => true]); ?>
<?php $partial('highlights', ['title' => 'Why choose us']); ?>
<?php $partial('contact', ['id' => 'contact', 'kicker' => 'Contact', 'title' => $content['contact_title'] ?? 'Get in touch', 'intro' => $content['contact_intro'] ?? null, 'alt' => false]); ?>
</main>
<?php $partial('footer', ['nav' => $nav]) ?>
</body>
</html>
