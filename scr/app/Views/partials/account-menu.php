<?php use App\ViewModels\StudentPortalViewModel as UI; $a=$vm['account']; ?>
<button type="button" class="ias-account-trigger" id="ias-account-trigger" aria-label="<?= e('Tài khoản '.$a['name'].', '.$a['label']) ?>" aria-expanded="false" aria-controls="ias-account-panel"><span class="lecturer-avatar" aria-hidden="true"><?= UI::icon('user') ?></span><span class="ias-account-text"><strong><?= e($a['name']) ?></strong><small><?= e($a['label']) ?></small></span><?= UI::icon('down') ?></button>
<section class="ias-popup ias-account-panel" id="ias-account-panel" aria-label="Tài khoản" hidden><div class="ias-account-identity"><span class="lecturer-avatar" aria-hidden="true"><?= UI::icon('user') ?></span><div><strong><?= e($a['name']) ?></strong><span><?= e($a['label']) ?></span></div></div><div class="ias-account-actions">
<a class="ias-enter-workspace" href="<?= e($a['home']) ?>"><?= UI::icon('home') ?><span>Vào khu vực <?= e(mb_strtolower($a['label'],'UTF-8')) ?></span><?= UI::icon('chevron') ?></a>
<a href="<?= e($a['profileHref']??BASE_URL.'profile.php') ?>"><?= UI::icon('user') ?><span>Thông tin cá nhân</span></a>
<a href="<?= e($a['passwordHref']??BASE_URL.'change_password.php') ?>"><?= UI::icon('password') ?><span>Đổi mật khẩu</span></a>
<form method="post" action="<?= e(BASE_URL.'auth/logout.php') ?>"><?= csrf_field() ?><button class="ias-danger" type="submit"><?= UI::icon('logout') ?><span>Đăng xuất</span></button></form>
</div></section>
