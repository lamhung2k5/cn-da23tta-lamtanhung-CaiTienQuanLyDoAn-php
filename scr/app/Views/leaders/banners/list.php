<?php use App\Services\HomeBannerService;use App\ViewModels\StudentPortalViewModel as Icons; $first = null; foreach ($vm['items'] as $item) { if (!$item['hidden']) { $first = $item['file']; break; } } ?>
<?php if (!$vm['items']): ?><p class="banner-empty">Chưa có ảnh nào. Trang chủ đang dùng ảnh mặc định.</p>
<?php else: ?><ol class="banner-grid">
<?php foreach ($vm['items'] as $index => $item): $number = $index + 1; ?>
    <li class="banner-card<?= $item['hidden'] ? ' is-hidden' : '' ?>" data-id="<?= e($item['file']) ?>">
        <figure draggable="true" title="Kéo để đổi thứ tự">
            <img src="<?= e(HomeBannerService::src($item)) ?>" alt="<?= e($item['alt'] ?: 'Ảnh ' . $number) ?>" draggable="false">
            <?php if ($item['file'] === $first): ?><figcaption class="banner-badge">Hiện đầu tiên</figcaption><?php elseif ($item['hidden']): ?><figcaption class="banner-badge is-muted">Đang ẩn</figcaption><?php endif; ?>
        </figure>
        <label>Mô tả ảnh<input name="alt" maxlength="150" value="<?= e($item['alt']) ?>" placeholder="<?= e(HomeBannerService::DEFAULT_ALT) ?>"></label>
        <label>Liên kết khi bấm (không bắt buộc)<input name="link" type="url" maxlength="2048" value="<?= e($item['link']) ?>" placeholder="https://"></label>
        <div class="banner-actions">
            <button type="button" class="topic-button" data-banner-move="-1" aria-label="Đưa ảnh <?= $number ?> lên trước" <?= $index === 0 ? 'disabled' : '' ?>>‹</button>
            <button type="button" class="topic-button" data-banner-move="1" aria-label="Đưa ảnh <?= $number ?> ra sau" <?= $number === count($vm['items']) ? 'disabled' : '' ?>>›</button>
            <button type="button" class="topic-button" data-banner-toggle><?= Icons::icon($item['hidden'] ? 'eye' : 'eye-off') ?><span><?= $item['hidden'] ? 'Hiện' : 'Ẩn' ?></span></button>
            <button type="button" class="topic-button is-danger" data-banner-delete><?= Icons::icon('trash') ?><span>Xóa</span></button>
            <button type="button" class="topic-button topic-primary" data-banner-save disabled><?= Icons::icon('check') ?><span>Lưu</span></button>
        </div>
    </li>
<?php endforeach; ?>
</ol><?php endif; ?>
