<?php
use App\Core\View;use App\ViewModels\StudentProfileViewModel as Profile;
$fields=[];
foreach(['ho_ten','email','ma_sinh_vien','lop','khoa_hoc','chuyen_nganh','so_dien_thoai'] as $key){
 if(!in_array($key,['ho_ten','email'],true)&&!$vm['person']['hasProfile'])continue;
 $readonly=in_array($key,['email','ma_sinh_vien'],true);
 $label=$key==='email'?'Email':($key==='ma_sinh_vien'?'Mã sinh viên':Profile::FIELDS[$key][0]);
 $value=$key==='email'?$vm['person']['email']:($key==='ma_sinh_vien'?$vm['person']['code']:$vm['values'][$key]);
 $fields[$key]=['label'=>$label,'value'=>$value,'readonly'=>$readonly,'max'=>$readonly?0:Profile::FIELDS[$key][1],'type'=>$key==='email'?'email':($key==='so_dien_thoai'?'tel':'text'),'required'=>$key==='ho_ten','autocomplete'=>$key==='ho_ten'?'name':($key==='so_dien_thoai'?'tel':''),'error'=>$vm['errors'][$key]??''];
}
echo View::render('partials/profile-fields',array_replace($vm,['profileFields'=>$fields]));
