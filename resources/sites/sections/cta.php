<?php
/**
 * Call to action. Layouts: band, split, boxed.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 */
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
    <div class="cta cta--<?= e($block['variant']) ?>">
      <div class="cta__text">
        <h2 id="<?= e($block['id']) ?>-title"><?= e($props['title'] ?? '') ?></h2>
<?php if (($props['text'] ?? '') !== ''): ?>
        <p><?= e($props['text']) ?></p>
<?php endif; ?>
      </div>
<?php $partial('buttons', ['actions' => [$props['primary'] ?? null, $props['secondary'] ?? null], 'classes' => ['btn--primary', 'btn--ghost']]) ?>
    </div>
  </div>
</section>
