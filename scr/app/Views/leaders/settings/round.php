<?php
use App\Core\View;
use App\ViewModels\LeaderSettingsViewModel as UI;
use App\ViewModels\StudentPortalViewModel as Icons;

$old = $vm['old'];
$oldOp = is_string($old['op'] ?? null) ? $old['op'] : '';
$saved = static fn ($key) => (string)($vm['settings'][$key]['value'] ?? '');
$value = static fn ($op, $key, $default) => $oldOp === $op && is_scalar($old[$key] ?? null) ? (string)$old[$key] : (string)$default;
$version = static fn ($op) => $oldOp === $op && is_string($old['version'] ?? null) ? $old['version'] : $vm['versions'][$op];
$shared = $vm + ['value' => $value, 'saved' => $saved, 'group' => 'chung', 'op' => 'round_shared'];
$active = $oldOp === 'round_cn' ? 'cn' : 'csn';
$head = static function () { ?>
    <thead><tr><th scope="col">Giai đoạn</th><th scope="col">Bắt đầu</th><th scope="col">Kết thúc</th><th scope="col">Phòng</th></tr></thead>
<?php };
?>
<section class="settings-card round-main" data-round-tabs>
    <div class="round-toolbar">
        <div class="round-tabs" role="tablist" aria-label="Hệ đồ án" hidden>
            <?php foreach (UI::GROUPS as $group => $type): ?>
                <button type="button" role="tab" id="round-tab-<?= e($group) ?>" class="topic-academic" data-category="<?= e($type) ?>" data-round-tab="<?= e($group) ?>" aria-controls="round-panel-<?= e($group) ?>" aria-selected="<?= $group === $active ? 'true' : 'false' ?>"><?= e(UI::TYPES[$type]) ?><span class="round-dirty" hidden> • chưa lưu</span></button>
            <?php endforeach; ?>
        </div>
        <?php foreach (UI::GROUPS as $group => $type): $other = $group === 'csn' ? 'cn' : 'csn'; ?>
            <button type="button" class="topic-button round-copy" data-round-copy="<?= e($other) ?>" data-round-target="<?= e($group) ?>" data-source-label="<?= e(UI::TYPES[UI::GROUPS[$other]]) ?>" hidden><?= Icons::icon('copy') ?>Sao chép lịch từ <?= e(UI::TYPES[UI::GROUPS[$other]]) ?></button>
        <?php endforeach; ?>
    </div>
    <?php foreach (UI::GROUPS as $group => $type):
        $op = 'round_' . $group;
        $suffix = $group === 'cn' ? '_cn' : '';
        $data = $vm + ['value' => $value, 'saved' => $saved, 'group' => $group, 'op' => $op];
        ?>
        <div class="round-panel topic-academic" data-category="<?= e($type) ?>" role="tabpanel" id="round-panel-<?= e($group) ?>" data-round-panel="<?= e($group) ?>" aria-labelledby="round-tab-<?= e($group) ?>">
            <form method="post" action="<?= e(UI::url('dot-do-an')) ?>" data-settings-form data-op="<?= e($op) ?>" data-round-label="<?= e(UI::TYPES[$type]) ?>">
                <?= csrf_field() ?><input type="hidden" name="op" value="<?= e($op) ?>"><input type="hidden" name="version" value="<?= e($version($op)) ?>">
                <h2 class="round-panel-title"><?= e(UI::TYPES[$type]) ?></h2>
                <div class="round-meta">
                    <?php foreach (['so_ke_hoach' . $suffix => ['Số kế hoạch', 'text'], 'ngay_ke_hoach' . $suffix => ['Ngày ban hành', 'date']] as $key => [$label, $inputType]): ?>
                        <?= View::render('leaders/settings/field', $vm + ['name' => $key, 'label' => $label, 'inputType' => $inputType, 'inputValue' => $value($op, $key, $saved($key))]) ?>
                    <?php endforeach; ?>
                    <p class="round-chip" data-round-now="<?= e($group) ?>" data-state="<?= e($vm['states'][$type]['state']) ?>">
                        <span class="round-dot" aria-hidden="true"></span><strong><?= e(UI::TYPES[$type]) ?></strong><span><?= e($vm['states'][$type]['label']) ?></span>
                    </p>
                </div>
                <p class="settings-plan-preview" data-plan-preview role="status"></p>
                <table class="round-table">
                    <?php $head(); ?>
                    <tbody>
                        <tr>
                            <th scope="row">Đăng ký đề tài</th>
                            <?php foreach (['bat_dau' => 'Bắt đầu', 'ket_thuc' => 'Kết thúc'] as $field => $label): $key = 'dang_ky_' . $group . '_' . $field; ?>
                                <td data-label="<?= e($label) ?>"><?= View::render('leaders/settings/field', $vm + ['name' => $key, 'label' => 'Đăng ký đề tài: ' . $label, 'hideLabel' => true, 'inputType' => 'datetime-local', 'required' => true, 'inputValue' => $value($op, $key, str_replace(' ', 'T', substr($vm['window'][$key], 0, 16)))]) ?></td>
                            <?php endforeach; ?>
                            <td data-label="Phòng" class="round-none">—</td>
                        </tr>
                        <?php foreach (\App\Services\Milestones::GROUPS[$group] as $item): ?>
                            <?= View::render('leaders/settings/step', $data + ['item' => $item]) ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="settings-form-message" role="alert" hidden></p>
                <button class="topic-button topic-primary" type="submit" data-round-fallback>Lưu <?= e(UI::TYPES[$type]) ?></button>
            </form>
        </div>
    <?php endforeach; ?>
</section>

<section class="settings-card round-shared">
    <h2>Chấm báo cáo (chung hai hệ)</h2>
    <form method="post" action="<?= e(UI::url('dot-do-an')) ?>" data-settings-form data-op="round_shared" data-round-label="Chấm báo cáo">
        <?= csrf_field() ?><input type="hidden" name="op" value="round_shared"><input type="hidden" name="version" value="<?= e($version('round_shared')) ?>">
        <table class="round-table">
            <?php $head(); ?>
            <tbody>
                <?php foreach (\App\Services\Milestones::GROUPS['chung'] as $item): ?>
                    <?= View::render('leaders/settings/step', $shared + ['item' => $item]) ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="settings-form-message" role="alert" hidden></p>
        <button class="topic-button topic-primary" type="submit" data-round-fallback>Lưu lịch chấm</button>
    </form>
</section>

<div class="round-bar" data-round-bar hidden>
    <p><span data-round-summary role="status">Chưa có thay đổi.</span> <span class="round-zone">Giờ Việt Nam (UTC+7).</span></p>
    <button type="button" class="topic-button topic-primary" data-round-save disabled>Lưu thay đổi</button>
</div>
