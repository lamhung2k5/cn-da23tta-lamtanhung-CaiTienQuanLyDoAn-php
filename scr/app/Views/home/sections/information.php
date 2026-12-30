<div class="information-grid content-container">
    <section class="news-section" aria-labelledby="news-title">
        <h2 class="section-heading" id="news-title">Thông báo</h2>
        <div class="announcement-panel" id="announcement">
            <?php $featured = $vm['announcements'][0] ?? null;
            if ($featured): ?>
                <a class="featured" href="<?= e($featured['href']) ?>">
                    <div class="accent"></div>
                    <div class="eyebrow">THÔNG BÁO NỔI BẬT</div>
                    <h3><?= e($featured['title']) ?></h3>
                    <p><?= e($featured['summary']) ?></p>
                    <div class="meta"><time><?= e($featured['date']) ?></time><span class="detail-link">Xem chi tiết <?= \App\ViewModels\StudentPortalViewModel::icon('chevron') ?></span></div>
                </a>
            <?php endif; ?>
            <section class="listpanel" aria-label="Danh sách thông báo">
                <div class="listbody">
                    <?php foreach (array_slice($vm['announcements'], 1, 4) as $item): ?>
                        <a class="listrow" href="<?= e($item['href']) ?>"><span class="stripe"></span><span><strong><?= e($item['title']) ?></strong><span class="summary"><?= e($item['summary']) ?></span></span><span class="dateaction"><time><?= e($item['date']) ?></time><span class="reveal">Xem chi tiết</span></span></a>
                    <?php endforeach; ?>
                    <?php if (count($vm['announcements']) < 2): ?><div class="empty"><?= $featured ? 'Không có thông báo khác.' : 'Chưa có thông báo công khai.' ?></div><?php endif; ?>
                </div>
                <div class="newsfooter"><span>Hiển thị <?= count($vm['announcements']) ?>/<?= (int)$vm['total'] ?> thông báo</span><a href="<?= e(BASE_URL . 'thong_bao_cong_khai.php') ?>">Xem tất cả thông báo <?= \App\ViewModels\StudentPortalViewModel::icon('chevron') ?></a></div>
            </section>
        </div>
    </section>
    <section class="calendar-section" aria-labelledby="calendar-title">
        <h2 class="section-heading" id="calendar-title">Lịch đồ án</h2>
        <section class="calendar">
            <div class="calnav"><strong id="month"></strong>
                <div class="controls"><button aria-label="Tháng trước" id="prev">‹</button><button id="today">Hôm nay</button><button aria-label="Tháng sau" id="next">›</button></div>
            </div>
            <div aria-hidden="true" class="weekdays"><span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span></div>
            <div class="days" id="days"></div>
            <div class="legend"><span><i></i>Cơ sở ngành</span><span><i></i>Chuyên ngành</span><?php if (!empty($vm['boards']['chung'])): ?><span class="legend-shared"><b></b>Mốc chung</span><?php endif; ?><?php if (!empty($vm['events'])): ?><span class="legend-mark"><b></b>Ngày có mốc</span><?php endif; ?></div>
            <div class="detailhead"><strong id="dateLabel"></strong><span id="count"></span></div>
            <div id="detail" class="detail" tabindex="0" aria-label="Chi tiết trong ngày" aria-live="polite"></div>
            <section class="upcoming" id="upcoming" aria-labelledby="upcoming-title" hidden><strong id="upcoming-title">Sắp tới</strong><ul></ul></section>
            <noscript>
                <p>Bật JavaScript để xem lịch theo ngày. Thời gian đăng ký và các mốc được hiển thị phía trên.</p>
            </noscript>
        </section>
    </section>
</div>