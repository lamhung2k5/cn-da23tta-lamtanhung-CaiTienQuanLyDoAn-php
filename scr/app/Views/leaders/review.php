<?php use App\Core\View;use App\ViewModels\LeaderReviewViewModel as Review;use App\ViewModels\StudentPortalViewModel as UI;$f=$vm['filters']; ?>
<div class="lecturer-students leader-review topic-system" id="leader-review" data-endpoint="<?= e(Review::url($f)) ?>" data-initial-id="<?= e($vm['initialId']) ?>">
<header class="tm-title-band admin-title"><div class="tm-title-row"><div><h1 class="article-title">Duyệt đề tài</h1><span class="article-accent" aria-hidden="true"></span></div><p class="admin-title-total"><strong><?= e($vm['counts']['']) ?></strong>đề tài chờ duyệt</p></div></header>
<div class="admin-content">
<section class="admin-panel" aria-label="Đề tài đang chờ lãnh đạo xét duyệt">
<div class="tm-tabs-bar"><nav class="tm-academic-tabs" aria-label="Hệ đào tạo">
<?php foreach(Review::TYPES as $type=>$label): ?><a class="topic-academic" data-category="<?= e($type) ?>" href="<?= e(Review::url($f,['loai'=>$type,'page'=>1])) ?>" <?= $f['loai']===$type?'aria-current="page"':'' ?>><?= e($label) ?><span class="admin-tab-count"><?= e($vm['counts'][$type]) ?></span></a><?php endforeach; ?></nav></div>
<form class="admin-toolbar ls-search" method="get" action="<?= e(BASE_URL.'lanh_dao/duyet_de_tai.php') ?>" role="search">
<input type="hidden" name="loai" value="<?= e($f['loai']) ?>">
<div class="topic-search-field"><?= UI::icon('search') ?><input type="search" name="search" maxlength="500" value="<?= e($f['search']) ?>" placeholder="Tìm tên đề tài, giảng viên hoặc mã giảng viên..." aria-label="Tìm tên đề tài, giảng viên hoặc mã giảng viên"></div>
<div class="admin-filter"><select id="leader-review-lecturer" name="giang_vien" aria-label="Giảng viên" data-search="Nhập tên hoặc mã giảng viên…" data-empty="Không có giảng viên phù hợp"><option value="0">Tất cả giảng viên</option><?php foreach($vm['lecturers'] as $teacher): ?><option value="<?= e($teacher['id']) ?>" <?= (int)$teacher['id']===$f['giang_vien']?'selected':'' ?>><?= e($teacher['ho_ten'].' — '.$teacher['ma_giang_vien']) ?></option><?php endforeach; ?></select></div>
<button class="topic-button topic-primary" type="submit">Áp dụng</button>
<a class="topic-button" href="<?= e(Review::url(['loai'=>$f['loai']])) ?>" title="Xóa từ khóa và bộ lọc giảng viên">Đặt lại</a>
</form>
<?= View::render('leaders/partials/review-list',$vm) ?>
</section>
</div></div>
