<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';$db=Database::getInstance()->getConnection();$hashes=[];foreach(['nguoi_dung','giang_vien','sinh_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));echo json_encode($hashes);
