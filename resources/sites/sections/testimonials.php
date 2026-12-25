<?php
/**
 * Customer quotes. Layouts: cards, quote.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 * @var bool $isEditing
 */
$items = array_values(array_filter((array) ($props['items'] ?? []), static fn ($i) => is_array($i) && ($i['quote'] ?? '') !== ''));
if ($items === [] && ! $isEditing) {
    return; // nothing to show visitors yet
}
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
<?php if ($items === []): ?>
    <p class="placeholder">Add what your customers say in the editor.</p>
<?php else: ?>
    <ul class="quotes quotes--<?= e($block['variant']) ?>" role="list">
<?php foreach ($items as $q): ?>
      <li>
        <figure class="quote">
          <blockquote><p><?= e($q['quote']) ?></p></blockquote>
<?php if (($q['name'] ?? '') !== ''): ?>
          <figcaption><strong><?= e($q['name']) ?></strong><?php if (($q['detail'] ?? '') !== ''): ?> <span><?= e($q['detail']) ?></span><?php endif; ?></figcaption>
<?php endif; ?>
        </figure>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </div>
</section>
