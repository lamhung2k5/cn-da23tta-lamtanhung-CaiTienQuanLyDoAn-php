<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/bootstrap.php';
$db=Database::getInstance()->getConnection();
$checks=[['nguoi_dung','bat_buoc_doi_mat_khau'],['dang_ky_de_tai','co_che_dang_ky'],['giang_vien','hien_thi_cong_khai']];
foreach($checks as [$table,$column]){
 $q=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$q->execute([$table,$column]);
 if(!$q->fetchColumn()){fwrite(STDERR,"Missing $table.$column\n");exit(1);}echo "OK $table.$column\n";
}
echo 'Modes: '.RegistrationPolicy::mode('co_so_nganh').' / '.RegistrationPolicy::mode('chuyen_nganh')."\n";
foreach(['nguoi_dung','de_tai','dang_ky_de_tai'] as $table)echo $table.': '.$db->query('SELECT COUNT(*) FROM '.$table)->fetchColumn()."\n";
