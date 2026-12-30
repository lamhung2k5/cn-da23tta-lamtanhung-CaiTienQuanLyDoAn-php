<?php
use App\Core\View;
use App\ViewModels\LecturerReviewViewModel as Review;
use App\ViewModels\StudentPortalViewModel as UI;
$f=$vm['filters'];
$hasSearch=(bool)array_filter([$f['search'],$f['search_mssv'],$f['search_ten'],$f['search_lop']]);
?>
<div class="lecturer-students lecturer-review topic-system admin-list" id="lecturer-review">
    <header class="tm-title-band admin-title">
        <div class="tm-title-row"><div><h1 class="article-title">Duyệt sinh viên</h1><span class="article-accent" aria-hidden="true"></span></div></div>
</header>
<div class="admin-content"><section class="admin-panel" aria-label="Yêu cầu đăng ký chờ duyệt"><div class="tm-tabs-bar"><nav class="tm-academic-tabs" aria-label="Hệ đào tạo">
            <?php foreach(Review::TYPES as $type=>$label): ?><a class="topic-academic" data-category="<?= e($type) ?>" href="<?= e(Review::url($f,['loai'=>$type,'xem'=>0,'page'=>1])) ?>" <?= $f['loai']===$type?'aria-current="page"':'' ?>><?= e($label) ?><span class="admin-tab-count"><?= e($vm['counts'][$type]) ?></span></a><?php endforeach; ?>
        </nav></div>
        <form class="admin-toolbar ls-search" method="get" action="<?= e(BASE_URL.'giang_vien/duyet_sinh_vien.php') ?>" role="search">
            <?php foreach(['loai','xem','search_mssv','search_ten','search_lop'] as $key): if($f[$key]==='')continue; ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($f[$key]) ?>"><?php endforeach; ?>
            <div class="topic-search-field"><?= UI::icon('search') ?><input type="search" name="search" maxlength="500" value="<?= e($f['search']) ?>" placeholder="Tìm MSSV, họ tên, lớp hoặc đề tài..." aria-label="Tìm MSSV, họ tên, lớp hoặc đề tài"></div>
            <button class="topic-button topic-primary" type="submit">Tìm kiếm</button>
            <?php if($hasSearch): ?><a class="topic-button" href="<?= e(Review::url(['loai'=>$f['loai'],'xem'=>$f['xem']])) ?>">Xóa tìm kiếm</a><?php endif; ?>
        </form>
        <?php if($vm['selectedTopic']): ?><div class="lr-applied-topic" data-topic-card data-category="<?= e($vm['selectedTopic']['he_dao_tao']) ?>"><span class="topic-ribbon-category" hidden><?= e(Review::TYPES[$vm['selectedTopic']['he_dao_tao']]) ?></span><a href="<?= e(BASE_URL.'giang_vien/danh_sach_de_tai.php?drawer=detail&id='.(int)$f['xem']) ?>" data-student-detail="<?= e($f['xem']) ?>" data-review-open><?= e($vm['selectedTopic']['tieu_de']) ?></a><a class="topic-link" href="<?= e(Review::url($f,['xem'=>0,'page'=>1])) ?>">Xóa lọc đề tài</a></div><?php endif; ?>
        <?php $full=[];foreach($vm['rows'] as $row)if(!empty($row['blockedQuota']))$full[$row['he_dao_tao']]=Review::TYPES[$row['he_dao_tao']]; if($full): ?><p class="lr-quota" role="status">Bạn đã đủ số lượng sinh viên hướng dẫn hệ <strong><?= e(implode(', ',$full)) ?></strong>. Các yêu cầu thuộc hệ này chỉ có thể từ chối.</p><?php endif; ?>
        <div class="tm-result-toolbar"><p role="status">Hiển thị <?= $vm['from'] ? $vm['to'] - $vm['from'] + 1 : 0 ?>/<?= e($vm['total']) ?> yêu cầu chờ duyệt</p></div>
        <?php if(!$vm['rows']): ?><div class="tm-empty"><h2><?= $hasSearch?'Không tìm thấy yêu cầu phù hợp':'Không có yêu cầu chờ duyệt' ?></h2></div>
        <?php else: ?><div class="tm-table-wrapper"><table class="tm-table admin-table lr-table" aria-label="Sinh viên đang chờ xét duyệt"><thead><tr><th scope="col">Sinh viên</th><th scope="col">MSSV / Lớp</th><th scope="col">Đề tài</th><th scope="col">Hệ</th><th scope="col">Ngày đăng ký</th><th scope="col">Thao tác</th></tr></thead><tbody>
            <?php foreach($vm['rows'] as $row): ?><tr data-review-row="<?= e($row['id']) ?>" data-topic-card data-category="<?= e($row['he_dao_tao']) ?>">
                <td class="ls-student"><strong><?= e($row['ten_sinh_vien']) ?></strong><?php if($row['email_sinh_vien']!==''): ?><span class="ls-email"><?= e($row['email_sinh_vien']) ?></span><?php endif; ?></td>
                <td data-label="MSSV / Lớp"><span class="lr-code-class"><strong><?= e($row['ma_sinh_vien']) ?></strong><span><?= e(trim((string)$row['lop'])?:'—') ?></span></span></td>
                <td class="tm-name lr-topic"><a href="<?= e(BASE_URL.'giang_vien/danh_sach_de_tai.php?drawer=detail&id='.(int)$row['de_tai_id']) ?>" data-student-detail="<?= e($row['de_tai_id']) ?>"><?= e($row['tieu_de']) ?></a></td>
                <td data-label="Hệ"><span class="tm-system topic-academic topic-ribbon-category" data-category="<?= e($row['he_dao_tao']) ?>"><?= e(Review::TYPES[$row['he_dao_tao']]) ?></span></td>
                <td class="tm-date" data-label="Ngày đăng ký"><?= e(!empty($row['ngay_dang_ky'])&&strtotime($row['ngay_dang_ky'])!==false?date('d/m/Y H:i',strtotime($row['ngay_dang_ky'])):'—') ?></td>
                <td class="lr-actions-cell"><?= View::render('lecturers/partials/review-actions',['row'=>$row,'filters'=>$f]) ?></td>
            </tr><?php endforeach; ?>
        </tbody></table></div><?= View::render('partials/pagination',$vm['pagination']) ?><?php endif; ?>
    </section>
</div></div>
