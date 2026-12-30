<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_HOST!=='qldt-leader-assignment-db-test'||DB_NAME!=='qldt_leader_assignment_test')throw new RuntimeException('Wrong DB');$db=Database::getInstance()->getConnection();$op=$argv[1]??'';
if($op==='fail-read'){$db->exec('RENAME TABLE de_tai TO assignment_unavailable');exit;}
if($op==='restore-read'){$db->exec('RENAME TABLE assignment_unavailable TO de_tai');exit;}
if($op==='fail-write'){$db->exec("CREATE TRIGGER assignment_failure BEFORE UPDATE ON dang_ky_de_tai FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Assignment test failure'");exit;}
if($op==='restore-write'){$db->exec('DROP TRIGGER assignment_failure');exit;}
if($op==='check'){foreach(json_decode(file_get_contents(__DIR__.'/protected-db.json'),true) as $table=>$hash)if(hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()))!==$hash)throw new RuntimeException('Protected DB changed '.$table);echo '{"protected":true}';exit;}
$row=$db->query('SELECT * FROM dang_ky_de_tai WHERE de_tai_id=30')->fetch();echo json_encode(['id'=>$row['id'],'version'=>App\ViewModels\LeaderAssignmentViewModel::revision($row),'teacher'=>$row['giang_vien_cham_id'],'date'=>$row['ngay_phan_cong_cham']]);
