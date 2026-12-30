<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_HOST!=='qldt-notice-db-test'||DB_NAME!=='qldt_notice_test')throw new RuntimeException('Wrong isolated DB');$db=Database::getInstance()->getConnection();$op=$argv[1]??'state';
if($op==='fail'){$db->exec('RENAME TABLE thong_bao TO thong_bao_unavailable');echo 'Isolated failure enabled';exit;}
if($op==='unfail'){$db->exec('RENAME TABLE thong_bao_unavailable TO thong_bao');echo 'Isolated failure removed';exit;}
if($op==='reset')$db->exec('UPDATE thong_bao SET da_doc=IF(id>20,1,0) WHERE nguoi_nhan_id=2');
if($op==='state'||$op==='reset'){
 $hashes=json_decode(file_get_contents(__DIR__.'/protected-db.json'),true);foreach($hashes as $table=>$hash){if($table==='notices')continue;if(hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()))!==$hash)throw new RuntimeException('Protected table changed');}
 $rows=$db->query('SELECT * FROM thong_bao ORDER BY id')->fetchAll();foreach($rows as &$row)if((int)$row['nguoi_nhan_id']===2)unset($row['da_doc']);unset($row);if(hash('sha256',json_encode($rows))!==$hashes['notices'])throw new RuntimeException('Foreign/public/content changed');
 echo json_encode(['unread'=>(int)$db->query('SELECT COUNT(*) FROM thong_bao WHERE nguoi_nhan_id=2 AND da_doc=0')->fetchColumn(),'protected'=>true]);
}else throw new RuntimeException('Invalid operation');
