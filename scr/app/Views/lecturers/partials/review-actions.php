<?php use App\ViewModels\LecturerReviewViewModel as Review;use App\ViewModels\StudentPortalViewModel as Icons;$row=$vm['row'];$reasonId='lr-blocked-'.$row['id']; ?>
<?php if($row['blockedReason']!==''): ?><p class="lr-blocked<?= !empty($row['blockedQuota'])?' is-quota':'' ?>" id="<?= e($reasonId) ?>" title="<?= e($row['blockedReason']) ?>"><?= e(!empty($row['blockedQuota'])?'Đã đủ':$row['blockedReason']) ?></p><?php endif; ?>
<div class="row-actions lr-actions">
<?php foreach(['duyet'=>'Duyệt','tu_choi'=>'Từ chối'] as $action=>$label): $approve=$action==='duyet'; ?>
<form method="post" action="<?= e(BASE_URL.'giang_vien/duyet_sinh_vien.php') ?>" data-workspace-confirm <?= !$approve?'data-requires-reason':'' ?> data-confirm-category="<?= e($row['he_dao_tao']) ?>" data-confirm-title="<?= $approve?'Xác nhận duyệt sinh viên':'Từ chối sinh viên' ?>" data-confirm-message="<?= $approve?'Duyệt sinh viên này?':'Từ chối yêu cầu đăng ký này?' ?>" data-confirm-item="<?= e($row['ten_sinh_vien'].' ('.$row['ma_sinh_vien'].')') ?>" data-confirm-meta="<?= e($row['tieu_de'].' · '.Review::TYPES[$row['he_dao_tao']]) ?>" data-confirm-note="<?= e($approve?'Các yêu cầu cạnh tranh liên quan sẽ được tự động từ chối.':'') ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="<?= $approve?'id':'dang_ky_id' ?>" value="<?= e($row['id']) ?>"><?php if(!$approve): ?><input type="hidden" name="ly_do" value=""><?php endif; ?>
    <?php foreach($vm['filters'] as $key=>$value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
    <button class="action-btn <?= $approve?'action-btn-approve':'action-btn-reject' ?>" type="submit" <?= $approve&&$row['blockedReason']!==''?'disabled aria-describedby="'.e($reasonId).'"':'' ?>><?= Icons::icon($approve?'check':'close') ?><span><?= e($label) ?></span></button>
</form>
<?php endforeach; ?>
</div>
