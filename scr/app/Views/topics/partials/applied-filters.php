<?php
$f=$vm['filters'];
$lecturerNames=array_column($vm['lecturers'],'ho_ten','id');
$labels=['he_dao_tao'=>['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'][$f['he_dao_tao']] ?? '',
    'giang_vien'=>$f['giang_vien']!==''?($lecturerNames[$f['giang_vien']] ?? 'Giảng viên: '.$f['giang_vien']):'', 'search'=>$f['search']];
?>
<div class="topic-applied-filters"><?php foreach ($labels as $key=>$label): if ($label==='') continue; $query=$f; unset($query[$key]); ?><a class="topic-filter-chip" href="<?= e(BASE_URL.'danh_sach_de_tai_cong_khai.php?'.http_build_query($query)) ?>" aria-label="<?= e('Bỏ lọc: '.$label) ?>"><?= e($label) ?> <span aria-hidden="true">×</span></a><?php endforeach; ?></div>
