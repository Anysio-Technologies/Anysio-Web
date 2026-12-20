<?php
/**
 * Full-width call to action in the primary colour.
 *
 * @var string $title
 * @var string|null $text
 * @var list<array{label: string, href: string, icon?: string}> $actions
 */
$actions = array_values(array_filter($actions ?? [], static fn ($a) => is_array($a) && ($a['href'] ?? '') !== ''));
?>
<section class="section section--primary cta-band" aria-labelledby="cta-title">
  <div class="container">
    <h2 id="cta-title"><?= e($title) ?></h2>
<?php if (($text ?? '') !== ''): ?>
    <p><?= e($text) ?></p>
<?php endif; ?>
<?php if ($actions !== []): ?>
    <div class="hero__actions">
<?php foreach ($actions as $i => $a): ?>
      <a class="btn <?= $i === 0 ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e($a['href']) ?>"<?= str_starts_with($a['href'], 'https://') ? ' rel="noopener" target="_blank"' : '' ?>>
<?php if (isset($a['icon'])): ?>
        <svg class="icon" aria-hidden="true"><use href="#i-<?= e($a['icon']) ?>"></use></svg>
<?php endif; ?>
        <?= e($a['label']) ?>
      </a>
<?php endforeach; ?>
    </div>
<?php endif; ?>
  </div>
</section>
