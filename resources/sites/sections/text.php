<?php
/**
 * Title and paragraphs. Layouts: narrow, wide, columns.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 */
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
    <div class="text-block text-block--<?= e($block['variant']) ?>">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
      <div class="prose"><?= (string) ($props['body'] ?? '') /* rich text: sanitised on save (RichText) */ ?></div>
    </div>
  </div>
</section>
