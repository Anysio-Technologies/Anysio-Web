<?php
/**
 * <head> for every client site: SEO title/description, robots (demos are noindex),
 * self-hosted stylesheet and schema.org JSON-LD built from content fields.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var array<string, mixed> $content
 * @var callable(string): string $asset
 * @var string $nonce
 * @var bool $isDemo
 */
$tagline = (string) ($content['tagline'] ?? $site->businessType);
$pageTitle = (string) ($content['seo_title'] ?? ($site->name . ' | ' . $tagline));
$description = (string) ($content['seo_description'] ?? ($content['hero_text'] ?? $tagline));

$phones = array_values(array_filter((array) ($content['phones'] ?? []), 'is_array'));
$emails = array_values(array_filter((array) ($content['emails'] ?? []), 'is_string'));
$schema = array_filter([
    '@context' => 'https://schema.org',
    '@type' => $site->schemaType,
    'name' => $site->name,
    'description' => $description,
    'telephone' => $phones[0]['e164'] ?? null,
    'email' => $emails[0] ?? null,
    'address' => $content['locations'][0]['address'] ?? null,
    'sameAs' => isset($content['facebook']) && str_starts_with((string) $content['facebook'], 'https://') ? [$content['facebook']] : null,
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
  <meta property="og:image" content="<?= e($site->absolute($asset('img/hero.svg'))) ?>">
  <link rel="icon" href="<?= e($asset('img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e($asset('css/site.css')) ?>">
<?php if ($site->themeCssUrl !== null): ?>
  <link rel="stylesheet" href="<?= e($site->themeCssUrl) ?>">
<?php endif; ?>
  <script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
</head>
