<?php
if(PHP_SAPI!=='cli'||getenv('MVC_TEST_MODE')!=='1'||getenv('DB_NAME')!=='qldt_mvc_test')exit(1);
require dirname(__DIR__,2).'/bootstrap.php';
$db=Database::getInstance()->getConnection();
if($db->query('SELECT DATABASE()')->fetchColumn()!=='qldt_mvc_test')throw new RuntimeException('Wrong DB');
if(($argv[1]??'')==='news'){
 $count=max(0,min(13,(int)($argv[2]??0)));
 $db->exec("UPDATE thong_bao SET trang_thai='khoa' WHERE nguoi_nhan_id IS NULL");
 $ids=$db->query("SELECT id FROM thong_bao WHERE nguoi_nhan_id IS NULL AND tieu_de NOT LIKE '%MUST_NOT_LEAK%' ORDER BY id DESC LIMIT $count")->fetchAll(PDO::FETCH_COLUMN);
 if($ids)$db->exec("UPDATE thong_bao SET trang_thai='mo' WHERE id IN (".implode(',',array_map('intval',$ids)).")");
 echo "News count $count\n";
}elseif(($argv[1]??'')==='password'){
 $flag=($argv[2]??'1')==='0'?0:1;
 $db->exec('UPDATE nguoi_dung SET bat_buoc_doi_mat_khau='.$flag.' WHERE id=1');echo "Synthetic password flag set\n";
}else exit(1);
