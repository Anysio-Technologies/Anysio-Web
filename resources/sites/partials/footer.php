<?php
/**
 * Site footer with the business name, short nav, current year and Anysio credit.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $content
 * @var array<string, string> $nav
 */
$nav = array_slice($nav ?? [], 0, 6, true);
?>
<footer class="site-footer">
  <div class="container">
    <div class="site-footer__inner">
      <div>
        <strong><?= e($site->name) ?></strong>
        <p><?= e($content['footer_text'] ?? ($content['tagline'] ?? $site->businessType)) ?></p>
      </div>
<?php if ($nav !== []): ?>
      <nav aria-label="Footer">
        <ul class="site-footer__links">
<?php foreach ($nav as $href => $label): ?>
          <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php endif; ?>
    </div>
    <div class="site-footer__legal">
      <span>&copy; <?= e(date('Y')) ?> <?= e($site->name) ?>. All rights reserved.</span>
      <span>Website by Anysio Web</span>
    </div>
  </div>
</footer>
