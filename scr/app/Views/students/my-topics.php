<?php use App\Core\View;use App\ViewModels\StudentPortalViewModel as UI; ?>
<div class="student-dashboard student-my-topics topic-system"><header class="article-title-band sd-title-band"><div class="sd-title"><h1 class="article-title">Đề tài của tôi</h1><span class="article-accent" aria-hidden="true"></span></div></header>
<div class="student-my-topics-content">
<?php if($vm['registrations']): ?><div class="student-registration-toolbar"><p role="status">Hiển thị <?= count($vm['registrations']) ?>/<?= count($vm['registrations']) ?> đề tài</p><a class="topic-link" href="<?= e(UI::pageUrl('catalog')) ?>">Tìm đề tài <?= UI::icon('chevron') ?></a></div><div class="sd-registration-list"><?php foreach($vm['registrations'] as $t)echo View::render('students/partials/registration-card',$vm+['topic'=>$t,'registrationDetail'=>true]); ?></div>
<?php else: ?><section class="sd-surface"><div class="sd-feedback sd-empty"><?= UI::icon('file') ?><h2>Bạn chưa đăng ký đề tài nào</h2><a class="topic-button topic-primary sd-button" href="<?= e(UI::pageUrl('catalog')) ?>">Tìm đề tài</a></div></section><?php endif; ?>
</div></div>
