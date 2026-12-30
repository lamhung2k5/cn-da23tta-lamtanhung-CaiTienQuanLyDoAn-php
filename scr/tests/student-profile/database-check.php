<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';
if(DB_NAME!=='qldt_profile_test'||DB_HOST!=='qldt-profile-db-test')throw new RuntimeException('Wrong test DB');$db=Database::getInstance()->getConnection();
$id=(int)$db->query("SELECT nd.id FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id JOIN sinh_vien sv ON sv.nguoi_dung_id=nd.id WHERE vt.ma_vai_tro='sinh_vien' AND nd.trang_thai='active' AND nd.bat_buoc_doi_mat_khau=0 ORDER BY (SELECT COUNT(*) FROM dang_ky_de_tai d WHERE d.sinh_vien_id=sv.id) DESC,nd.id LIMIT 1")->fetchColumn();
$state=function()use($db,$id){$result=[];foreach(['nguoi_dung','sinh_vien'] as $table){$rows=$db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll();foreach($rows as &$row){if($table==='nguoi_dung'&&(int)$row['id']===$id)unset($row['ho_ten'],$row['updated_at']);if($table==='sinh_vien'&&(int)$row['nguoi_dung_id']===$id)foreach(['lop','khoa_hoc','chuyen_nganh','so_dien_thoai'] as $key)unset($row[$key]);}unset($row);$result[$table]=hash('sha256',json_encode($rows));}return $result;};
$op=$argv[1]??'';
if($op==='snapshot'){file_put_contents(__DIR__.'/protected-identity.json',json_encode($state()));echo 'Snapshot ready';}
elseif($op==='fail'){$db->exec("CREATE TRIGGER profile_test_failure BEFORE UPDATE ON sinh_vien FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Isolated profile failure'");echo 'Failure trigger ready';}
elseif($op==='unfail'){$db->exec('DROP TRIGGER profile_test_failure');echo 'Failure trigger removed';}
elseif($op==='verify'){
 if($state()!==json_decode(file_get_contents(__DIR__.'/protected-identity.json'),true))throw new RuntimeException('Protected identity fields changed');
 $name=$db->query('SELECT ho_ten FROM nguoi_dung WHERE id='.$id)->fetchColumn();if($name!=='Student Profile Review')throw new RuntimeException('Unexpected name or failed rollback');
 $row=$db->query('SELECT * FROM sinh_vien WHERE nguoi_dung_id='.$id)->fetch();foreach(['lop'=>'TEST-CLASS','khoa_hoc'=>'2026','chuyen_nganh'=>'Software','so_dien_thoai'=>'0901234567'] as $key=>$value)if($row[$key]!==$value)throw new RuntimeException('Student field failed '.$key);
 foreach(json_decode(file_get_contents(__DIR__.'/protected-db.json'),true) as $table=>$hash)if(hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()))!==$hash)throw new RuntimeException('Business data changed');
 echo json_encode(['passed'=>true,'protectedIdentity'=>true,'protectedBusinessData'=>true,'savedFields'=>5]);
}else throw new RuntimeException('Unknown operation');
