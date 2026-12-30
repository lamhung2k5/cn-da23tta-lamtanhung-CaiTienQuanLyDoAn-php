<?php use App\ViewModels\StudentPortalViewModel as UI;$c=$vm['category'];$type=$vm['type']; ?>
<section class="sd-surface topic-academic leader-pending-panel" data-category="<?= e($type) ?>" data-waiting="<?= $c['count']?'yes':'no' ?>" aria-labelledby="leader-<?= e($type) ?>">
    <header class="ld-panel-heading">
        <h3 id="leader-<?= e($type) ?>"><?= e($c['label']) ?></h3><span class="ld-count"><?= e($c['count']) ?> đề tài</span>
        <a class="topic-link" href="<?= e(BASE_URL.'lanh_dao/duyet_de_tai.php?loai='.$type) ?>" aria-label="<?= e('Xem tất cả đề tài '.$c['label'].' chờ duyệt') ?>">Xem tất cả <?= UI::icon('chevron') ?></a>
    </header>
    <?php if($c['topics']): ?><div class="leader-topic-list" role="group" aria-label="<?= e('Danh sách chờ duyệt '.$c['label']) ?>"><?php foreach(array_slice($c['topics'],0,5) as $t): ?><article class="leader-topic-row" data-pending-id="<?= e($t['id']) ?>">
        <h4><a href="<?= e(BASE_URL.'lanh_dao/duyet_de_tai.php?loai='.$type.'&id='.(int)$t['id']) ?>" data-leader-topic="<?= e($t['id']) ?>" data-category="<?= e($type) ?>" aria-haspopup="dialog"><?= e($t['tieu_de']) ?></a></h4>
        <div class="leader-topic-meta"><p><?= UI::icon('user') ?><span><?= e($t['ten_giang_vien']) ?></span></p><p><?= UI::icon('calendar') ?><span>Ngày tạo: <?= e(UI::date($t['created_at'])) ?></span></p></div>
    </article><?php endforeach; ?></div><?php else: ?><div class="ld-empty"><p>Không có đề tài chờ duyệt</p></div><?php endif; ?>
</section>
