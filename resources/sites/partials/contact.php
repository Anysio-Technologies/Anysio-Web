<?php
/**
 * Contact section: phones (tap to call / WhatsApp), emails, locations with a map link,
 * opening hours and Facebook. No form, so no data is collected on the site itself.
 *
 * @var array<string, mixed> $content
 * @var string $id
 * @var string $kicker
 * @var string $title
 * @var string|null $intro
 * @var string|null $panelTitle
 * @var bool $alt
 */
$phones = array_values(array_filter((array) ($content['phones'] ?? []), static fn ($p) => is_array($p) && preg_match('/^\+[1-9]\d{6,14}$/', (string) ($p['e164'] ?? '')) === 1));
$emails = array_values(array_filter((array) ($content['emails'] ?? []), static fn ($m) => is_string($m) && filter_var($m, FILTER_VALIDATE_EMAIL) !== false));
$locations = array_values(array_filter((array) ($content['locations'] ?? []), static fn ($l) => is_array($l) && ($l['address'] ?? '') !== ''));
$hours = array_values(array_filter((array) ($content['hours'] ?? []), static fn ($h) => is_array($h) && ($h['days'] ?? '') !== ''));
$facebook = (string) ($content['facebook'] ?? '');
$facebook = str_starts_with($facebook, 'https://www.facebook.com/') ? $facebook : '';
$whatsapp = null;
foreach ($phones as $p) {
    if (! empty($p['whatsapp'])) {
        $whatsapp = $p;
        break;
    }
}
$mapUrl = static fn (string $q): string => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q);
$id ??= 'contact';
?>
<section class="section<?= ! empty($alt) ? ' section--alt' : '' ?>" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
  <div class="container">
    <div class="section__head">
      <p class="section__kicker"><?= e($kicker ?? 'Contact') ?></p>
      <h2 id="<?= e($id) ?>-title"><?= e($title ?? 'Get in touch') ?></h2>
<?php if (($intro ?? '') !== ''): ?>
      <p class="section__intro"><?= e($intro) ?></p>
<?php endif; ?>
    </div>
    <div class="contact">
      <ul class="contact__list" role="list">
<?php foreach ($phones as $p): ?>
        <li class="contact__item">
          <span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-<?= ! empty($p['whatsapp']) ? 'whatsapp' : 'phone' ?>"></use></svg></span>
          <span>
            <span class="contact__label"><?= e($p['label'] ?? 'Phone') ?></span>
            <span class="contact__value"><a href="tel:<?= e($p['e164']) ?>"><?= e($p['display'] ?? $p['e164']) ?></a></span>
          </span>
        </li>
<?php endforeach; ?>
<?php foreach ($emails as $m): ?>
        <li class="contact__item">
          <span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-mail"></use></svg></span>
          <span>
            <span class="contact__label">Email</span>
            <span class="contact__value"><a href="mailto:<?= e($m) ?>"><?= e($m) ?></a></span>
          </span>
        </li>
<?php endforeach; ?>
<?php foreach ($locations as $l): ?>
        <li class="contact__item">
          <span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-pin"></use></svg></span>
          <span>
            <span class="contact__label"><?= e($l['name'] ?? 'Address') ?></span>
            <span class="contact__value"><?= e($l['address']) ?></span>
            <a class="contact__map" href="<?= e($mapUrl($l['map_query'] ?? $l['address'])) ?>" rel="noopener" target="_blank">Open in Google Maps</a>
          </span>
        </li>
<?php endforeach; ?>
<?php if ($facebook !== ''): ?>
        <li class="contact__item">
          <span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-facebook"></use></svg></span>
          <span>
            <span class="contact__label">Facebook</span>
            <span class="contact__value"><a href="<?= e($facebook) ?>" rel="noopener" target="_blank">Follow us on Facebook</a></span>
          </span>
        </li>
<?php endif; ?>
      </ul>
      <div class="contact__panel">
<?php if ($hours !== []): ?>
        <h3><?= e($panelTitle ?? 'Opening hours') ?></h3>
        <table class="hours">
          <tbody>
<?php foreach ($hours as $h): ?>
            <tr><th scope="row"><?= e($h['days']) ?></th><td><?= e($h['time'] ?? '') ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
<?php else: ?>
        <h3><?= e($panelTitle ?? 'Get in touch') ?></h3>
<?php endif; ?>
<?php if (($content['contact_note'] ?? '') !== ''): ?>
        <p class="contact__note"><?= e($content['contact_note']) ?></p>
<?php endif; ?>
        <div class="contact__actions">
<?php if ($whatsapp !== null): ?>
          <a class="btn btn--solid" href="https://wa.me/<?= e(ltrim($whatsapp['e164'], '+')) ?>" rel="noopener" target="_blank"><svg class="icon" aria-hidden="true"><use href="#i-whatsapp"></use></svg>WhatsApp us</a>
<?php elseif ($phones !== []): ?>
          <a class="btn btn--solid" href="tel:<?= e($phones[0]['e164']) ?>"><svg class="icon" aria-hidden="true"><use href="#i-phone"></use></svg>Call <?= e($phones[0]['display'] ?? '') ?></a>
<?php endif; ?>
<?php if ($emails !== []): ?>
          <a class="btn btn--ghost" href="mailto:<?= e($emails[0]) ?>?subject=<?= e(rawurlencode('Enquiry via website')) ?>"><svg class="icon" aria-hidden="true"><use href="#i-mail"></use></svg>Email us</a>
<?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
