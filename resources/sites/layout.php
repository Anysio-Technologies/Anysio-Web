<?php
/**
 * Every website's page: head, header, the visible sections in the customer's order, footer.
 * Inputs are only $site, $page, $settings, $links, $asset, $picture, $partial, $section, $nonce and $isDemo.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array{sections: list<array<string, mixed>>} $page
 * @var callable $partial
 * @var callable(array): void $section
 */
?>
<!DOCTYPE html>
<html lang="<?= e($site->locale) ?>">
<?php $partial('head') ?>
<body class="<?= e($site->bodyClass) ?>">
<?php $partial('demo-banner') ?>
<?php $partial('header') ?>
<main id="main">
<?php foreach ($page['sections'] as $s) { $section($s); } ?>
<?php if ($page['sections'] === []): ?>
  <section class="block bg-plain align-center"><div class="container"><p>This website has no sections yet.</p></div></section>
<?php endif; ?>
</main>
<?php $partial('anysio-ad') ?>
<?php $partial('footer') ?>
<?php $partial('float-button') ?>
<?php $partial('anysio-tab') ?>
</body>
</html>
