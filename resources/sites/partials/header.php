<?php
/**
 * Skip link, icon sprite and the header: logo (or initials), name, menu built from the sections the customer
 * gave a menu label, and one button. Colour, where the logo and menu sit, logo size, name and button are classes
 * on <body> (header-*, logo-*, menu-*, logo-size-*, brand-*, header-button-*), so this markup never changes.
 * Works without JavaScript.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $settings
 * @var array{sections: list<array<string, mixed>>} $page
 * @var \App\Services\Sites\Builder\PageLinks $links
 * @var callable $partial
 * @var callable(mixed): ?string $picture
 */
$nav = [];
$contactId = null;
foreach ($page['sections'] as $s) {
    if (($s['menu'] ?? '') !== '') {
        $nav['#'.$s['id']] = $s['menu'];
    }
    if ($s['type'] === 'contact' && $contactId === null) {
        $contactId = $s['id'];
    }
}
$nav = array_slice($nav, 0, 6, true);
$cta = $contactId !== null
    ? $links->button(['label' => 'Contact us', 'to' => '#'.$contactId])
    : ($links->button(['label' => 'WhatsApp us', 'to' => 'whatsapp']) ?? $links->button(['label' => 'Call us', 'to' => 'call']));
$logo = $picture($settings['logo'] ?? null);
$tagline = (string) (($settings['tagline'] ?? '') !== '' ? $settings['tagline'] : $site->businessType);
?>
<a class="skip-link" href="#main">Skip to content</a>
<?php $partial('icons') ?>
<header class="site-header" id="top">
  <div class="container site-header__inner">
    <a class="brand" href="#top" aria-label="<?= e($site->name) ?>, back to top">
<?php if ($logo !== null): ?>
      <img class="brand__logo" src="<?= e($logo) ?>" alt="">
<?php else: ?>
      <span class="brand__mark" aria-hidden="true"><?= e($site->initials) ?></span>
<?php endif; ?>
      <span class="brand__text"><?= e($site->name) ?><span class="brand__sub"><?= e($tagline) ?></span></span>
    </a>
<?php if ($nav !== []): ?>
    <nav class="site-nav" aria-label="Main">
      <ul>
<?php foreach ($nav as $href => $label): ?>
        <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
<?php endforeach; ?>
      </ul>
    </nav>
<?php endif; ?>
<?php if ($cta !== null): ?>
    <a class="btn btn--solid btn--small site-header__cta" href="<?= e($cta['href']) ?>"<?= $cta['external'] ? ' rel="noopener" target="_blank"' : '' ?>><?= e($cta['label']) ?></a>
<?php endif; ?>
  </div>
</header>
