<?php
if(PHP_SAPI!=='cli')exit(1);
$db=new PDO('mysql:host=qldt-profile-db-test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_profile_test'")->fetchColumn())throw new RuntimeException('Refuse overwrite');
$db->exec('CREATE DATABASE qldt_profile_test CHARACTER SET utf8mb4');$db->exec('USE qldt_profile_test');$root=dirname(__DIR__,2);
foreach(['schema.sql','seed.sql'] as $f)$db->exec(file_get_contents($root.'/database/'.$f));foreach(glob($root.'/database/migrations/*.sql') as $f)$db->exec(file_get_contents($f));
$protected=[];foreach(['de_tai','dang_ky_de_tai','de_tai_quan_tam','cai_dat'] as $table)$protected[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)));
file_put_contents(__DIR__.'/protected-db.json',json_encode($protected));echo "Isolated profile fixture ready\n";
