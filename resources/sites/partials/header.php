<?php
/**
 * Skip link, icon sprite and sticky header with brand, short nav (max 5 items)
 * and one call to action. Works without JavaScript.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $content
 * @var callable $partial
 * @var array<string, string> $nav  anchor => label
 * @var array{label: string, href: string}|null $cta
 */
$nav = array_slice($nav ?? [], 0, 5, true);
$cta = $cta ?? null;
$initials = (string) ($content['brand_initials'] ?? $site->initials);
?>
<a class="skip-link" href="#main">Skip to content</a>
<?php $partial('icons') ?>
<header class="site-header">
  <div class="container site-header__inner">
    <a class="brand" href="#top" aria-label="<?= e($site->name) ?>, back to top">
      <span class="brand__mark" aria-hidden="true"><?= e($initials) ?></span>
      <span><?= e($site->name) ?><span class="brand__sub"><?= e($content['brand_sub'] ?? $site->businessType) ?></span></span>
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
    <a class="btn btn--solid btn--small site-header__cta" href="<?= e($cta['href']) ?>"><?= e($cta['label']) ?></a>
<?php endif; ?>
  </div>
</header>
