<?php $t=$vm['topic']; ?>
<div class="leader-decision-actions">
<?php foreach(['tu_choi'=>'Từ chối','duyet'=>'Duyệt đề tài'] as $action=>$label): $approve=$action==='duyet';if($approve&&!empty($vm['compact']))$label='Duyệt'; ?>
<form method="post" action="<?= e($vm['actionUrl']??BASE_URL.'lanh_dao/dashboard.php') ?>" data-workspace-confirm <?= !$approve?'data-requires-reason':'' ?> data-confirm-category="<?= e($t['category']) ?>" data-confirm-title="<?= $approve?'Xác nhận duyệt đề tài':'Từ chối đề tài' ?>" data-confirm-message="<?= $approve?'Duyệt đề tài này?':'Từ chối đề tài này?' ?>" data-confirm-item="<?= e($t['title']) ?>" data-confirm-meta="<?= e($t['categoryLabel'].' · '.$t['lecturer']) ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($t['id']) ?>"><input type="hidden" name="action" value="<?= e($action) ?>"><input type="hidden" name="version" value="<?= e($vm['version']) ?>"><?php if(!$approve): ?><input type="hidden" name="ly_do" value=""><?php endif; ?>
    <?php foreach($vm['returnFilters']??[] as $key=>$value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
    <?php if(empty($vm['row'])): ?><button class="topic-button <?= $approve?'topic-primary':'leader-reject' ?>" type="submit"><?= e($label) ?></button><?php else: ?><button class="action-btn <?= $approve?'action-btn-approve':'action-btn-reject leader-reject' ?>" type="submit" title="<?= e($label) ?>" aria-label="<?= e($label.' '.$t['title']) ?>"><?= \App\ViewModels\StudentPortalViewModel::icon($approve?'check':'close') ?><span><?= e($label) ?></span></button><?php endif; ?>
</form>
<?php endforeach; ?>
</div>
