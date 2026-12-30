<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_HOST!=='qldt-leader-export-db-test'||DB_NAME!=='qldt_leader_export_test')throw new RuntimeException('Wrong DB');$db=Database::getInstance()->getConnection();$op=$argv[1]??'';
if($op==='missing-plan'){file_put_contents(__DIR__.'/plan-before.json',json_encode($db->query("SELECT value,updated_at FROM cai_dat WHERE key_name='ngay_ke_hoach'")->fetch()));$db->exec("UPDATE cai_dat SET value='' WHERE key_name='ngay_ke_hoach'");exit;}
if($op==='restore-plan'){$row=json_decode(file_get_contents(__DIR__.'/plan-before.json'),true);$stmt=$db->prepare("UPDATE cai_dat SET value=?,updated_at=? WHERE key_name='ngay_ke_hoach'");$stmt->execute([$row['value'],$row['updated_at']]);exit;}
if($op==='fail-read'){$db->exec('RENAME TABLE de_tai TO export_unavailable');exit;}
if($op==='restore-read'){$db->exec('RENAME TABLE export_unavailable TO de_tai');exit;}
foreach(json_decode(file_get_contents(__DIR__.'/protected-db.json'),true) as $table=>$hash)if(hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()))!==$hash)throw new RuntimeException('Protected DB changed '.$table);echo '{"protected":true}';
