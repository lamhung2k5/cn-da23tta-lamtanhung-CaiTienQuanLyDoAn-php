<?php
use App\ViewModels\LeaderSettingsViewModel as UI;

$old = $vm['old'];
$isOld = ($old['op'] ?? null) === 'limits';
$version = $isOld && is_string($old['version'] ?? null) ? $old['version'] : $vm['limitsVersion'];
$value = static function (array $lecturer, string $key) use ($old, $isOld) {
    $raw = $isOld ? ($old['limit'][$lecturer['id']][$key] ?? null) : null;
    return is_string($raw) ? $raw : (string) (int) $lecturer[$key];
};
$groups = ['csn' => 'Cơ sở ngành', 'cn' => 'Chuyên ngành'];
?>
<?php if (!$vm['lecturers']): ?><section class="settings-card"><p>Chưa có giảng viên nào đang hoạt động.</p></section><?php else: ?>
<form class="settings-card limits-card" method="post" action="<?= e(UI::url('han-muc')) ?>" data-settings-form data-op="limits" data-save-when-changed>
    <?= csrf_field() ?><input type="hidden" name="op" value="limits"><input type="hidden" name="version" value="<?= e($version) ?>">
    <div class="limits-tools">
        <fieldset class="limits-bulk" data-limits-bulk hidden><legend>Đặt chung cho tất cả</legend>
            <?php foreach ($groups as $key => $label): ?><label><?= e($label) ?> <input type="number" min="0" max="100" data-bulk="<?= e($key) ?>"></label><?php endforeach; ?>
            <button type="button" class="topic-button" data-bulk-apply>Áp dụng</button>
        </fieldset>
        <input type="search" class="limits-search" data-limits-search aria-label="Tìm giảng viên" placeholder="Tìm tên hoặc mã giảng viên" hidden>
    </div>
    <table class="limits-table">
        <thead><tr><th scope="col">Giảng viên</th><?php foreach ($groups as $label): ?><th scope="col"><?= e($label) ?><small>Đang có / Tối đa</small></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($vm['lecturers'] as $lecturer): ?>
            <tr data-search-text="<?= e($lecturer['ho_ten'] . ' ' . $lecturer['ma_giang_vien']) ?>">
                <th scope="row"><?= e($lecturer['ho_ten']) ?><small><?= e($lecturer['ma_giang_vien']) ?></small></th>
                <?php foreach ($groups as $key => $label): $name = 'limit[' . (int) $lecturer['id'] . '][' . $key . ']'; $used = (int) $lecturer['used_' . $key]; $current = $value($lecturer, $key); $error = $vm['fields'][$name] ?? null; ?>
                    <td data-label="<?= e($label) ?>"><div class="limits-cell tm-form-field"><span><?= $used ?> /</span>
                        <input type="number" min="0" max="100" step="1" inputmode="numeric" name="<?= e($name) ?>" value="<?= e($current) ?>" data-group="<?= e($key) ?>" data-used="<?= $used ?>" aria-label="<?= e('Tối đa ' . $label . ' của ' . $lecturer['ho_ten']) ?>"<?= $error ? ' aria-invalid="true"' : '' ?>>
                        <em data-full <?= (int) $current === 0 || $used >= (int) $current ? '' : 'hidden' ?>><?= (int) $current === 0 ? 'Không nhận' : 'Đã đủ' ?></em></div></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p data-limits-none hidden>Không tìm thấy giảng viên.</p>
    <p class="settings-form-message" role="alert" hidden></p>
    <div class="settings-footer limits-footer"><span data-limits-count aria-live="polite"></span><button class="topic-button topic-primary" type="submit">Lưu thay đổi</button></div>
</form>
<?php endif; ?>
