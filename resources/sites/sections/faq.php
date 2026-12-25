<?php
/**
 * Questions and answers, opened with a tap (no JavaScript). Layouts: list, two-column.
 *
 * @var array{id: string, variant: string, class: string} $block
 * @var array<string, mixed> $props
 * @var callable $partial
 * @var bool $isEditing
 */
$items = array_values(array_filter((array) ($props['items'] ?? []), static fn ($i) => is_array($i) && ($i['question'] ?? '') !== ''));
if ($items === [] && ! $isEditing) {
    return; // nothing to show visitors yet
}
?>
<section class="<?= e($block['class']) ?>" id="<?= e($block['id']) ?>" data-section="<?= e($block['id']) ?>" aria-labelledby="<?= e($block['id']) ?>-title">
  <div class="container">
<?php $partial('section-head', ['block' => $block, 'props' => $props]) ?>
<?php if ($items === []): ?>
    <p class="placeholder">Add questions and answers in the editor.</p>
<?php else: ?>
    <div class="faq faq--<?= e($block['variant']) ?>">
<?php foreach ($items as $q): ?>
      <details>
        <summary><?= e($q['question']) ?></summary>
        <p><?= e($q['answer'] ?? '') ?></p>
      </details>
<?php endforeach; ?>
    </div>
<?php endif; ?>
  </div>
</section>
