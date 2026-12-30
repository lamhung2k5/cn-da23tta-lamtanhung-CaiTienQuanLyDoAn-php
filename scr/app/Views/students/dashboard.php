<?php use App\Core\View;use App\ViewModels\StudentPortalViewModel as UI;
$student=$vm['student'];$value=static fn($key)=>trim((string)($student[$key]??''))?:'—'; ?>
<div class="student-dashboard role-dashboard topic-system"><header class="article-title-band sd-title-band"><div class="sd-title"><h1 class="article-title">Tổng quan</h1><span class="article-accent" aria-hidden="true"></span></div></header>
<div class="dash-content">
<div class="dash-student">
<section class="dash-topics" aria-labelledby="sd-registration-title"><h2 class="ld-section-title" id="sd-registration-title">Đề tài đã đăng ký</h2>
<?php foreach(['co_so_nganh'=>['Cơ sở ngành','cơ sở ngành'],'chuyen_nganh'=>['Chuyên ngành','chuyên ngành']] as $type=>[$label,$lower]):
    $mine=array_filter($vm['registrations'],static fn($t)=>$t['category']===$type);
    foreach($mine as $t)echo View::render('students/partials/registration-card',$vm+['topic'=>$t]);
    if($mine)continue; ?>
    <article class="sd-surface dash-empty" data-category="<?= e($type) ?>"><header><h3><?= e($label) ?></h3><span class="sd-status">Chưa đăng ký</span></header>
        <div><p>Bạn chưa đăng ký đề tài <?= e($lower) ?>.</p><a class="topic-link" href="<?= e(BASE_URL.'sinh_vien/danh_sach_de_tai.php?loai='.$type) ?>">Tìm đề tài <?= UI::icon('chevron') ?></a></div></article>
<?php endforeach; ?></section>
<section class="sd-surface dash-profile" aria-labelledby="sd-student-title"><h2 id="sd-student-title">Thông tin sinh viên</h2>
    <div class="dash-profile-name"><span aria-hidden="true"><?= UI::icon('user') ?></span><strong><?= e($value('name')) ?></strong></div>
    <dl><?php foreach(['code'=>'MSSV','className'=>'Lớp','major'=>'Ngành','cohort'=>'Khóa học','email'=>'Email'] as $key=>$label): ?><div><dt><?= e($label) ?></dt><dd><?= e($value($key)) ?></dd></div><?php endforeach; ?></dl>
    <a class="topic-link sd-link" href="<?= e(BASE_URL.'profile.php') ?>">Xem hồ sơ <?= UI::icon('chevron') ?></a></section>
</div>
<?= View::render('partials/milestone-panel',['boards'=>$vm['boards'],'names'=>['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'],'register'=>true]) ?>
</div></div>
