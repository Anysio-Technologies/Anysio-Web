<?php
/**
 * Contact, from the business details: phones (tap to call / WhatsApp), emails, addresses with a map link,
 * opening hours and social links. No form, so no visitor data is collected. Layouts: split, cards, centered.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var array<string, mixed> $settings
 * @var \App\Services\Sites\Builder\PageLinks $links
 * @var callable $partial
 */
$locations = array_values(array_filter((array) ($settings['locations'] ?? []), static fn ($l) => is_array($l) && ($l['address'] ?? '') !== ''));
$hours = ! empty($props['show_hours']) ? array_values(array_filter((array) ($settings['hours'] ?? []), static fn ($h) => is_array($h) && ($h['days'] ?? '') !== '')) : [];
$social = array_filter([
    'facebook' => str_starts_with((string) ($settings['facebook'] ?? ''), 'https://www.facebook.com/') ? $settings['facebook'] : null,
    'instagram' => str_starts_with((string) ($settings['instagram'] ?? ''), 'https://www.instagram.com/') ? $settings['instagram'] : null,
]);
$wa = $links->whatsapp();
$mapUrl = static fn (string $q): string => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($q);
$item = static function (string $icon, string $label, string $valueHtml): void {
    echo '<li class="contact__item"><span class="card__icon" aria-hidden="true"><svg class="icon"><use href="#i-'.e($icon).'"></use></svg></span>'
        .'<span><span class="contact__label">'.e($label).'</span><span class="contact__value">'.$valueHtml.'</span></span></li>';
};
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
    <div class="contact contact--<?= e($block['variant']) ?>">
      <ul class="contact__list" role="list">
<?php foreach ($links->phones as $p) {
    $item(! empty($p['whatsapp']) ? 'whatsapp' : 'phone', (string) (($p['label'] ?? '') !== '' ? $p['label'] : 'Phone'),
        '<a href="tel:'.e($p['e164']).'">'.e(($p['display'] ?? '') !== '' ? $p['display'] : $p['e164']).'</a>');
} ?>
<?php foreach ($links->emails as $m) {
    $item('mail', 'Email', '<a href="mailto:'.e($m).'">'.e($m).'</a>');
} ?>
<?php foreach ($locations as $l) {
    $item('pin', (string) (($l['name'] ?? '') !== '' ? $l['name'] : 'Address'),
        e($l['address']).' <a class="contact__map" href="'.e($mapUrl($l['address'])).'" rel="noopener" target="_blank">Open in Google Maps</a>');
} ?>
<?php foreach ($social as $network => $url) {
    $item($network === 'facebook' ? 'facebook' : 'heart', ucfirst($network), '<a href="'.e($url).'" rel="noopener" target="_blank">Follow us on '.e(ucfirst($network)).'</a>');
} ?>
      </ul>
<?php if ($hours !== [] || ($props['note'] ?? '') !== '' || $wa !== null || $links->phones !== [] || $links->emails !== []): ?>
      <div class="contact__panel">
<?php if ($hours !== []): ?>
        <h3>Opening hours</h3>
        <table class="hours">
          <tbody>
<?php foreach ($hours as $h): ?>
            <tr><th scope="row"><?= e($h['days']) ?></th><td><?= e($h['time'] ?? '') ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
<?php endif; ?>
<?php if (($props['note'] ?? '') !== ''): ?>
        <p class="contact__note"><?= e($props['note']) ?></p>
<?php endif; ?>
<?php $partial('buttons', [
    'actions' => [
        $wa !== null ? ['label' => 'WhatsApp us', 'to' => 'whatsapp'] : ['label' => 'Call us', 'to' => 'call'],
        ['label' => 'Email us', 'to' => 'email'],
    ],
    'classes' => ['btn--solid', 'btn--ghost'],
]) ?>
      </div>
<?php endif; ?>
    </div>
  </div>
</section>
