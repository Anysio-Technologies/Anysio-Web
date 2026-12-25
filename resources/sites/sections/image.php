<?php
/**
 * One big picture. Layouts: wide, contained, caption-side.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable(mixed): ?string $picture
 * @var bool $isEditing
 */
$url = $picture($props['image'] ?? null);
$caption = (string) ($props['caption'] ?? '');
if ($url === null && ! $isEditing) {
    return; // nothing to show visitors yet
}
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-label="<?= e($props['image_alt'] ?? 'Picture') ?>">
  <div class="<?= $block['variant'] === 'wide' ? 'picture-wide' : 'container' ?>">
<?php if ($url === null): ?>
    <p class="placeholder container">Choose a picture for this section in the editor.</p>
<?php else: ?>
    <figure class="picture picture--<?= e($block['variant']) ?>">
      <img src="<?= e($url) ?>" alt="<?= e($props['image_alt'] ?? '') ?>" loading="lazy" decoding="async">
<?php if ($caption !== ''): ?>
      <figcaption><?= e($caption) ?></figcaption>
<?php endif; ?>
    </figure>
<?php endif; ?>
  </div>
</section>
