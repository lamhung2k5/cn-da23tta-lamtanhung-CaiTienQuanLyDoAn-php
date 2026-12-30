<?php

use App\Core\Asset; ?>
<section class="top-row content-container" aria-label="Thông tin và thời gian đăng ký">
    <?php $banners = $vm['banners'] ?? []; if (!$banners): ?><div class="carousel"><img id="banner" src="<?= e(Asset::url('campus.png')) ?>" alt="Khuôn viên Trường Đại học Trà Vinh"></div>
    <?php else: ?><div class="carousel has-slides" data-interval="<?= (int)($vm['bannerInterval'] ?? 6) ?>" aria-roledescription="carousel" aria-label="Ảnh giới thiệu">
        <?php foreach ($banners as $i => $banner): $src = \App\Services\HomeBannerService::src($banner); $alt = $banner['alt'] ?: \App\Services\HomeBannerService::DEFAULT_ALT; $link = safeHref($banner['link']); ?>
            <?php if ($banner['link'] !== '' && $link !== '#'): ?><a class="banner-slide" href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer" <?= $i ? 'hidden' : '' ?>><img src="<?= e($src) ?>" alt="<?= e($alt) ?>"></a>
            <?php else: ?><div class="banner-slide" <?= $i ? 'hidden' : '' ?>><img src="<?= e($src) ?>" alt="<?= e($alt) ?>"></div><?php endif; ?>
        <?php endforeach; ?>
        <?php if (count($banners) > 1): ?><div class="glass banner-controls">
            <button type="button" data-slide="prev" aria-label="Ảnh trước"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
            <div class="dots"><?php foreach ($banners as $i => $banner): ?><button type="button" aria-label="Ảnh <?= $i + 1 ?>" <?= $i ? '' : 'aria-current="true"' ?>><i></i></button><?php endforeach; ?></div>
            <button type="button" data-slide="next" aria-label="Ảnh sau"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
        </div><?php endif; ?>
    </div><?php endif; ?>
    <div class="clocks" id="clocks">
        <?php foreach ($vm['schedules'] as $index => $schedule):
            $stateClass = ['before' => 'upcoming', 'closed' => 'ended', 'unconfigured' => 'missing'][$schedule['state']] ?? $schedule['state'];
            $card = $vm['boards'][$schedule['type']] ?? null;
            if ($card && array_filter($vm['boards'] ?? [], static fn ($b) => !empty($b['hasMilestones']))) { echo \App\Core\View::render('partials/milestone-card', ['card' => $card, 'register' => true]); continue; } ?>
            <section class="clock" data-schedule="<?= (int)$index ?>" style="--track:var(<?= $index === 0 ? '--blue' : '--success' ?>)">
                <div class="clockhead"><strong><?= e($schedule['name']) ?></strong><span class="status <?= e($stateClass) ?>"><?= e($schedule['label']) ?></span></div>
                <div class="digits"><?php foreach (['NGÀY', 'GIỜ', 'PHÚT', 'GIÂY'] as $unit): ?><div class="digit"><b>--</b><small><?= e($unit) ?></small></div><?php endforeach; ?></div>
                <div class="segments pending" aria-hidden="true"><?php for ($i = 0; $i < 25; $i++): ?><i></i><?php endfor; ?></div>
                <div class="clockfoot"><span><?= $schedule['state'] === 'before' ? 'Bắt đầu:' : 'Kết thúc:' ?></span><time><?= e($schedule['close'] ? date('H:i d/m/Y', strtotime($schedule['state'] === 'before' ? $schedule['open'] : $schedule['close'])) : '—') ?></time></div>
                <div class="clockaction"><a class="registration-link" href="<?= e($schedule['loginUrl']) ?>" <?= !$schedule['canRegister'] ? 'hidden' : '' ?>>Đăng ký đề tài <?= \App\ViewModels\StudentPortalViewModel::icon('chevron') ?></a><span class="registration-status" <?= $schedule['canRegister'] ? 'hidden' : '' ?>><?= e($schedule['label']) ?></span></div>
            </section>
        <?php endforeach; ?>
        <?php if (!$vm['schedules']): ?><section class="clock">
                <p>Chưa thể tải lịch đăng ký.</p>
            </section><?php endif; ?>
    </div>
</section>