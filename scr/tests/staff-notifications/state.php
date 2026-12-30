<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_NAME!=='qldt_staff_notifications_test'||DB_HOST!=='qldt-staff-notifications-db-test')throw new RuntimeException('Wrong test DB');$db=Database::getInstance()->getConnection();
switch($argv[1]??''){
case 'reset':$db->exec('DROP TRIGGER IF EXISTS personal_notice_fail');$db->exec('UPDATE thong_bao SET da_doc=CASE WHEN id BETWEEN 101 AND 120 OR id BETWEEN 201 AND 220 OR id BETWEEN 301 AND 320 OR id=999 THEN 0 ELSE 1 END');break;
case 'report':$out=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai','thong_bao_do_an_content','thong_bao_do_an_notice','thong_bao_do_an_timeline'] as $t)$out[$t]=hash('sha256',json_encode($db->query('SELECT * FROM '.$t.' ORDER BY id')->fetchAll()));echo json_encode($out);break;
case 'flags':echo json_encode($db->query('SELECT id,nguoi_nhan_id,da_doc FROM thong_bao ORDER BY id')->fetchAll());break;
case 'fail-write':$db->exec("CREATE TRIGGER personal_notice_fail BEFORE UPDATE ON thong_bao FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='notice_write_failure'");break;
case 'restore-write':$db->exec('DROP TRIGGER IF EXISTS personal_notice_fail');break;
case 'fail-read':$db->exec('RENAME TABLE thong_bao TO thong_bao_notice_off');break;
case 'restore-read':$db->exec('RENAME TABLE thong_bao_notice_off TO thong_bao');break;
default:throw new RuntimeException('Unknown operation');}
