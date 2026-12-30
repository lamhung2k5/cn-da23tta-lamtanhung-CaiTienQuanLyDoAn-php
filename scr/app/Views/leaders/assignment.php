<?php use App\ViewModels\LeaderAssignmentViewModel as UI;use App\ViewModels\StudentPortalViewModel as Icons;use App\Core\View;$f=$vm['filters']; ?>
<?php $total=array_sum(array_column($vm['progress'],'total'));$done=array_sum(array_column($vm['progress'],'done'));
$missing=count(array_filter($vm['progress'],static fn($p)=>$p['done']<$p['total'])); ?>
<div id="leader-assignment" class="lecturer-students leader-review topic-system" data-endpoint="<?= e(UI::url($f)) ?>">
<header class="tm-title-band admin-title"><div class="tm-title-row"><div><h1 class="article-title">Phân công chấm</h1><span class="article-accent" aria-hidden="true"></span></div><p class="admin-title-total"><strong><?= e($total-$done) ?></strong>chưa có người chấm</p></div></header>
<div class="admin-content">
<section class="admin-panel" aria-label="Danh sách phân công chấm">
<div class="tm-tabs-bar"><nav class="tm-academic-tabs" aria-label="Hệ đào tạo"><?php foreach(UI::TYPES as $key=>$label): ?><a class="topic-academic" data-category="<?= e($key) ?>" href="<?= e(UI::url($f,['loai'=>$key,'page'=>1])) ?>" <?= $f['loai']===$key?'aria-current="page"':'' ?>><?= e($label) ?><span class="admin-tab-count"><?= e($vm['counts'][$key]) ?></span></a><?php endforeach; ?></nav></div>
<form method="get" class="admin-toolbar admin-toolbar-labeled ls-search assignment-filters" role="search" action="<?= e(BASE_URL.'lanh_dao/danh_sach_phan_cong.php') ?>"><input type="hidden" name="loai" value="<?= e($f['loai']) ?>">
<div class="topic-search-field"><?= Icons::icon('search') ?><input type="search" name="search" maxlength="500" value="<?= e($f['search']) ?>" aria-label="Tìm tên sinh viên, MSSV hoặc đề tài" placeholder="Tìm sinh viên, MSSV, đề tài..."></div>
<div class="admin-filter"><label for="assignment-giang_vien">GV hướng dẫn</label><select id="assignment-giang_vien" name="giang_vien" data-search="Nhập tên hoặc mã giảng viên…" data-empty="Không có giảng viên phù hợp"><option value="0">Tất cả</option><?php foreach($vm['lecturers'] as $teacher): ?><option value="<?= e($teacher['id']) ?>" <?= $f['giang_vien']===(int)$teacher['id']?'selected':'' ?>><?= e($teacher['ho_ten'].' — '.$teacher['ma_giang_vien']) ?></option><?php endforeach; ?></select></div>
<div class="admin-filter"><label for="assignment-gv_cham">GV chấm</label><select id="assignment-gv_cham" name="gv_cham" data-search="Nhập tên hoặc mã giảng viên…" data-empty="Không có giảng viên phù hợp"><option value="0">Tất cả</option><?php foreach($vm['lecturers'] as $teacher): ?><option value="<?= e($teacher['id']) ?>" <?= $f['gv_cham']===(int)$teacher['id']?'selected':'' ?>><?= e($teacher['ho_ten'].' — '.$teacher['ma_giang_vien']) ?></option><?php endforeach; ?></select></div>
<div class="admin-filter"><label for="assignment-state">Phân công</label><select name="phan_cong" id="assignment-state"><?php foreach(UI::STATES as $key=>$label): ?><option value="<?= e($key) ?>" <?= $f['phan_cong']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<button class="topic-button topic-primary" type="submit">Áp dụng</button><a class="topic-button" href="<?= e(UI::url(['loai'=>$f['loai']])) ?>" title="Xóa từ khóa và bộ lọc">Đặt lại</a></form>
<?php if($vm['progress']): ?>
<section class="assignment-progress" aria-labelledby="assignment-progress-title" <?= $missing?'':'data-all-complete' ?>>
    <div class="assignment-progress-head">
        <h2 id="assignment-progress-title">Tiến độ phân công</h2>
        <span><?= e($done) ?>/<?= e($total) ?> sinh viên đã có người chấm</span>
        <div class="assignment-progress-tools">
            <?php if($missing&&$missing<count($vm['progress'])): ?><label><input type="checkbox" data-progress-missing> Chỉ còn thiếu (<?= e($missing) ?>)</label><?php endif; ?>
            <button type="button" class="topic-button" data-progress-toggle aria-controls="assignment-progress-list" aria-expanded="true">Thu gọn</button>
        </div>
    </div>
    <ul id="assignment-progress-list">
    <?php foreach($vm['progress'] as $p): $left=$p['total']-$p['done'];$active=$f['giang_vien']===(int)$p['id']; ?>
        <li <?= $left?'':'data-complete' ?>><a href="<?= e(UI::url($f,['giang_vien'=>$active?0:(int)$p['id'],'gv_cham'=>0,'phan_cong'=>'','search'=>'','page'=>1])) ?>" <?= $active?'aria-current="true"':'' ?> title="<?= e($p['ho_ten'].' — '.$p['ma_giang_vien']) ?>">
            <strong><?= e($p['ho_ten']) ?></strong>
            <span class="assignment-progress-count"><?= e($p['done']) ?>/<?= e($p['total']) ?></span>
            <span class="assignment-progress-state"><?php if($left): ?>Còn <?= e($left) ?><?php else: ?><span aria-hidden="true">✓</span><span class="ias-sr-only">Hoàn thành</span><?php endif; ?></span>
            <progress max="<?= e($p['total']) ?>" value="<?= e($p['done']) ?>" aria-label="Đã phân công"></progress>
        </a></li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<div class="tm-result-toolbar"><p role="status">Hiển thị <?= e(count($vm['rows'])) ?>/<?= e($vm['total']) ?> đăng ký</p></div>
<?php if(!$vm['rows']): ?><div class="tm-empty" role="status"><h2>Chưa có đăng ký phù hợp</h2></div><?php else: ?><div class="tm-table-wrapper"><table class="tm-table admin-table assignment-table" aria-label="Phân công giảng viên chấm"><thead><tr><th scope="col">Sinh viên</th><th scope="col">Lớp</th><th scope="col">Đề tài</th><th scope="col">GV hướng dẫn</th><th scope="col">GV chấm</th><th scope="col">Thao tác</th></tr></thead><tbody><?php foreach($vm['rows'] as $r): ?><tr data-assignment-row="<?= e($r['id']) ?>"><td class="assignment-person admin-person"><strong><?= e($r['ten_sinh_vien']) ?></strong><span><?= e($r['ma_sinh_vien']) ?></span></td><td data-label="Lớp"><?= e($r['lop']?:'—') ?></td><td class="tm-name"><a href="<?= e(BASE_URL.'lanh_dao/de_tai_da_duyet.php?id='.$r['topic_id']) ?>" data-leader-topic="<?= e($r['topic_id']) ?>"><?= e($r['tieu_de']) ?></a><span class="admin-badge topic-academic" data-category="<?= e($r['he_dao_tao']) ?>"><?= e(UI::TYPES[$r['he_dao_tao']]??'—') ?></span></td><td class="assignment-person admin-person" data-label="GV hướng dẫn"><div><strong><?= e($r['ten_huong_dan']) ?></strong><span><?= e($r['ma_huong_dan']) ?></span></div></td><td class="assignment-person admin-person" data-label="GV chấm"><div><?php if($r['giang_vien_cham_id']): ?><strong><?= e($r['ten_cham']) ?></strong><span><?= e($r['ma_cham']) ?></span><?php else: ?><span class="admin-flag">Chưa phân công</span><?php endif; ?></div></td><td class="row-actions-cell"><button type="button" class="action-btn <?= $r['giang_vien_cham_id']?'action-btn-quiet':'action-btn-view' ?>" data-assign="<?= e($r['id']) ?>" data-student="<?= e($r['ten_sinh_vien'].' — '.$r['ma_sinh_vien']) ?>" data-title="<?= e($r['tieu_de']) ?>" data-current="<?= e($r['giang_vien_cham_id']??0) ?>" data-version="<?= e(UI::revision($r)) ?>"><?= Icons::icon($r['giang_vien_cham_id']?'swap':'plus') ?><span><?= $r['giang_vien_cham_id']?'Thay đổi':'Phân công' ?></span></button></td></tr><?php endforeach; ?></tbody></table></div><?= View::render('partials/pagination',$vm['pagination']) ?><?php endif; ?>
</section>
</div>
<template id="assignment-editor"><form id="assignment-form" class="auth-card assignment-editor" action="<?= e(BASE_URL.'lanh_dao/danh_sach_phan_cong.php') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="dang_ky_id"><input type="hidden" name="version"><?php foreach($f as $key=>$value): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endforeach; ?><div class="auth-field"><label for="assignment-teacher">Giảng viên chấm</label><select id="assignment-teacher" name="giang_vien_cham_id" required data-search="Nhập tên hoặc mã giảng viên…" data-empty="Không có giảng viên phù hợp"><option value="0">Hủy phân công</option><?php foreach($vm['lecturers'] as $teacher): ?><option value="<?= e($teacher['id']) ?>"><?= e($teacher['ho_ten'].' — '.$teacher['ma_giang_vien']) ?></option><?php endforeach; ?></select></div><p id="assignment-error" role="alert" hidden></p><p id="assignment-status" role="status" hidden></p><button type="submit" hidden>Lưu phân công</button></form></template>
</div>
