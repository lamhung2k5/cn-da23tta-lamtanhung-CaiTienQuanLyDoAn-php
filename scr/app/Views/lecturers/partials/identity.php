<?php use App\Core\View; $p=$vm['lecturer']; ?>
<div class="lecturer-identity"><span class="lecturer-avatar" aria-hidden="true"><?= View::render('lecturers/partials/icon',['icon'=>'user','size'=>28]) ?></span><h2 class="lecturer-name"><?= e($p['fullName']) ?></h2></div>
