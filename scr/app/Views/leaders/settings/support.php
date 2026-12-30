<?php
use App\ViewModels\LeaderSettingsViewModel as UI;

$old = $vm['old'];
$oldOp = is_string($old['op'] ?? null) ? $old['op'] : '';
$value = static fn ($key) => $oldOp === 'support' && is_scalar($old[$key] ?? null) ? (string)$old[$key] : (string)$vm['support'][$key];
$version = $oldOp === 'support' && is_string($old['version'] ?? null) ? $old['version'] : $vm['versions']['support'];
$fields = [
    'email' => ['Email hỗ trợ', 'email', 254],
    'dien_thoai' => ['Điện thoại', 'tel', 40],
];
?>
<form class="support-layout" method="post" action="<?= e(UI::url('ho-tro')) ?>" data-settings-form data-op="support" data-save-when-changed>
    <?= csrf_field() ?><input type="hidden" name="op" value="support"><input type="hidden" name="version" value="<?= e($version) ?>">
    <section class="settings-card">
        <h2>Thông tin liên hệ</h2>
        <?php foreach ($fields as $key => [$label, $type, $max]): $error = $vm['fields'][$key] ?? null; ?>
            <div class="tm-form-field support-field">
                <label for="settings-<?= e($key) ?>"><?= e($label) ?></label>
                <input type="<?= e($type) ?>" id="settings-<?= e($key) ?>" name="<?= e($key) ?>" maxlength="<?= e($max) ?>" value="<?= e($value($key)) ?>"<?php if ($error): ?> aria-invalid="true" aria-describedby="error-<?= e($key) ?>"<?php endif; ?>>
                <?php if ($error): ?><p class="settings-field-error" id="error-<?= e($key) ?>"><?= e($error) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <p class="settings-form-message" role="alert" hidden></p>
        <div class="settings-footer"><button class="topic-button topic-primary" type="submit">Lưu thay đổi</button></div>
    </section>
    <section class="settings-card support-preview" aria-labelledby="support-preview-title">
        <h2 id="support-preview-title">Người dùng sẽ thấy</h2>
        <dl>
            <div data-preview-row="email" <?= $value('email') === '' ? 'hidden' : '' ?>><dt>Email</dt><dd data-preview="email"><?= e($value('email')) ?></dd></div>
            <div data-preview-row="dien_thoai" <?= $value('dien_thoai') === '' ? 'hidden' : '' ?>><dt>Điện thoại</dt><dd data-preview="dien_thoai"><?= e($value('dien_thoai')) ?></dd></div>
        </dl>
        <p data-preview-empty <?= $value('email') === '' && $value('dien_thoai') === '' ? '' : 'hidden' ?>>Thông tin liên hệ hỗ trợ hiện chưa được công bố.</p>
        <a class="topic-link" href="<?= e(BASE_URL . 'auth/ho_tro_mat_khau.php') ?>" target="_blank" rel="noopener">Mở trang thật</a>
    </section>
</form>
