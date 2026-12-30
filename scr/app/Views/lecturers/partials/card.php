<?php
use App\Core\View;
use App\ViewModels\LecturerDirectoryViewModel as Lecturer;
$p=$vm['lecturer'];
$academic=[];
foreach ([['Học hàm/học vị','academicDegree','degree'],['Chức vụ','publicRole','role']] as [$label,$key,$icon]) {
    if (Lecturer::present($p[$key])) $academic[]=['label'=>$label,'value'=>$p[$key],'icon'=>$icon];
}
$contact=[];
foreach ([['Email','email','mail'],['Điện thoại','phone','phone'],['Số nội bộ','extension','extension']] as [$label,$key,$icon]) {
    if (Lecturer::present($p[$key])) $contact[]=['label'=>$label,'value'=>$p[$key],'kind'=>$key,'icon'=>$icon];
}
?>
<article class="lecturer-card" data-lecturer-id="<?= e($p['id']) ?>">
    <div class="lecturer-card-body">
        <?= View::render('lecturers/partials/identity',$vm) ?>
        <?php if ($academic): ?><dl class="lecturer-academic lecturer-content-group"><?php foreach ($academic as $item) echo View::render('lecturers/partials/academic-item',$item); ?></dl><?php endif; ?>
        <?php if ($contact): ?><dl class="lecturer-contact lecturer-content-group"><?php foreach ($contact as $item) echo View::render('lecturers/partials/contact-item',$item); ?></dl><?php endif; ?>
    </div>
    <?php if(empty($vm['preview'])): ?><div class="lecturer-navigation"><a class="lecturer-action-link" href="<?= e($p['href']) ?>" aria-label="<?= e('Danh sách đề tài — '.$p['fullName']) ?>">Danh sách đề tài <?= View::render('lecturers/partials/icon',['icon'=>'chevron','size'=>16]) ?></a></div><?php endif; ?>
</article>
