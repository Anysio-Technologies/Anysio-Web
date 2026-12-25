<?php
/**
 * Top banner. Layouts: split (picture right), split-left, center (no picture), banner (picture behind), stacked.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $settings
 * @var callable $partial
 * @var callable(mixed): ?string $picture
 */
$image = $block['variant'] === 'center' ? null : $picture($props['image'] ?? null);
$facts = array_values(array_filter((array) ($props['facts'] ?? []), static fn ($f) => is_array($f) && ($f['text'] ?? '') !== ''));
$eyebrow = (string) ($props['eyebrow'] ?? '');
?>
<section class="<?= e($block['class']) ?> hero<?= $image === null ? ' hero--no-image' : '' ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
<?php if ($image !== null && $block['variant'] === 'banner'): ?>
  <img class="hero__bg" src="<?= e($image) ?>" alt="" decoding="async" fetchpriority="high">
<?php endif; ?>
  <div class="container hero__inner">
    <div class="hero__text">
<?php if ($eyebrow !== ''): ?>
      <p class="hero__eyebrow"><?= e($eyebrow) ?></p>
<?php endif; ?>
      <h1 id="<?= e($block['id']) ?>-title"><?= e(($props['title'] ?? '') !== '' ? $props['title'] : $site->name) ?></h1>
<?php if (($props['text'] ?? '') !== ''): ?>
      <p class="hero__lead"><?= e($props['text']) ?></p>
<?php endif; ?>
<?php $partial('buttons', ['actions' => [$props['primary'] ?? null, $props['secondary'] ?? null], 'classes' => ['btn--primary', 'btn--ghost']]) ?>
<?php if ($facts !== []): ?>
      <ul class="hero__facts">
<?php foreach ($facts as $f): ?>
        <li><?php if (($f['icon'] ?? '') !== ''): ?><svg class="icon" aria-hidden="true"><use href="#i-<?= e($f['icon']) ?>"></use></svg><?php endif; ?><?= e($f['text']) ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
    </div>
<?php if ($image !== null && $block['variant'] !== 'banner'): ?>
    <div class="hero__art">
      <img src="<?= e($image) ?>" alt="<?= e($props['image_alt'] ?? '') ?>" decoding="async" fetchpriority="high">
    </div>
<?php endif; ?>
  </div>
</section>
