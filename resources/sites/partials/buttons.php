<?php
/**
 * A row of buttons from actions ({label, to}); ones that cannot work yet are left out.
 *
 * @var \App\Services\Sites\Builder\PageLinks $links
 * @var list<mixed> $actions
 * @var list<string> $classes  one per button, e.g. ['btn--primary', 'btn--ghost']
 */
$buttons = [];
foreach ($actions ?? [] as $i => $action) {
    $b = $links->button($action);
    if ($b !== null) {
        $buttons[] = $b + ['class' => $classes[$i] ?? 'btn--ghost'];
    }
}
if ($buttons === []) {
    return;
}
?>
      <div class="actions">
<?php foreach ($buttons as $b): ?>
        <a class="btn <?= e($b['class']) ?>" href="<?= e($b['href']) ?>"<?= $b['external'] ? ' rel="noopener" target="_blank"' : '' ?>>
<?php if ($b['icon'] !== null): ?>
          <svg class="icon" aria-hidden="true"><use href="#i-<?= e($b['icon']) ?>"></use></svg>
<?php endif; ?>
          <?= e($b['label']) ?>
        </a>
<?php endforeach; ?>
      </div>
