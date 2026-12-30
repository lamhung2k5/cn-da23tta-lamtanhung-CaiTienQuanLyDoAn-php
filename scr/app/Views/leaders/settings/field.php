<?php
$error = $vm['fields'][$vm['name']] ?? null;
$type = $vm['inputType'];
$isTime = $type === 'date' || $type === 'datetime-local';
// The native picker follows the browser language; the tooltip always reads dd/MM/yyyy HH:mm (24h).
$parsed = $isTime && $vm['inputValue'] !== '' ? strtotime($vm['inputValue']) : false;
$title = $parsed === false ? '' : date($type === 'date' ? 'd/m/Y' : 'd/m/Y H:i', $parsed);
?>
<div class="tm-form-field">
    <label for="<?= e($vm['name']) ?>"<?= !empty($vm['hideLabel']) ? ' class="round-hidden-label"' : '' ?>><?= e($vm['label']) ?></label>
    <input type="<?= e($type) ?>" id="<?= e($vm['name']) ?>" name="<?= e($vm['name']) ?>" value="<?= e($vm['inputValue']) ?>"<?= $isTime ? ' title="' . e($title) . '"' : '' ?><?= $type === 'text' ? ' maxlength="255"' : ' min="' . ($type === 'date' ? '1000-01-01' : '1000-01-01T00:00') . '"' ?><?= !empty($vm['required']) ? ' required' : '' ?><?php if ($error): ?> aria-invalid="true" aria-describedby="error-<?= e($vm['name']) ?>"<?php endif; ?>>
    <?php if ($error): ?><p class="settings-field-error" id="error-<?= e($vm['name']) ?>"><?= e($error) ?></p><?php endif; ?>
</div>
