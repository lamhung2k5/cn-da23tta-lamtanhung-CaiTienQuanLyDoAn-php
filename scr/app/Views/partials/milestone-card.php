<?php
$card = $vm['card'];
$focus = $card['focus'];
$left = $card['target'] === null ? 0 : max(0, $card['target'] - $card['now']);
$values = [intdiv($left, 86400), intdiv($left, 3600) % 24, intdiv($left, 60) % 60, $left % 60];
$paused = !empty($card['paused']) && $focus && $focus['id'] === 'dang_ky';
$status = $paused ? 'Tạm đóng' : ['current' => 'Đang diễn ra', 'upcoming' => 'Sắp tới', 'done' => 'Đã kết thúc', 'unset' => 'Chưa đặt lịch'][$card['state']];
// 'timeline' => true: hiện đủ mọi giai đoạn kèm ngày, kể cả mốc chưa đặt lịch.
// 'clock' => true: đồng hồ kiểu trang chủ (có thanh thời gian còn lại). 'extra': HTML đã render, đặt cuối thẻ.
$clock = !empty($vm['clock']);
$timeline = !empty($vm['timeline']);
$steps = $timeline ? \App\Services\MilestoneBoard::timeline($card) : $card['steps'];
$span = $focus && $card['state'] === 'current' ? max(0, $focus['to'] - $focus['from']) : 0;
$filled = $span ? (int) round(25 * min(1, $left / $span)) : 0;
?>
<section class="mile<?= $clock ? ' is-clock' : '' ?>" data-category="<?= e($card['category']) ?>" data-state="<?= e($card['state']) ?>" aria-label="<?= e('Mốc đồ án: ' . $card['name']) ?>">
    <div class="mile-head"><strong><?= e($card['name']) ?></strong><span class="mile-status"><?= e($status) ?></span></div>
    <?php if ($focus): ?>
        <p class="mile-title"><?= e($card['state'] === 'current' ? $focus['label'] : 'Sắp tới: ' . $focus['label']) ?></p>
        <div class="mile-count" data-mile-left="<?= e($left) ?>" role="timer" aria-label="<?= e($card['state'] === 'current' ? 'Thời gian còn lại' : 'Thời gian đến khi bắt đầu') ?>">
            <?php foreach (['Ngày', 'Giờ', 'Phút', 'Giây'] as $i => $unit): ?><span><b><?= e(str_pad((string) $values[$i], 2, '0', STR_PAD_LEFT)) ?></b><small><?= e($unit) ?></small></span><?php endforeach; ?>
        </div>
        <?php if ($clock): ?><div class="mile-segments<?= $span ? '' : ' is-pending' ?>"<?= $span ? ' data-mile-span="' . (int) $span . '"' : '' ?> aria-hidden="true"><?php for ($n = 0; $n < 25; $n++): ?><i<?= $n < $filled ? ' class="on"' : '' ?>></i><?php endfor; ?></div><?php endif; ?>
        <p class="mile-foot"><?= $card['state'] === 'current' ? 'Hạn: ' . e($focus['toText']) : 'Bắt đầu: ' . e($focus['fromText']) ?><?php if ($focus['room'] !== ''): ?> · Phòng <?= e($focus['room']) ?><?php endif; ?></p>
    <?php else: ?>
        <p class="mile-title"><?= $card['state'] === 'unset' ? 'Chưa đặt lịch cho đợt này' : 'Đợt đã kết thúc' ?></p>
    <?php endif; ?>
    <?php if (!empty($vm['register']) && !empty($card['canRegister'])): ?><a class="mile-register" href="<?= e($card['loginUrl']) ?>">Đăng ký đề tài <?= \App\ViewModels\StudentPortalViewModel::icon('chevron') ?></a><?php endif; ?>
    <?php if ($timeline || !$clock || count($steps) > 1): ?><ol class="mile-steps">
        <?php foreach ($steps as $step): $set = $step['state'] !== 'unset';
            $range = $set ? $step['fromText'] . ' – ' . $step['toText'] . ($step['room'] !== '' ? ' · Phòng ' . $step['room'] : '') : 'Chưa đặt lịch';
            $date = !$set ? $range : ($step['dateOnly'] ? substr($step['fromText'], 0, 5) . ' – ' . substr($step['toText'], 0, 5) : substr($step['toText'], -10)); ?>
            <li data-state="<?= e($step['state']) ?>" title="<?= e($step['label'] . ': ' . $range) ?>"<?= $focus && $focus['id'] === $step['id'] ? ' aria-current="step"' : '' ?>><i aria-hidden="true"><?= $step['state'] === 'done' ? '✓' : '' ?></i><span><?= e($step['short']) ?></span><?php if ($timeline): ?><small aria-hidden="true"><?= e($date) ?></small><?php endif; ?><span class="mile-sr"><?= e($range) ?></span></li>
        <?php endforeach; ?>
    </ol><?php endif; ?>
    <?= $vm['extra'] ?? '' ?>
</section>
