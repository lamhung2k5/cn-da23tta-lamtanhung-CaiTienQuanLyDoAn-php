<?php
use App\Core\View;
use App\ViewModels\LecturerDirectoryViewModel as Lecturer;
$p=$vm['lecturer']; $academic=[];$contact=[];
foreach ([['Học hàm/học vị','academicDegree','degree'],['Chức vụ','publicRole','role']] as [$label,$key,$icon]) {
    if (Lecturer::present($p[$key])) $academic[]=['label'=>$label,'value'=>$p[$key],'icon'=>$icon];
}
foreach ([['Email','email','mail'],['Điện thoại','phone','phone'],['Số nội bộ','extension','extension']] as [$label,$key,$icon]) {
    if (Lecturer::present($p[$key])) $contact[]=['label'=>$label,'value'=>$p[$key],'kind'=>$key,'icon'=>$icon];
}
$phones=array_filter([$p['phone'],$p['extension']],[Lecturer::class,'present']);
$long=count(array_filter($phones,static fn($v)=>mb_strlen($v)>18))>0;
?>
<aside class="lecturer-overview" aria-label="Thông tin giảng viên">
<?= View::render('lecturers/partials/identity',$vm) ?>
<?php if ($academic||Lecturer::present($p['unit'])): ?><dl class="lecturer-academic profile-academic profile-group<?= count($academic)===1?' one-academic':'' ?>">
<?php foreach ($academic as $item) echo View::render('lecturers/partials/academic-item',$item); ?>
<?php if (Lecturer::present($p['unit'])): ?><div class="profile-unit"><?= View::render('lecturers/partials/academic-item',['label'=>'Khoa / đơn vị','value'=>$p['unit'],'icon'=>'role']) ?></div><?php endif; ?></dl><?php endif; ?>
<?php if ($contact): ?><dl class="lecturer-contact profile-contact profile-group<?= count($phones)===1?' one-phone':'' ?><?= $long?' is-long':'' ?>"><?php foreach ($contact as $item) echo View::render('lecturers/partials/contact-item',$item); ?></dl><?php endif; ?>
<?php if (Lecturer::present($p['expertise'])): ?><section class="profile-expertise profile-group"><h3>Chuyên môn</h3><div class="profile-expertise-text"><?= e($p['expertise']) ?></div></section><?php endif; ?>
</aside>
