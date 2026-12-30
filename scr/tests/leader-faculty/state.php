<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_HOST!=='qldt-leader-faculty-db-test'||DB_NAME!=='qldt_leader_faculty_test')throw new RuntimeException('Wrong DB');$db=Database::getInstance()->getConnection();$op=$argv[1]??'check';
if($op==='restore'){$db->beginTransaction();try{foreach(['nguoi_dung','giang_vien'] as $table)foreach(json_decode(file_get_contents(__DIR__.'/'.$table.'-before.json'),true) as $row){$id=$row['id'];unset($row['id']);$s=$db->prepare('UPDATE '.$table.' SET '.implode(',',array_map(fn($k)=>'`'.$k.'`=?',array_keys($row))).' WHERE id=?');$s->execute([...array_values($row),$id]);}$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}exit;}
if($op==='fail-write'){$db->exec("CREATE TRIGGER faculty_update_failure BEFORE UPDATE ON giang_vien FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty test failure'");exit;}
if($op==='restore-write'){$db->exec('DROP TRIGGER faculty_update_failure');exit;}
if($op==='fail-read'){$db->exec('RENAME TABLE giang_vien TO faculty_unavailable');exit;}
if($op==='restore-read'){$db->exec('RENAME TABLE faculty_unavailable TO giang_vien');exit;}
foreach(json_decode(file_get_contents(__DIR__.'/protected-db.json'),true) as $table=>$hash)if(hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()))!==$hash)throw new RuntimeException('Protected DB changed '.$table);echo '{"protected":true}';
