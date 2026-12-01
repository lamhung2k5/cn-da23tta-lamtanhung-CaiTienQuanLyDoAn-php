<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('LOCAL_DB_NAME=qldt_modes_test');
require dirname(__DIR__,2).'/bootstrap.php';
$operation=$argv[1];$actor=(int)$argv[2];$id=(int)$argv[3];
$_SESSION=['user_id'=>$actor,'vai_tro'=>$operation==='approve'?ROLE_GIANG_VIEN:ROLE_SINH_VIEN];
while (microtime(true)<(float)$argv[4]) { usleep(10000); }
$model=new DangKyDeTaiModel();
$result=$operation==='register' ? $model->dangKyDeTai($actor,$id) : ($operation==='approve' ? $model->duyetSinhVien($id,$actor) : $model->xoaDangKyAnToan($id,true,false,true));
echo json_encode($result,JSON_UNESCAPED_UNICODE);
