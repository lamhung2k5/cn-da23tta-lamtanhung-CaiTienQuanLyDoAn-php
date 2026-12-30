<?php
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap.php';$db=Database::getInstance()->getConnection();$sessions=[];
foreach(['sinh_vien','giang_vien','lanh_dao'] as $role){
 $s=$db->prepare("SELECT nd.*,vt.ma_vai_tro FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE vt.ma_vai_tro=? AND nd.trang_thai='active' AND nd.bat_buoc_doi_mat_khau=0 ORDER BY nd.id LIMIT 1");$s->execute([$role]);$user=$s->fetch();if(!$user)throw new RuntimeException('No eligible '.$role);
 if(session_status()!==PHP_SESSION_ACTIVE){session_id('');session_start();}session_regenerate_id(true);
 $_SESSION=['user_id'=>$user['id'],'vai_tro'=>$role,'vai_tro_id'=>$user['vai_tro_id'],'ho_ten'=>$user['ho_ten'],'email'=>$user['email'],'login_time'=>time(),'auth_fingerprint'=>accountSessionFingerprint($user),'bat_buoc_doi_mat_khau'=>false];
 $sessions[$role]=['name'=>session_name(),'value'=>session_id()];session_write_close();
}
echo json_encode($sessions);
