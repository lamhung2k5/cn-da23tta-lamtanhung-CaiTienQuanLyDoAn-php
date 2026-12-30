<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_HOST!=='qldt-lecturer-db-test'||DB_NAME!=='qldt_lecturer_test')throw new RuntimeException('Wrong test DB');$db=Database::getInstance()->getConnection();
foreach(json_decode(file_get_contents(__DIR__.'/protected-db.json'),true) as $table=>$hash)if(hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()))!==$hash)throw new RuntimeException('Protected table changed '.$table);
$op=$argv[1]??'state';
if($op==='fail'){$db->exec('RENAME TABLE de_tai TO de_tai_unavailable');echo 'Isolated failure ready';exit;}
if($op==='unfail'){$db->exec('RENAME TABLE de_tai_unavailable TO de_tai');echo 'Isolated failure removed';exit;}
$rows=[];foreach($db->query('SELECT id,trang_thai,ly_do_tu_choi FROM dang_ky_de_tai ORDER BY id') as $row)$rows[$row['id']]=['status'=>$row['trang_thai'],'reason'=>$row['ly_do_tu_choi']];
$counters=(int)$db->query("SELECT COUNT(*) FROM de_tai dt WHERE dt.so_luong_da_dang_ky<>(SELECT COUNT(*) FROM dang_ky_de_tai d WHERE d.de_tai_id=dt.id AND d.trang_thai='da_duyet')")->fetchColumn();
echo json_encode(['registrations'=>$rows,'counterMismatches'=>$counters,'protected'=>true]);
