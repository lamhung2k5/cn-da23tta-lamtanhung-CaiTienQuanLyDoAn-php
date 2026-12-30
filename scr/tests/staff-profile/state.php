<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_NAME!=='qldt_staff_profile_test'||DB_HOST!=='qldt-staff-profile-db-test')throw new RuntimeException('Wrong DB');$db=Database::getInstance()->getConnection();$tables=['nguoi_dung','giang_vien','lanh_dao'];
switch($argv[1]??''){
case 'snapshot':if(is_file(__DIR__.'/snapshot.json'))throw new RuntimeException('Refuse overwrite');$all=[];foreach($tables as $t)$all[$t]=$db->query('SELECT * FROM '.$t.' ORDER BY id')->fetchAll();file_put_contents(__DIR__.'/snapshot.json',json_encode($all));break;
case 'restore':$data=json_decode(file_get_contents(__DIR__.'/snapshot.json'),true,512,JSON_THROW_ON_ERROR);$db->exec('DROP TRIGGER IF EXISTS staff_profile_fail');foreach($data as $t=>$rows){if(!in_array($t,$tables,true))throw new RuntimeException('Wrong table');foreach($rows as $row){$id=$row['id'];unset($row['id']);$st=$db->prepare('UPDATE '.$t.' SET '.implode(',',array_map(static fn($k)=>'`'.$k.'`=?',array_keys($row))).' WHERE id=?');$st->execute([...array_values($row),$id]);}}break;
case 'report':$hashes=[];foreach(['nguoi_dung','giang_vien','lanh_dao','sinh_vien','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai','thong_bao_do_an_content','thong_bao_do_an_notice','thong_bao_do_an_timeline'] as $t)$hashes[$t]=hash('sha256',json_encode($db->query('SELECT * FROM '.$t.' ORDER BY id')->fetchAll()));echo json_encode($hashes);break;
case 'fail-write':$db->exec("CREATE TRIGGER staff_profile_fail BEFORE UPDATE ON giang_vien FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='staff_profile_failure'");break;
case 'restore-write':$db->exec('DROP TRIGGER IF EXISTS staff_profile_fail');break;
default:throw new RuntimeException('Unknown operation');}
