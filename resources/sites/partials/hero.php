<?php
/**
 * Hero section.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $content
 * @var callable(string): string $asset
 * @var string $variant  split | center | banner
 * @var array{label: string, href: string, icon?: string}|null $primary
 * @var array{label: string, href: string, icon?: string}|null $secondary
 * @var list<array{icon: string, text: string}> $facts
 */
$variant = in_array($variant ?? 'split', ['split', 'center', 'banner'], true) ? $variant : 'split';
$buttons = array_values(array_filter([
    isset($primary) ? $primary + ['class' => 'btn--primary'] : null,
    isset($secondary) ? $secondary + ['class' => 'btn--ghost'] : null,
]));
$facts = array_values(array_filter($facts ?? [], static fn ($f) => is_array($f) && ($f['text'] ?? '') !== ''));
?>
<section class="hero hero--<?= e($variant) ?>" id="top" aria-labelledby="hero-title">
  <div class="container hero__inner">
    <div>
      <p class="hero__eyebrow"><?= e($content['tagline'] ?? $site->businessType) ?></p>
      <h1 id="hero-title"><?= e($content['hero_title'] ?? $site->name) ?></h1>
<?php if (($content['hero_text'] ?? '') !== ''): ?>
      <p class="hero__lead"><?= e($content['hero_text']) ?></p>
<?php endif; ?>
<?php if ($buttons !== []): ?>
      <div class="hero__actions">
<?php foreach ($buttons as $b): ?>
        <a class="btn <?= e($b['class']) ?>" href="<?= e($b['href']) ?>"<?= str_starts_with($b['href'], 'https://') ? ' rel="noopener" target="_blank"' : '' ?>>
<?php if (isset($b['icon'])): ?>
          <svg class="icon" aria-hidden="true"><use href="#i-<?= e($b['icon']) ?>"></use></svg>
<?php endif; ?>
          <?= e($b['label']) ?>
        </a>
<?php endforeach; ?>
      </div>
<?php endif; ?>
<?php if ($facts !== []): ?>
      <ul class="hero__facts">
<?php foreach ($facts as $f): ?>
        <li><svg class="icon" aria-hidden="true"><use href="#i-<?= e($f['icon']) ?>"></use></svg><?= e($f['text']) ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </div>
    <div class="hero__art">
      <img src="<?= e($asset('img/hero.svg')) ?>" alt="" width="640" height="480" decoding="async" fetchpriority="high">
    </div>
  </div>
</section>
