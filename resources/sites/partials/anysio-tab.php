<?php
/**
 * Anysio's logo on the left edge, staying in view while the page scrolls. Minimised to a small handle; slides out while
 * scrolling (public/js/anysio-tab.js); a click opens the ad and another click hides it. WEB_SHOW_AD=false turns it off.
 *
 * @var \App\Services\Sites\SiteViewModel $site
 * @var bool $isDemo
 * @var string $nonce
 */
if (! $site->showAd || $isDemo) {
    return;
}
?>
<details class="anysio-tab">
  <summary class="anysio-tab__handle" aria-label="Ad by Anysio">
    <img src="/image/anysio_logo.png" alt="" width="64" height="64" decoding="async">
    <span class="anysio-tab__arrow" aria-hidden="true"></span>
  </summary>
  <div class="anysio-tab__card">
    <p class="anysio-ad__label">Ad by Anysio</p>
    <p class="anysio-tab__title">Build your own website with Anysio Web</p>
    <a class="anysio-ad__button" href="<?= e($site->productUrl) ?>" rel="sponsored noopener" target="_blank">See Anysio Web</a>
  </div>
</details>
<script src="/js/anysio-tab.js" nonce="<?= e($nonce) ?>" defer></script>
