<form method="get" action="<?= e(BASE_URL.'giang_vien_chi_tiet_v2.php') ?>" id="profile-filter-form">
<input type="hidden" name="id" value="<?= e($vm['profile']['id']) ?>">
<fieldset class="profile-topic-filter"><legend class="lecturer-visually-hidden">Lọc theo loại đề tài</legend><div class="profile-filter-options">
<?php foreach (['all'=>'Tất cả đề tài','co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'] as $type=>$label): $text=$label.' ('.$vm['counts'][$type].')'; ?>
<label class="profile-type topic-academic" data-category="<?= e($type) ?>"><input type="radio" name="he_dao_tao" value="<?= e($type) ?>" <?= $vm['category']===$type?'checked':'' ?>><span class="profile-type-label"><span><?= e($text) ?></span><span aria-hidden="true" class="profile-type-measure"><?= e($text) ?></span></span></label>
<?php endforeach; ?></div></fieldset><noscript><button type="submit" class="topic-button">Áp dụng</button></noscript></form>
