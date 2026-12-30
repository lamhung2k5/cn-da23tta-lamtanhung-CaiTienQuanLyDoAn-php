<?php use App\Core\View;use App\ViewModels\StudentPortalViewModel as UI; ?>
<div class="student-dashboard leader-dashboard role-dashboard topic-system" id="leader-dashboard" data-endpoint="<?= e(BASE_URL.'lanh_dao/dashboard.php') ?>">
    <header class="article-title-band sd-title-band"><div class="sd-title"><h1 class="article-title">Tổng quan</h1><span class="article-accent" aria-hidden="true"></span></div></header>
    <div class="dash-content">
        <?= View::render('partials/workspace-stat-cards',$vm+['statsLabel'=>'Thống kê hệ thống']) ?>
        <section class="dash-block" aria-labelledby="leader-pending-heading">
            <h2 class="ld-section-title" id="leader-pending-heading">Đề tài chờ duyệt</h2>
            <div class="dash-pair leader-pending-board"><?php foreach($vm['categories'] as $type=>$category) echo View::render('leaders/partials/pending-panel',['type'=>$type,'category'=>$category]); ?></div>
        </section>
        <?= View::render('partials/milestone-panel',['boards'=>$vm['boards'],'names'=>['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành']+(empty($vm['boards']['chung'])?[]:['chung'=>'Mốc chung cả hai hệ']),'manage'=>BASE_URL.'lanh_dao/cai_dat_thong_so.php?tab=dot-do-an']) ?>
    </div>
</div>
