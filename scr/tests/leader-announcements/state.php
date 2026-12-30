<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_NAME!=='qldt_leader_announcements_test'||DB_HOST!=='qldt-leader-announcements-db-test')throw new RuntimeException('Wrong test DB');$db=Database::getInstance()->getConnection();
switch($argv[1]??''){
case 'report':$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','lich_su_duyet_de_tai','thong_bao_do_an_content','thong_bao_do_an_notice','thong_bao_do_an_timeline'] as $t)$hashes[$t]=hash('sha256',json_encode($db->query('SELECT * FROM '.$t.' ORDER BY id')->fetchAll()));$rows=$db->query('SELECT * FROM thong_bao WHERE nguoi_nhan_id IS NOT NULL ORDER BY id')->fetchAll();echo json_encode(['hashes'=>$hashes,'privateHash'=>hash('sha256',json_encode($rows)),'privateId'=>$rows[0]['id']]);break;
case 'fail-write':$db->exec("CREATE TRIGGER announcement_test_fail BEFORE UPDATE ON thong_bao FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='announcement_test_failure'");break;
case 'restore-write':$db->exec('DROP TRIGGER IF EXISTS announcement_test_fail');break;
default:throw new RuntimeException('Unknown operation');}
