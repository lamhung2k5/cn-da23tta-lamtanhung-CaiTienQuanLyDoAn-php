<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';
$db=Database::getInstance()->getConnection();$profiles=$db->query('SELECT sv.id AS student_id,nd.id,nd.ho_ten,nd.email FROM sinh_vien sv JOIN nguoi_dung nd ON nd.id=sv.nguoi_dung_id ORDER BY sv.id LIMIT 20')->fetchAll();
$results=[];$check=static function($ok,$label)use(&$results){$results[]=['passed'=>(bool)$ok,'label'=>$label];};$service=new App\Services\StudentPortalService();
foreach($profiles as $i=>$u){$old=(new SinhVienModel())->getDeTaiDaDangKy($u['student_id']);$new=$service->data($u,'my-topics',['sinh_vien_id'=>999999,'id'=>999999]);$a=[];$b=[];
 foreach($old as $t)$a[(int)$t['id']]=[(int)$t['de_tai_id'],(string)$t['tieu_de'],(string)$t['ten_giang_vien'],(string)$t['he_dao_tao'],(string)$t['trang_thai'],(string)($t['ly_do_tu_choi']??''),App\ViewModels\StudentPortalViewModel::date($t['ngay_dang_ky'])];
 foreach($new['registrations'] as $t)$b[$t['registrationId']]=[$t['id'],$t['title'],$t['lecturer'],$t['category'],$t['status'],$t['reason'],$t['date']];ksort($a);ksort($b);
 $check($a===$b,'Original query parity, profile '.($i+1));$check(count($new['registrations'])===count($old),'No dropped or extra registration, profile '.($i+1));$check($new['schedules']===[],'No schedule dependency, profile '.($i+1));
}
$check(count($profiles)>0,'Existing DB profiles reviewed');$passed=!array_filter($results,static fn($r)=>!$r['passed']);file_put_contents(__DIR__.'/parity-results.json',json_encode(['passed'=>$passed,'checks'=>count($results),'profiles'=>count($profiles),'method'=>'Read-only source query parity; no database writes','results'=>$results],JSON_PRETTY_PRINT));echo json_encode(['passed'=>$passed,'checks'=>count($results),'failures'=>array_values(array_filter($results,static fn($r)=>!$r['passed']))]),PHP_EOL;exit($passed?0:1);
