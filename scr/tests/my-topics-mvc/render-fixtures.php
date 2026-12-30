<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$_SERVER['HTTP_HOST']='127.0.0.1:8082';require dirname(__DIR__,2).'/bootstrap.php';
use App\Core\View;use App\ViewModels\StudentPortalViewModel as VM;
$_SESSION=['user_id'=>0x7ffffffe,'vai_tro'=>'sinh_vien','ho_ten'=>'Sinh viên kiểm thử','email'=>'fixture@example.test'];
foreach(['states','empty','long'] as $scenario){
 $vm=['title'=>'Isolated View test','page'=>'my-topics','workspace'=>true,'article'=>true,'listing'=>false,'links'=>[],'savedCount'=>0,'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'registrations'=>[],'success'=>null,'error'=>null,'notificationCount'=>0];
 if($scenario!=='empty')foreach(['cho_duyet','da_duyet','tu_choi'] as $i=>$status){$row=['id'=>7001+$i,'registration_id'=>0,'registration_status'=>$status,'registration_reason'=>$status==='tu_choi'?"Phạm vi cần điều chỉnh.\nTrao đổi thêm với giảng viên.":'','tieu_de'=>'Đề tài kiểm thử trạng thái '.$status,'he_dao_tao'=>$i===1?'chuyen_nganh':'co_so_nganh','ten_giang_vien'=>'Giảng viên kiểm thử','mo_ta'=>'Nội dung kiểm thử Drawer.','cong_nghe'=>'PHP, MySQL','con_lai'=>0,'so_luong_sv'=>1,'ngay_dang_ky'=>'2026-12-13 08:00:00'];if($scenario==='long'){$row['tieu_de']=str_repeat($row['tieu_de'].' ',7);$row['ten_giang_vien']=str_repeat('Giảng viên có họ tên dài ',6);$row['registration_reason']=str_repeat($row['registration_reason'].' ',20);} $t=VM::registration($row);$vm['registrations'][]=$t;$vm['documents'][$t['id']]=$t;}
 $vm['content']=View::render('students/my-topics',$vm);$html=View::render('layouts/student',$vm);if(!is_dir(__DIR__.'/rendered'))mkdir(__DIR__.'/rendered');file_put_contents(__DIR__.'/rendered/'.$scenario.'.html',$html);
}
echo "3 isolated PHP View fixtures rendered; no DB rows written.\n";
