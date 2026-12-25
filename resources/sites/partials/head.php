<?php
/**
 * <head> for every website: SEO title/description, canonical or noindex (previews and demos),
 * self-hosted stylesheets and schema.org JSON-LD built from the business details.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $settings
 * @var array{sections: list<array<string, mixed>>} $page
 * @var \App\Services\Sites\Builder\PageLinks $links
 * @var callable(string): string $asset
 * @var callable(mixed): ?string $picture
 * @var string $nonce
 * @var bool $isDemo
 */
$tagline = (string) (($settings['tagline'] ?? '') !== '' ? $settings['tagline'] : $site->businessType);
$hero = null;
foreach ($page['sections'] as $s) {
    if ($s['type'] === 'hero') {
        $hero = (array) ($s['props'] ?? []);
        break;
    }
}
$pageTitle = (string) (($settings['seo_title'] ?? '') !== '' ? $settings['seo_title'] : $site->name.' | '.$tagline);
$description = (string) (($settings['seo_description'] ?? '') !== '' ? $settings['seo_description'] : (($hero['text'] ?? '') !== '' ? $hero['text'] : $tagline));
$shareImage = $picture($hero['image'] ?? null) ?? $asset('img/favicon.svg');
$logo = $picture($settings['logo'] ?? null);

$locations = array_values(array_filter((array) ($settings['locations'] ?? []), 'is_array'));
$sameAs = array_values(array_filter([$settings['facebook'] ?? null, $settings['instagram'] ?? null], static fn ($u) => is_string($u) && str_starts_with($u, 'https://')));
$schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => $site->schemaType,
    'name' => $site->name,
    'description' => $description,
    'telephone' => $links->phones[0]['e164'] ?? null,
    'email' => $links->emails[0] ?? null,
    'address' => $locations[0]['address'] ?? null,
    'sameAs' => $sameAs ?: null,
]);
?>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($description) ?>">
<?php if ($isDemo || $site->canonicalUrl === null): ?>
  <meta name="robots" content="noindex, nofollow">
<?php else: ?>
  <link rel="canonical" href="<?= e(rtrim($site->canonicalUrl, '/') . '/') ?>">
  <meta property="og:url" content="<?= e(rtrim($site->canonicalUrl, '/') . '/') ?>">
<?php endif; ?>
<?php if ($site->googleVerification !== null && $site->googleVerification !== ''): ?>
  <meta name="google-site-verification" content="<?= e($site->googleVerification) ?>">
<?php endif; ?>
  <meta name="theme-color" content="<?= e($site->themeColor) ?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta property="og:image" content="<?= e($site->absolute($shareImage)) ?>">
<?php if ($logo !== null): ?>
  <link rel="icon" href="<?= e($logo) ?>" type="image/webp">
<?php else: ?>
  <link rel="icon" href="<?= e($asset('img/favicon.svg')) ?>" type="image/svg+xml">
<?php endif; ?>
  <link rel="stylesheet" href="<?= e($asset('css/site.css')) ?>">
<?php if ($site->themeCssUrl !== null): ?>
  <link rel="stylesheet" href="<?= e($site->themeCssUrl) ?>">
<?php endif; ?>
  <script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
</head>
