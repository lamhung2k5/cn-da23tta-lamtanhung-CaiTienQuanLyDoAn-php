<?php
if(PHP_SAPI!=='cli')exit(1);
$db=new PDO('mysql:host=qldt-follow-unlimited-test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_follow_test'")->fetchColumn())throw new RuntimeException('Refuse overwrite');
$db->exec('CREATE DATABASE qldt_follow_test CHARACTER SET utf8mb4');$db->exec('USE qldt_follow_test');
$root=dirname(__DIR__,2);foreach(['schema.sql','seed.sql'] as $f)$db->exec(file_get_contents($root.'/database/'.$f));
foreach(glob($root.'/database/migrations/*.sql') as $f)$db->exec(file_get_contents($f));
for($i=7;$i<=16;$i++){$s=$db->prepare("INSERT INTO de_tai(id,ma_de_tai,ten_de_tai,tieu_de,mo_ta,giang_vien_id,he_dao_tao,so_luong_sv,trang_thai) VALUES (?,?,?,?,?,1,?,1,'da_duyet')");$s->execute([$i,'UNLIMITED_'.$i,'Topic '.$i,'Topic '.$i,'PRIVATE DESCRIPTION',$i%2?'co_so_nganh':'chuyen_nganh']);}
echo "Isolated fixture ready\n";
