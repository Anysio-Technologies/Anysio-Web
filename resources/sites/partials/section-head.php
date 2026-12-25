<?php
/**
 * Kicker, title and introduction at the top of a section.
 *
 * @var array{id: string} $block
 * @var array<string, mixed> $props
 * @var bool $hideTitle  keep the heading for screen readers only
 */
$kicker = (string) ($props['kicker'] ?? '');
$title = (string) ($props['title'] ?? '');
$intro = (string) ($props['intro'] ?? '');
if ($kicker === '' && $title === '' && $intro === '') {
    return;
}
?>
    <div class="section__head">
<?php if ($kicker !== ''): ?>
      <p class="section__kicker"><?= e($kicker) ?></p>
<?php endif; ?>
<?php if ($title !== ''): ?>
      <h2 id="<?= e($block['id']) ?>-title"<?= ! empty($hideTitle) ? ' class="visually-hidden"' : '' ?>><?= e($title) ?></h2>
<?php endif; ?>
<?php if ($intro !== ''): ?>
      <p class="section__intro"><?= e($intro) ?></p>
<?php endif; ?>
    </div>
