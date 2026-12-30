<?php use App\ViewModels\StudentPortalViewModel as UI; ?>
<section class="ld-stats" aria-label="<?= e($vm['statsLabel']??'Thống kê giảng viên') ?>">
<?php foreach($vm['stats'] as $s): $tag=isset($s['href'])?'a':'div'; ?>
<<?= $tag ?> class="sd-surface ld-stat"<?= empty($s['alert'])?'':' data-alert' ?><?= isset($s['href'])?' href="'.e($s['href']).'"':'' ?>><div class="ld-stat-heading"><?= UI::icon($s['icon']) ?><h2><?= e($s['label']) ?></h2></div><strong><?= e($s['value']) ?></strong><?php if(!empty($s['detail'])): ?><span><?= e($s['detail']) ?></span><?php endif; ?></<?= $tag ?>>
<?php endforeach; ?>
</section>
