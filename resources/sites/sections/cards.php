<?php
/**
 * Services, rooms, menu or products. Layouts: grid-3, grid-2, grid-4, list, photos, people (portraits).
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 * @var callable(mixed): ?string $picture
 */
$items = array_values(array_filter((array) ($props['items'] ?? []), static fn ($i) => is_array($i) && (($i['name'] ?? '') !== '' || ($i['image'] ?? '') !== '')));
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
<?php if ($items !== []): ?>
    <ul class="cards cards--<?= e($block['variant']) ?>" role="list">
<?php foreach ($items as $item): $img = $picture($item['image'] ?? null); ?>
      <li class="card<?= $img !== null ? ' card--has-image' : '' ?>">
<?php if ($img !== null): ?>
        <img class="card__image" src="<?= e($img) ?>" alt="" loading="lazy" decoding="async">
<?php elseif (($item['icon'] ?? '') !== ''): ?>
        <span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-<?= e($item['icon']) ?>"></use></svg></span>
<?php endif; ?>
        <div class="card__body">
<?php if (($item['name'] ?? '') !== ''): ?>
          <h3><?= e($item['name']) ?></h3>
<?php endif; ?>
<?php if (($item['text'] ?? '') !== ''): ?>
          <p><?= e($item['text']) ?></p>
<?php endif; ?>
<?php if (($item['price'] ?? '') !== ''): ?>
          <p class="card__price"><?= e($item['price']) ?></p>
<?php endif; ?>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </div>
</section>
