<?php use App\Core\View; ?>
<main id="home" class="lecturer-main" tabindex="-1" data-lecturer-directory data-unavailable="<?= $vm['unavailable']?'true':'false' ?>">
    <header class="article-title-band"><div class="lecturer-container"><nav class="article-breadcrumb" aria-label="Đường dẫn"><ol><li><a href="<?= e(BASE_URL.'index.php') ?>">Trang chủ</a></li><li><svg width="12" height="12" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m9 5 7 7-7 7"/></svg><span aria-current="page">Khoa Công nghệ thông tin</span></li></ol></nav><h1 class="article-title">Giảng viên hướng dẫn</h1><span class="article-accent" aria-hidden="true"></span></div></header>
    <div class="lecturer-container lecturer-directory">
        <div class="lecturer-toolbar"><?= View::render('lecturers/partials/role-filter',$vm) ?><p class="lecturer-results" id="lecturer-results" role="status" aria-live="polite" aria-atomic="true"<?= $vm['unavailable']?' hidden':'' ?>>Hiển thị <?= e($vm['total']) ?>/<?= e($vm['total']) ?> giảng viên</p></div>
        <noscript><p>Bật JavaScript để lọc theo chức vụ. Danh sách hiển thị toàn bộ giảng viên công khai.</p></noscript>
        <div id="lecturer-grid-region">
            <?php if ($vm['unavailable']): echo View::render('lecturers/partials/feedback',['kind'=>'error']); ?>
            <?php elseif (!$vm['lecturers']): echo View::render('lecturers/partials/feedback',['kind'=>'empty']); ?>
            <?php else: ?><ul class="lecturer-grid"><?php foreach ($vm['lecturers'] as $lecturer): ?><li class="lecturer-grid-item" data-lecturer-role="<?= e($lecturer['publicRole']) ?>"><?= View::render('lecturers/partials/card',['lecturer'=>$lecturer]) ?></li><?php endforeach; ?></ul><div id="lecturer-filter-empty" hidden><?= View::render('lecturers/partials/feedback',['kind'=>'filtered']) ?></div><?php endif; ?>
        </div>
    </div>
</main>
