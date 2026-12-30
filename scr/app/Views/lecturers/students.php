<?php
use App\Core\View;
use App\ViewModels\LecturerStudentsViewModel as Students;
use App\ViewModels\StudentPortalViewModel as UI;
$f = $vm['filters'];
?>
<div class="lecturer-students topic-system admin-list" id="lecturer-students">
    <header class="tm-title-band admin-title">
        <div class="tm-title-row"><div><h1 class="article-title">Sinh viên của tôi</h1><span class="article-accent" aria-hidden="true"></span></div></div>
</header>
<div class="admin-content"><section class="admin-panel" aria-label="Danh sách sinh viên đã duyệt"><div class="tm-tabs-bar"><nav class="tm-academic-tabs" aria-label="Hệ đào tạo">
            <?php foreach (Students::TYPES as $type=>$label): ?>
                <a class="topic-academic" data-category="<?= e($type) ?>" href="<?= e(Students::url($f, ['loai'=>$type, 'page'=>1])) ?>" <?= $type === $f['loai'] ? 'aria-current="page"' : '' ?>><?= e($label) ?> <span class="admin-tab-count"><?= e($vm['counts'][$type]) ?></span></a>
            <?php endforeach; ?>
        </nav></div>
        <form class="admin-toolbar ls-search" method="get" action="<?= e(BASE_URL.'giang_vien/danh_sach_sinh_vien.php') ?>" role="search">
            <input type="hidden" name="loai" value="<?= e($f['loai']) ?>">
            <div class="topic-search-field"><?= UI::icon('search') ?><input type="search" name="search" value="<?= e($f['search']) ?>" maxlength="500" placeholder="Tìm MSSV, họ tên, lớp hoặc đề tài..." aria-label="Tìm MSSV, họ tên, lớp hoặc đề tài"></div>
            <button class="topic-button topic-primary" type="submit">Tìm kiếm</button>
            <?php if ($f['search'] !== ''): ?><a class="topic-button" href="<?= e(Students::url($f, ['search'=>'', 'page'=>1])) ?>">Xóa tìm kiếm</a><?php endif; ?>
        </form>
        <div class="tm-result-toolbar"><p role="status">Hiển thị <?= $vm['from'] ? $vm['to'] - $vm['from'] + 1 : 0 ?>/<?= e($vm['total']) ?> lượt đăng ký đã duyệt</p></div>
        <?php if (!$vm['rows']): ?>
            <div class="tm-empty"><h2><?= $f['search'] !== '' ? 'Không tìm thấy sinh viên phù hợp' : 'Chưa có sinh viên được duyệt' ?></h2><?php if ($f['search'] !== ''): ?><a class="topic-link" href="<?= e(Students::url($f, ['search'=>'', 'page'=>1])) ?>">Xóa tìm kiếm</a><?php endif; ?></div>
        <?php else: ?>
            <div class="tm-table-wrapper">
                <table class="tm-table admin-table ls-table" aria-label="Sinh viên đã được duyệt thực hiện đề tài của bạn">
                    <thead><tr><th scope="col">STT</th><th scope="col">MSSV</th><th scope="col">Họ tên</th><th scope="col">Lớp</th><th scope="col">Đề tài</th><th scope="col">Hệ</th><th scope="col">Ngày duyệt</th></tr></thead>
                    <tbody>
                    <?php foreach ($vm['rows'] as $index=>$row): ?>
                        <tr data-topic-card data-category="<?= e($row['he_dao_tao']) ?>" data-registration="<?= e($row['registration_id']) ?>">
                            <td class="ls-index" data-label="STT"><?= e($vm['from'] + $index) ?></td>
                            <td data-label="MSSV" class="ls-code"><?= e($row['ma_sinh_vien']) ?></td>
                            <td class="ls-student"><strong><?= e($row['student_name']) ?></strong><?php if (!empty($row['student_email'])): ?><span class="ls-email"><?= e($row['student_email']) ?></span><?php endif; ?></td>
                            <td data-label="Lớp"><?= e(trim((string)$row['lop']) ?: '—') ?></td>
                            <td class="tm-name ls-topic"><a href="<?= e(BASE_URL.'giang_vien/danh_sach_de_tai.php?drawer=detail&id='.(int)$row['id']) ?>" data-student-detail="<?= e($row['id']) ?>"><?= e($row['tieu_de']) ?></a></td>
                            <td data-label="Hệ"><span class="tm-system topic-academic topic-ribbon-category" data-category="<?= e($row['he_dao_tao']) ?>"><?= e(Students::TYPES[$row['he_dao_tao']] ?? '—') ?></span></td>
                            <td data-label="Ngày duyệt" class="tm-date"><?= e(!empty($row['ngay_duyet']) && strtotime($row['ngay_duyet']) !== false ? date('d/m/Y H:i', strtotime($row['ngay_duyet'])) : '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= View::render('partials/pagination', $vm['pagination']) ?>
        <?php endif; ?>
    </section>
</div></div>
