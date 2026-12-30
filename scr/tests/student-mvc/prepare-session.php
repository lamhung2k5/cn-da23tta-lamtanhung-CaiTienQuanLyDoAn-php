<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/bootstrap.php';
$db=Database::getInstance()->getConnection();
$user=$db->query("SELECT nd.*,vt.ma_vai_tro,sv.id AS student_id FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id JOIN sinh_vien sv ON sv.nguoi_dung_id=nd.id WHERE vt.ma_vai_tro='sinh_vien' AND nd.trang_thai='active' AND nd.bat_buoc_doi_mat_khau=0 ORDER BY (SELECT COUNT(*) FROM dang_ky_de_tai d WHERE d.sinh_vien_id=sv.id) DESC,nd.id LIMIT 1")->fetch();
if(!$user){fwrite(STDERR,"No existing eligible student for read-only review.\n");exit(1);}
$_SESSION=['user_id'=>$user['id'],'vai_tro'=>$user['ma_vai_tro'],'vai_tro_id'=>$user['vai_tro_id'],'profile_id'=>$user['student_id'],'ho_ten'=>$user['ho_ten'],'email'=>$user['email'],'login_time'=>time(),'auth_fingerprint'=>accountSessionFingerprint($user),'bat_buoc_doi_mat_khau'=>false];
echo json_encode(['name'=>session_name(),'value'=>session_id()]);session_write_close();
