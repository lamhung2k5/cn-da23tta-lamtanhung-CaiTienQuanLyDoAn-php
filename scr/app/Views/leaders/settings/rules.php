<?php
use App\ViewModels\LeaderSettingsViewModel as UI;

$old = $vm['old'];
$oldOp = is_string($old['op'] ?? null) ? $old['op'] : '';
$rows = [];
foreach (\RegistrationPolicy::KEYS as $type => $key) {
    $open = $vm['states'][$type]['can_register'];
    $pending = (int)$vm['pending'][$type];
    $rows[$type] = [
        'key' => $key,
        'current' => $vm['modes'][$type],
        'selected' => $oldOp === 'modes' && is_string($old[$key] ?? null) ? $old[$key] : $vm['modes'][$type],
        'open' => $open,
        'pending' => $pending,
        'locked' => $open || $pending > 0,
    ];
}
$editable = in_array(false, array_column($rows, 'locked'), true);
?>
<section class="settings-card rules-card">
    <h2>Cơ chế đăng ký</h2>
    <form method="post" action="<?= e(UI::url('quy-tac')) ?>" data-settings-form data-op="modes" data-save-when-changed>
        <?= csrf_field() ?><input type="hidden" name="op" value="modes">
        <table class="rules-table">
            <thead><tr><th scope="col">Hệ</th><th scope="col">Cách xác nhận</th><th scope="col">Tình trạng</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $type => $row): ?>
                    <tr class="topic-academic" data-category="<?= e($type) ?>">
                        <th scope="row"><?= e(UI::TYPES[$type]) ?></th>
                        <td data-label="Cách xác nhận">
                            <input type="hidden" name="cu_<?= e($row['key']) ?>" value="<?= e($row['current']) ?>">
                            <fieldset class="rules-choice" data-mode="<?= e($row['key']) ?>" data-mode-label="<?= e(UI::TYPES[$type]) ?>" <?= $row['locked'] ? 'disabled' : '' ?>>
                                <legend class="round-hidden-label">Cách xác nhận đăng ký <?= e(UI::TYPES[$type]) ?></legend>
                                <?php foreach (\RegistrationPolicy::MODES as $mode => $label): ?>
                                    <label><input type="radio" name="<?= e($row['key']) ?>" value="<?= e($mode) ?>" data-label="<?= e($label) ?>" <?= $row['selected'] === $mode ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                                <?php endforeach; ?>
                            </fieldset>
                            <?php if ($row['locked']): ?><input type="hidden" name="<?= e($row['key']) ?>" value="<?= e($row['current']) ?>"><?php endif; ?>
                        </td>
                        <td data-label="Tình trạng" class="rules-state">
                            <?php if ($row['open']): ?><a href="<?= e(UI::url('dot-do-an')) ?>">Đang mở đăng ký</a><?php endif; ?>
                            <?php if ($row['pending'] > 0): ?><span><?= e($row['pending']) ?> yêu cầu chờ giảng viên duyệt</span><?php endif; ?>
                            <?php if (!$row['locked']): ?><span>Đổi được</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($editable): ?>
            <label class="settings-confirm-fallback"><input type="checkbox" name="xac_nhan" value="1" required> Tôi xác nhận chuyển cơ chế đăng ký.</label>
            <p class="settings-form-message" role="alert" hidden></p>
            <div class="settings-footer"><button class="topic-button topic-primary" type="submit">Lưu thay đổi</button></div>
        <?php endif; ?>
    </form>
</section>
