<?php
/**
 * Footer: name, what the business does, the menu, social links, year and the Anysio credit.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $settings
 * @var array{sections: list<array<string, mixed>>} $page
 */
$nav = [];
foreach ($page['sections'] as $s) {
    if (($s['menu'] ?? '') !== '') {
        $nav['#'.$s['id']] = $s['menu'];
    }
}
$social = array_filter([
    'Facebook' => str_starts_with((string) ($settings['facebook'] ?? ''), 'https://www.facebook.com/') ? $settings['facebook'] : null,
    'Instagram' => str_starts_with((string) ($settings['instagram'] ?? ''), 'https://www.instagram.com/') ? $settings['instagram'] : null,
]);
?>
<footer class="site-footer">
  <div class="container">
    <div class="site-footer__inner">
      <div>
        <strong><?= e($site->name) ?></strong>
        <p><?= e(($settings['tagline'] ?? '') !== '' ? $settings['tagline'] : $site->businessType) ?></p>
      </div>
<?php if ($nav !== [] || $social !== []): ?>
      <nav aria-label="Footer">
        <ul class="site-footer__links">
<?php foreach ($nav as $href => $label): ?>
          <li><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
<?php endforeach; ?>
<?php foreach ($social as $label => $url): ?>
          <li><a href="<?= e($url) ?>" rel="noopener" target="_blank"><?= e($label) ?></a></li>
<?php endforeach; ?>
        </ul>
      </nav>
<?php endif; ?>
    </div>
    <div class="site-footer__legal">
      <span>&copy; <?= e(date('Y')) ?> <?= e($site->name) ?>. All rights reserved.</span>
      <a href="<?= e($site->productUrl) ?>" rel="nofollow noopener" target="_blank">Website by Anysio Web</a>
    </div>
  </div>
</footer>
