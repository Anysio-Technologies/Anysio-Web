<?php
/**
 * Grid of cards from a list field of {name, text} items (services, rooms, practice areas...).
 *
 * @var string $id
 * @var string $kicker
 * @var string $title
 * @var string|null $intro
 * @var list<array{name: string, text?: string, icon?: string}> $items
 * @var string $icon  default icon for items without one
 * @var bool $alt
 */
$items = array_values(array_filter($items ?? [], static fn ($i) => is_array($i) && ($i['name'] ?? '') !== ''));
if ($items === []) {
    return;
}
?>
<section class="section<?= ! empty($alt) ? ' section--alt' : '' ?>" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
  <div class="container">
    <div class="section__head">
      <p class="section__kicker"><?= e($kicker ?? '') ?></p>
      <h2 id="<?= e($id) ?>-title"><?= e($title) ?></h2>
<?php if (($intro ?? '') !== ''): ?>
      <p class="section__intro"><?= e($intro) ?></p>
<?php endif; ?>
    </div>
    <ul class="cards" role="list">
<?php foreach ($items as $item): ?>
      <li class="card">
        <span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-<?= e($item['icon'] ?? ($icon ?? 'check')) ?>"></use></svg></span>
        <h3><?= e($item['name']) ?></h3>
<?php if (($item['text'] ?? '') !== ''): ?>
        <p><?= e($item['text']) ?></p>
<?php endif; ?>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
