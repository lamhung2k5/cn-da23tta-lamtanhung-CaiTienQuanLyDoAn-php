<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';
if(DB_NAME!=='qldt_leader_announcements_test'||DB_HOST!=='qldt-leader-announcements-db-test')throw new RuntimeException('Wrong test DB');
use App\Services\LeaderAnnouncementService as Service;use App\ViewModels\LeaderAnnouncementViewModel as UI;
$_SESSION=['user_id'=>5,'vai_tro'=>ROLE_LANH_DAO];$service=new Service();$db=Database::getInstance()->getConnection();$checks=0;
$check=static function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$original=$db->query('SELECT * FROM thong_bao ORDER BY id')->fetchAll();$protected=static function()use($db){$out=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','lich_su_duyet_de_tai','thong_bao_do_an_content','thong_bao_do_an_notice','thong_bao_do_an_timeline'] as $t)$out[$t]=hash('sha256',json_encode($db->query('SELECT * FROM '.$t.' ORDER BY id')->fetchAll()));return $out;};$before=$protected();
try {
    $data=$service->data([]);$check($data['total']===45&&count($data['rows'])===20,'SQL page20');$check(count($service->data(['page'=>999])['rows'])===5,'page clamp');
    $public=array_values(array_filter($original,static fn($r)=>$r['nguoi_nhan_id']===null));
    foreach(UI::STATES as $state=>$label){$expected=$state===''?count($public):count(array_filter($public,static fn($r)=>ThongBaoPolicy::state($r)===$state));$check($service->data(['state'=>$state])['total']===$expected,'policy parity '.$state);}
    $check($service->data(['search'=>'Public announcement 45'])['total']===1,'search');$check($service->data(['search'=>'PRIVATE'])['total']===0,'private never listed');
    $private=(int)$db->query('SELECT id FROM thong_bao WHERE nguoi_nhan_id=1 LIMIT 1')->fetchColumn();
    try{$service->target($private);throw new RuntimeException('private readable');}catch(App\Services\TopicManagementException $e){$check($e->status===404,'private form blocked');}
    $input=['action'=>'add','tieu_de'=>'Model new announcement','noi_dung'=>'Model content','loai'=>'warning','trang_thai'=>'khoa','ngay_bat_dau'=>'','ngay_ket_thuc'=>''];
    foreach([['tieu_de'=>''],['tieu_de'=>str_repeat('a',256)],['noi_dung'=>''],['loai'=>'bad'],['trang_thai'=>'bad'],['ngay_bat_dau'=>'2026-02-29'],['ngay_bat_dau'=>'2026-12-20','ngay_ket_thuc'=>'2026-12-19']] as $bad){try{$service->validate(array_replace($input,$bad));throw new RuntimeException('validation accepted');}catch(App\Services\TopicManagementException $e){$check($e->status===422,'validation');}}
    $check(mb_strlen($service->validate(array_replace($input,['tieu_de'=>str_repeat('a',255)]))['tieu_de'])===255,'255 accepted');
    $service->save($input);$id=(int)$db->query('SELECT MAX(id) FROM thong_bao')->fetchColumn();$row=$service->target($id);$check($row['nguoi_nhan_id']===null&&$row['trang_thai']==='khoa','create public hidden');
    $update=array_replace($input,['action'=>'update','id'=>$id,'version'=>UI::revision($row),'tieu_de'=>'Updated model announcement','trang_thai'=>'mo','nguoi_nhan_id'=>1,'da_doc'=>1]);$service->save($update);$row=$service->target($id);$check($row['nguoi_nhan_id']===null&&(int)$row['da_doc']===0&&$row['tieu_de']==='Updated model announcement','whitelist update');
    try{$service->save($update);throw new RuntimeException('stale accepted');}catch(App\Services\TopicManagementException $e){$check($e->status===409,'stale rejected');}
    $db->exec("CREATE TRIGGER announcement_test_fail BEFORE UPDATE ON thong_bao FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='announcement_test_failure'");
    try{try{$service->save(array_replace($update,['version'=>UI::revision($row),'tieu_de'=>'Fault write']));throw new RuntimeException('fault ignored');}catch(PDOException){$check($service->target($id)===$row,'write rollback');}}finally{$db->exec('DROP TRIGGER IF EXISTS announcement_test_fail');}
    $service->save(['action'=>'toggle_status','id'=>$id,'version'=>UI::revision($row)]);$check($service->target($id)['trang_thai']==='khoa','toggle');
    $service->save(['action'=>'delete','id'=>$id,'version'=>UI::revision($service->target($id))]);try{$service->target($id);throw new RuntimeException('delete failed');}catch(App\Services\TopicManagementException $e){$check($e->status===404,'delete');}
    foreach(['update','delete','toggle_status'] as $action){try{$service->save(array_replace($input,['action'=>$action,'id'=>$private,'version'=>'forged']));throw new RuntimeException('private changed');}catch(App\Services\TopicManagementException $e){$check($e->status===404,'private write blocked');}}
    $check($before===$protected(),'11 other tables unchanged');$check($db->query('SELECT * FROM thong_bao WHERE id='.$private)->fetch()===array_values(array_filter($original,static fn($r)=>(int)$r['id']===$private))[0],'private row unchanged');
    echo json_encode(['passed'=>true,'checks'=>$checks],JSON_PRETTY_PRINT);
}finally{$db->exec('DROP TRIGGER IF EXISTS announcement_test_fail');$db->exec('DELETE FROM thong_bao');foreach($original as $row){$st=$db->prepare('INSERT INTO thong_bao (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',array_fill(0,count($row),'?')).')');$st->execute(array_values($row));}}
