<?php
/**
 * Anysio's own ad, above the footer of every website. Anysio's look on purpose, so visitors see that it is not
 * part of the business's own content. Not editable by customers; WEB_SHOW_AD=false turns it off everywhere.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var bool $isDemo
 */
if (! $site->showAd || $isDemo) {
    return; // the demo bar already invites the business
}
?>
<aside class="anysio-ad" aria-label="Advertisement by Anysio">
  <div class="container anysio-ad__inner">
    <img class="anysio-ad__logo" src="/image/anysio_logo.png" alt="Anysio" width="88" height="88" loading="lazy" decoding="async">
    <div class="anysio-ad__text">
      <p class="anysio-ad__label">Ad by Anysio</p>
      <p class="anysio-ad__title">Want a website like this for your business?</p>
      <p>Build it yourself with Anysio Web. No code needed, and Anysio hosts it for you.</p>
    </div>
    <a class="anysio-ad__button" href="<?= e($site->productUrl) ?>" rel="sponsored noopener" target="_blank">See Anysio Web</a>
  </div>
</aside>
