<?php

use App\Core\Asset;
use App\Core\View; $vm['notificationCount']??=\App\Services\WorkspaceNavigationService::unreadCount(); $workspaceNavigation=\App\Services\WorkspaceNavigationService::current($vm);$vm['workspaceNavigation']=$workspaceNavigation;$vm['hasWorkspaceSidebar']=$workspaceNavigation!==null; ?>
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($vm['title']) ?></title>
    <meta name="csrf-token" content="<?= e(generateCSRF()) ?>">
    <script src="<?= e(Asset::url('theme.js')) ?>"></script>
    <?php foreach (['tokens.css', 'landing.css', 'refinement.css', 'layout.css', 'production.css'] as $style): ?>
        <link rel="stylesheet" href="<?= e(Asset::url($style)) ?>">
    <?php endforeach; ?>
    <?php if (!empty($vm['article'])): ?>
        <link rel="stylesheet" href="<?= e(Asset::url('article.css')) ?>"><?php endif; ?>
    <?php if (!empty($vm['listPage'])): ?>
        <link rel="stylesheet" href="<?= e(Asset::url('announcement-list.css')) ?>"><?php endif; ?>
    <?php if (!empty($vm['topicPage'])): foreach (['topic-layers.css','academic-category.css','topics.css','filter-controls.css','contextual-drawer.css','topic-academic.css'] as $style): ?>
        <link rel="stylesheet" href="<?= e(Asset::url($style)) ?>">
    <?php endforeach; endif; ?>
    <?php if (!empty($vm['lecturerPage'])): foreach (['lecturers.css','lecturer-feedback.css'] as $style): ?>
        <link rel="stylesheet" href="<?= e(Asset::url($style)) ?>">
    <?php endforeach; endif; ?>
    <?php if (!empty($vm['lecturerProfilePage'])): ?><link rel="stylesheet" href="<?= e(Asset::url('lecturer-profile.css')) ?>"><?php endif; ?>
    <?php if (!empty($vm['authenticationPage'])): foreach (['auth-controls.css','authentication.css'] as $style): ?><link rel="stylesheet" href="<?= e(Asset::url($style)) ?>"><?php endforeach; endif; ?>
    <?php if (!empty($vm['passwordSupportPage'])): ?><link rel="stylesheet" href="<?= e(Asset::url('password-support.css')) ?>"><?php endif; ?>
    <?php if(isLoggedIn()): foreach(['workspace.css','workspace-navigation.css','workspace-common.css'] as $key): ?><link rel="stylesheet" href="<?= e(Asset::url($key)) ?>"><?php endforeach;endif; ?>
    <?php if($workspaceNavigation): foreach(['sidebar.css','workspace-public.css'] as $key): ?><link rel="stylesheet" href="<?= e(Asset::url($key)) ?>"><?php endforeach;endif; ?>
    <?php if(!empty($vm['changePasswordPage'])): ?><link rel="stylesheet" href="<?= e(Asset::url('change-password.css')) ?>"><?php endif; ?>
    <?php if(!empty($vm['thesisPublic'])): ?><link rel="stylesheet" href="<?= e(Asset::url('thesis-content.css')) ?>"><?php endif; ?><link rel="icon" href="<?= e(Asset::url('logo.png')) ?>">
<?php if(isLoggedIn()): ?><link rel="stylesheet" href="<?= e(Asset::url('account-trigger.css')) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= e(Asset::url('header-interactions.css')) ?>">
<?php if(!empty($vm['topicPage'])): ?><link rel="stylesheet" href="<?= e(Asset::url('combobox.css')) ?>"><?php endif; ?>
<?php if(!empty($vm['boards'])): ?><link rel="stylesheet" href="<?= e(Asset::url('milestones.css')) ?>"><?php endif; ?>
</head>

<body class="<?= $workspaceNavigation?'authenticated-site ':'' ?>rc1<?= !empty($vm['article']) ? ' article-page' : '' ?><?= !empty($vm['listPage']) ? ' announcement-list-page' : '' ?><?= !empty($vm['topicPage']) ? ' topic-system' : '' ?><?= !empty($vm['lecturerPage']) ? ' lecturer-system' : '' ?><?= !empty($vm['lecturerProfilePage']) ? ' lecturer-profile-page' : '' ?><?= !empty($vm['authenticationPage']) ? ' auth-page' : '' ?><?= !empty($vm['passwordSupportPage']) ? ' password-support-page' : '' ?>">
    <a class="skip-link" href="#home">Đến nội dung chính</a>
    <?php if($workspaceNavigation): ?><div id="authenticated-shell"><?php endif; ?>
    <?= View::render('partials/public-header', $vm) ?>
    <?php if($workspaceNavigation): ?><div class="ias-workspace portal-body" id="ias-workspace" data-sidebar-mode="desktop"><?= View::render('partials/workspace-sidebar',$vm) ?><div class="ias-main" id="ias-main"><?php endif; ?>
    <?= $vm['content'] /* Application-rendered View, never request HTML. */ ?>
    <?php if(!$workspaceNavigation||empty($vm['changePasswordPage'])) echo View::render('partials/public-footer', $vm); ?>
    <?php if($workspaceNavigation): ?></div><div class="sidebar-overlay" aria-hidden="true"></div></div></div><?php endif; ?>
    <?php if (empty($vm['article'])): ?><script id="landing-data" type="application/json">
            <?= js(['schedules' => $vm['schedules'], 'events' => $vm['events'] ?? [], 'serverNow' => $vm['serverNow']]) ?>
        </script><?php endif; ?>
    <?php if (!empty($vm['topicPage'])) echo View::render('topics/partials/drawer',$vm); ?>
    <script src="<?= e(Asset::url('header.js')) ?>"></script>
<?php if(!empty($vm['topicPage'])): ?>    <script defer src="<?= e(Asset::url('combobox.js')) ?>"></script><?php endif; ?>
<?php if(!empty($vm['banners'])): ?>    <script defer src="<?= e(Asset::url('banner.js')) ?>"></script><?php endif; ?>
<?php if(!empty($vm['boards'])): ?>    <script defer src="<?= e(Asset::url('milestones.js')) ?>"></script><?php endif; ?>
    <?php if($workspaceNavigation): foreach(['sidebar.js','workspace-shell.js'] as $key): ?><script src="<?= e(Asset::url($key)) ?>"></script><?php endforeach;endif; ?>
    <script src="<?= e(Asset::url(!empty($vm['article']) ? 'public.js' : 'landing.js')) ?>"></script>
    <?php if (!empty($vm['topicPage'])): foreach (['topic-section-navigation.js','contextual-drawer.js',!empty($vm['lecturerProfilePage'])?'lecturer-profile.js':'topics.js'] as $script): ?>
        <script src="<?= e(Asset::url($script)) ?>"></script>
    <?php endforeach; endif; ?>
    <?php if (!empty($vm['lecturerPage']) && empty($vm['lecturerProfilePage'])): ?><script src="<?= e(Asset::url('lecturers.js')) ?>"></script><?php endif; ?>
<?php if (!empty($vm['authenticationPage'])): ?><script src="<?= e(Asset::url('authentication.js')) ?>"></script><?php endif; ?>
<?php if(isLoggedIn()): ?><script src="<?= e(Asset::url('account.js')) ?>"></script><?php endif; ?>
<?php if(!empty($vm['changePasswordPage'])): ?><script src="<?= e(Asset::url('change-password.js')) ?>"></script><?php endif; ?>
</body>

</html>