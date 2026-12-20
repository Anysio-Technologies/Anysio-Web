<?php
/**
 * About section: rich text body (sanitised on save) plus an optional checklist aside.
 *
 * @var array<string, mixed> $content
 * @var string $id
 * @var string $kicker
 * @var string|null $asideTitle
 * @var list<string> $asideItems
 * @var bool $alt
 */
$asideItems = array_values(array_filter($asideItems ?? [], static fn ($i) => is_string($i) && $i !== ''));
?>
<section class="section<?= ! empty($alt) ? ' section--alt' : '' ?>" id="<?= e($id ?? 'about') ?>" aria-labelledby="<?= e($id ?? 'about') ?>-title">
  <div class="container">
    <div class="section__head">
      <p class="section__kicker"><?= e($kicker ?? 'About us') ?></p>
      <h2 id="<?= e($id ?? 'about') ?>-title"><?= e($content['about_title'] ?? 'About us') ?></h2>
    </div>
    <div class="about">
      <div class="about__body">
        <?= $content['about_html'] ?? '' /* richtext field: HTMLPurifier-sanitised on save */ ?>
      </div>
<?php if ($asideItems !== []): ?>
      <aside class="about__aside">
        <h3><?= e($asideTitle ?? 'At a glance') ?></h3>
        <ul class="checklist">
<?php foreach ($asideItems as $item): ?>
          <li><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg><span><?= e($item) ?></span></li>
<?php endforeach; ?>
        </ul>
      </aside>
<?php endif; ?>
    </div>
  </div>
</section>
