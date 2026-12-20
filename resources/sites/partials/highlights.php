<?php
/**
 * Short "why choose us" strip from the `highlights` list field.
 *
 * @var array<string, mixed> $content
 * @var string|null $title  visually hidden heading
 * @var string $icon
 */
$items = array_values(array_filter((array) ($content['highlights'] ?? []), static fn ($i) => is_string($i) && $i !== ''));
if ($items === []) {
    return;
}
$icon = $icon ?? 'check';
?>
<section class="section section--alt section--compact" aria-labelledby="highlights-title">
  <div class="container">
    <h2 class="visually-hidden" id="highlights-title"><?= e($title ?? 'Highlights') ?></h2>
    <ul class="highlights">
<?php foreach ($items as $item): ?>
      <li><svg class="icon" aria-hidden="true"><use href="#i-<?= e($icon) ?>"></use></svg><span><?= e($item) ?></span></li>
<?php endforeach; ?>
    </ul>
  </div>
</section>
