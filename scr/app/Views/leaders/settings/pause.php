<?php
use App\ViewModels\LeaderSettingsViewModel as UI;

$paused = $vm['paused'];
$version = $vm['version'];
?>
<section class="round-pause">
    <form method="post" action="<?= e(UI::url('dot-do-an')) ?>" data-settings-form data-op="pause">
        <?= csrf_field() ?><input type="hidden" name="op" value="pause"><input type="hidden" name="version" value="<?= e($version) ?>">
        <fieldset>
            <legend>Đăng ký đề tài (cả hai hệ)</legend>
            <label><input type="radio" name="cho_phep_dang_ky" value="1" <?= $paused ? '' : 'checked' ?>> Mở theo lịch</label>
            <label><input type="radio" name="cho_phep_dang_ky" value="0" <?= $paused ? 'checked' : '' ?>> Tạm đóng</label>
        </fieldset>
        <button class="topic-button" type="submit">Lưu trạng thái</button>
        <p class="settings-form-message" role="alert" hidden></p>
    </form>
</section>
