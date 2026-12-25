<?php
/**
 * About. Layouts: aside (text + list), image-right, image-left, text (text only).
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 * @var callable(mixed): ?string $picture
 */
$list = array_values(array_filter((array) ($props['list'] ?? []), static fn ($i) => is_string($i) && $i !== ''));
$image = in_array($block['variant'], ['image-right', 'image-left'], true) ? $picture($props['image'] ?? null) : null;
$showList = $list !== [] && $block['variant'] !== 'text';
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
    <div class="about<?= ($image !== null || $showList) ? ' about--two' : '' ?>">
      <div class="about__body prose">
        <?= (string) ($props['body'] ?? '') /* rich text: sanitised on save (RichText) */ ?>
<?php if ($showList && $image !== null): ?>
        <ul class="checklist">
<?php foreach ($list as $item): ?>
          <li><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg><span><?= e($item) ?></span></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
      </div>
<?php if ($image !== null): ?>
      <figure class="about__image"><img src="<?= e($image) ?>" alt="<?= e($props['image_alt'] ?? '') ?>" loading="lazy" decoding="async"></figure>
<?php elseif ($showList): ?>
      <aside class="about__aside">
<?php if (($props['list_title'] ?? '') !== ''): ?>
        <h3><?= e($props['list_title']) ?></h3>
<?php endif; ?>
        <ul class="checklist">
<?php foreach ($list as $item): ?>
          <li><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg><span><?= e($item) ?></span></li>
<?php endforeach; ?>
        </ul>
      </aside>
<?php endif; ?>
    </div>
  </div>
</section>
