<?php use App\Core\View;use App\Services\HomeBannerService; $full = count($vm['items']) >= HomeBannerService::MAX_ITEMS; ?>
<div id="leader-banners" class="lecturer-students admin-list" data-action="<?= e($vm['action']) ?>" data-max="<?= HomeBannerService::MAX_ITEMS ?>" data-max-bytes="<?= HomeBannerService::MAX_BYTES ?>">
    <header class="tm-title-band admin-title"><div class="tm-title-row admin-title-stack"><div><h1 class="article-title">Ảnh trang chủ</h1><span class="article-accent" aria-hidden="true"></span></div>
        <label class="banner-interval">Tự chuyển ảnh<select data-banner-interval><?php foreach (HomeBannerService::INTERVALS as $seconds): ?><option value="<?= $seconds ?>" <?= $seconds === $vm['interval'] ? 'selected' : '' ?>><?= $seconds ? $seconds . ' giây' : 'Không tự chuyển' ?></option><?php endforeach; ?></select></label>
    </div></header>
    <div class="admin-content">
        <?= csrf_field() ?>
        <label class="banner-drop<?= $full ? ' is-full' : '' ?>" data-banner-drop>
            <input type="file" accept="image/jpeg,image/png,image/webp" multiple <?= $full ? 'disabled' : '' ?>>
            <strong>Kéo ảnh vào đây hoặc bấm để chọn</strong>
            <span>JPG, PNG, WebP · tối đa 5 MB · <b data-banner-count><?= count($vm['items']) ?></b>/<?= HomeBannerService::MAX_ITEMS ?> ảnh · nên dùng ảnh ngang</span>
        </label>
        <div data-banner-list><?= View::render('leaders/banners/list', ['items' => $vm['items']]) ?></div>
    </div>
</div>
