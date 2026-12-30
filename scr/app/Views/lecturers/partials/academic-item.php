<?php use App\Core\View; ?>
<div class="lecturer-academic-item"><dt><?= View::render('lecturers/partials/icon',['icon'=>$vm['icon'],'size'=>20]) ?><span><?= e($vm['label']) ?></span></dt><dd><?= e($vm['value']) ?></dd></div>
