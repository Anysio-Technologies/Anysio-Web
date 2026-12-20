<?php
/**
 * Precision Engineering Works (Engineering workshop, India): improved demo website, CSV lead #36.
 *
 * Old site: https://pewpune.in/
 * Problems fixed: Unreadable logo; generic template; '100% satisfied' counters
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
    '#products' => 'Products',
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
<body class="site site--industrial">
<?php $partial('demo-banner') ?>
<?php $partial('header', ['nav' => $nav, 'cta' => ['label' => 'Get a quote', 'href' => '#contact']]) ?>
<main id="main">
<?php $partial('hero', ['variant' => 'split', 'primary' => ['label' => 'Request a quote', 'href' => '#contact', 'icon' => 'mail'], 'secondary' => $chat ?? $call, 'facts' => $content['hero_facts'] ?? []]); ?>
<?php $partial('highlights', ['title' => 'Why choose us']); ?>
<?php $partial('cards', ['id' => 'products', 'kicker' => 'Products', 'title' => $content['services_title'] ?? 'Products', 'intro' => $content['services_intro'] ?? null, 'items' => $content['services'] ?? [], 'icon' => 'check', 'alt' => false]); ?>
<?php $partial('about', ['id' => 'about', 'kicker' => 'About us', 'asideTitle' => $content['aside_title'] ?? null, 'asideItems' => $content['aside_items'] ?? [], 'alt' => true]); ?>
<?php $partial('cta-band', ['title' => $content['cta_title'] ?? 'Have a project in mind?', 'text' => $content['cta_text'] ?? null, 'actions' => array_values(array_filter([$chat, $call, $mail]))]); ?>
<?php $partial('contact', ['id' => 'contact', 'kicker' => 'Enquiries', 'title' => $content['contact_title'] ?? 'Get in touch', 'intro' => $content['contact_intro'] ?? null, 'alt' => false]); ?>
</main>
<?php $partial('footer', ['nav' => $nav]) ?>
</body>
</html>
