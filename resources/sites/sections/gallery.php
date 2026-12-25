<?php
/**
 * Photo gallery. Layouts: grid-3, grid-2, grid-4, feature (first photo big).
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 * @var bool $isEditing
 * @var callable(mixed): ?string $picture
 * @var bool $isDemo
 */
$photos = [];
foreach ((array) ($props['images'] ?? []) as $item) {
    $url = is_array($item) ? $picture($item['image'] ?? null) : null;
    if ($url !== null) {
        $photos[] = ['url' => $url, 'caption' => (string) ($item['caption'] ?? '')];
    }
}
if ($photos === [] && ! $isEditing) {
    return; // nothing to show visitors yet
}
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
<?php if ($photos === []): ?>
    <p class="placeholder">Add photos to this gallery in the editor.</p>
<?php else: ?>
    <ul class="gallery gallery--<?= e($block['variant']) ?>" role="list">
<?php foreach ($photos as $p): ?>
      <li>
        <figure>
          <img src="<?= e($p['url']) ?>" alt="<?= e($p['caption']) ?>" loading="lazy" decoding="async">
<?php if ($p['caption'] !== ''): ?>
          <figcaption><?= e($p['caption']) ?></figcaption>
<?php endif; ?>
        </figure>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </div>
</section>
