<?php
/**
 * Short reasons to choose you. Layouts: boxes, inline, big.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 */
$items = array_values(array_filter((array) ($props['items'] ?? []), static fn ($i) => is_string($i) && $i !== ''));
if ($items === []) {
    return;
}
$icon = (string) (($props['icon'] ?? '') !== '' ? $props['icon'] : 'check');
$title = (string) ($props['title'] ?? '');
?>
<section class="<?= e($block['class']) ?> block--compact" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
    <h2 id="<?= e($block['id']) ?>-title"<?= $title === '' ? ' class="visually-hidden"' : ' class="highlights__title"' ?>><?= e($title !== '' ? $title : 'Highlights') ?></h2>
    <ul class="highlights highlights--<?= e($block['variant']) ?>" role="list">
<?php foreach ($items as $item): ?>
      <li><?php if ($block['variant'] !== 'big'): ?><svg class="icon" aria-hidden="true"><use href="#i-<?= e($icon) ?>"></use></svg><?php endif; ?><span><?= e($item) ?></span></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
