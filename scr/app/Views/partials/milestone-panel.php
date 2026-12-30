<?php

use App\Services\MilestoneBoard;
use App\ViewModels\StudentPortalViewModel as UI;

// Khu vực "Mốc đồ án" dùng chung, đặt cuối ba trang Tổng quan.
// $vm['boards']: thẻ của MilestoneBoard; $vm['names']: category => tên hệ cần hiện (kể cả khi chưa có lịch).
// $vm['register']: hiện liên kết đăng ký; $vm['manage']: URL "Thiết lập lịch".
?>
<section class="mp" aria-labelledby="mile-heading">
    <header class="mp-head"><h2 class="ld-section-title" id="mile-heading">Mốc đồ án</h2><?php if (!empty($vm['manage'])): ?><a class="topic-link" href="<?= e($vm['manage']) ?>">Thiết lập lịch <?= UI::icon('chevron') ?></a><?php endif; ?></header>
    <div class="mp-list"><?php foreach ($vm['names'] as $type => $name):
        $card = $vm['boards'][$type] ?? ['category' => $type, 'name' => $name, 'focus' => null, 'state' => 'unset', 'target' => null, 'now' => time(), 'steps' => []];
        $focus = $card['focus'];
        $left = $card['target'] === null ? 0 : max(0, $card['target'] - $card['now']);
        $remaining = $left >= 86400 ? intdiv($left, 86400) . ' ngày' : gmdate('H:i:s', $left);
        $paused = !empty($card['paused']) && $focus && $focus['id'] === 'dang_ky';
        $status = $paused ? 'Tạm đóng' : ['current' => 'Đang diễn ra', 'upcoming' => 'Sắp tới', 'done' => 'Đã kết thúc', 'unset' => 'Chưa đặt lịch'][$card['state']];
        $steps = MilestoneBoard::timeline($card);
        $position = 0;
        foreach ($steps as $i => $step) {
            if ($focus && $step['id'] === $focus['id']) {
                $position = $i + 1;
            }
        }
    ?>
        <section class="sd-surface mp-item" data-category="<?= e($card['category']) ?>" data-state="<?= e($card['state']) ?>" aria-label="<?= e('Mốc đồ án: ' . $card['name']) ?>">
            <div class="mp-title"><h3><?= e($card['name']) ?></h3><span class="mp-status"><?= e($status) ?></span></div>
            <?php if ($focus): ?>
                <div class="mp-now">
                    <p class="mp-stage"><?= e($card['state'] === 'current' ? $focus['label'] : 'Sắp tới: ' . $focus['label']) ?></p>
                    <p class="mp-left"><?= $card['state'] === 'current' ? 'Còn' : 'Bắt đầu sau' ?> <span data-mile-left="<?= e($left) ?>" data-mile-short role="timer"><b><?= e($remaining) ?></b></span></p>
                </div>
            <?php endif; ?>
            <div class="mp-meta">
                <p class="mp-foot"><?php if ($focus): ?><?= $card['state'] === 'current' ? 'Hạn: ' . e($focus['toText']) : 'Bắt đầu: ' . e($focus['fromText']) ?><?php if ($focus['room'] !== ''): ?> · Phòng <?= e($focus['room']) ?><?php endif; ?><?php else: ?><?= $card['state'] === 'unset' ? 'Chưa đặt lịch cho đợt này' : 'Đợt đã kết thúc' ?><?php endif; ?></p>
                <?php if (!empty($vm['register']) && !empty($card['canRegister'])): ?><a class="topic-link mp-register" href="<?= e($card['loginUrl']) ?>">Đăng ký đề tài <?= UI::icon('chevron') ?></a><?php endif; ?>
            </div>
            <?php if ($card['steps']): ?><details class="mp-detail">
                <summary><span class="mp-dots" aria-hidden="true"><?php foreach ($steps as $step): ?><i data-state="<?= e($step['state']) ?>"></i><?php endforeach; ?></span><span><?= $position ? 'Bước ' . $position . '/' . count($steps) . ' · ' : '' ?>Xem lịch</span></summary>
                <ol><?php foreach ($steps as $step):
                    $range = $step['state'] === 'unset' ? 'Chưa đặt lịch' : $step['fromText'] . ' – ' . $step['toText'] . ($step['room'] !== '' ? ' · Phòng ' . $step['room'] : ''); ?>
                    <li data-state="<?= e($step['state']) ?>"<?= $focus && $focus['id'] === $step['id'] ? ' aria-current="step"' : '' ?>><span><?= e($step['short']) ?></span><small><?= e($range) ?></small></li>
                <?php endforeach; ?></ol>
            </details><?php endif; ?>
        </section>
    <?php endforeach; ?></div>
</section>
