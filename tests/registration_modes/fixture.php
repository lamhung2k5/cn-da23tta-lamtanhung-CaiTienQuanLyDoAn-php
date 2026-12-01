<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('LOCAL_DB_NAME=qldt_modes_test');
require dirname(__DIR__,2).'/bootstrap.php';
if (DB_NAME !== 'qldt_modes_test') { throw new RuntimeException('Wrong test DB'); }
$db=Database::getInstance()->getConnection();
$db->exec('DELETE FROM dang_ky_de_tai');
$db->exec('UPDATE de_tai SET so_luong_da_dang_ky=0');
$settings=new CaiDatModel();
foreach (['csn','cn'] as $type) { $settings->setValue('dang_ky_'.$type.'_bat_dau','2000-01-01 00:00:00');$settings->setValue('dang_ky_'.$type.'_ket_thuc','2100-01-01 00:00:00'); }
foreach (['cho_phep_dang_ky'=>'1','dang_ky_csn_co_che'=>'direct','dang_ky_cn_co_che'=>'direct'] as $key=>$value) { $settings->setValue($key,$value); }
echo "Reset synthetic registration fixtures only.\n";
