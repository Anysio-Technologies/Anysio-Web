<?php
/**
 * "Demo prepared by Anysio" bar. Rendered only on private demo links ($isDemo),
 * never on trial or live sites. Shows what was improved and the trial offer.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var bool $isDemo
 */
if (! $isDemo) {
    return;
}
$lead = $site->lead;
$fixes = array_values(array_filter((array) ($lead['fixes'] ?? []), 'is_string'));
$money = static function (?int $minor, string $currency): ?string {
    if ($minor === null) {
        return null;
    }
    $major = $minor / 100;
    return $currency . ' ' . number_format($major, floor($major) == $major ? 0 : 2);
};
$currency = (string) ($lead['price_currency'] ?? $site->currency);
$offer = $money($lead['offer_minor'] ?? null, $currency);
$normal = $money($lead['normal_minor'] ?? null, $currency);
$claimUrl = $site->claimUrl ?? '#start-free-month';
?>
<aside class="demo-bar" aria-label="Demo notice">
  <div class="container demo-bar__inner">
    <span class="demo-bar__label">Demo</span>
    <p class="demo-bar__text">
      Demo prepared by Anysio. <strong><?= e($site->name) ?></strong> is a made-up business: your website starts from this design with your own details.
    </p>
    <div class="demo-bar__actions">
      <a class="btn btn--primary btn--small" href="<?= e($claimUrl) ?>" id="start-free-month">Start my free month</a>
    </div>
<?php if ($fixes !== [] || $offer !== null): ?>
    <details>
      <summary>What's improved and what it costs</summary>
<?php if ($fixes !== []): ?>
      <ul class="demo-bar__fixes">
<?php foreach ($fixes as $fix): ?>
        <li><?= e($fix) ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
<?php if ($offer !== null): ?>
      <p class="demo-bar__price">
        Free for 1 month, then <strong><?= e($offer) ?>/month</strong><?php if ($normal !== null): ?> <s><?= e($normal) ?></s><?php endif; ?>. Hosting, HTTPS and updates included. No card needed to start.
      </p>
<?php endif; ?>
    </details>
<?php endif; ?>
  </div>
</aside>
