<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';
if(DB_NAME!=='qldt_menu_links_test'||DB_HOST!=='qldt-menu-links-db-test'||trim(@file_get_contents(ROOT_PATH.'/config/.menu-links-fixture')?:'')!=='qldt-menu-links-test')throw new RuntimeException('Wrong test environment');
$path=ROOT_PATH.'/config/links_config.json';$backup='/tmp/qldt-menu-links-fixture.json';
switch($argv[1]??''){
case 'init':if(is_file($backup))throw new RuntimeException('Refuse overwrite');$raw=json_encode(['ket_qua_thi'=>'https://example.test/results','bieu_mau_sinh_vien'=>'https://example.test/student','bieu_mau_giang_vien'=>'https://example.test/teacher']);file_put_contents($path,$raw);file_put_contents($backup,$raw);break;
case 'restore':if(!is_file($backup))throw new RuntimeException('No snapshot');file_put_contents($path,file_get_contents($backup));break;
case 'fail-read':file_put_contents($path,'{invalid');break;
case 'fail-write':if(is_file($path.'.lock'))unlink($path.'.lock');mkdir($path.'.lock');break;
case 'restore-write':if(is_dir($path.'.lock'))rmdir($path.'.lock');break;
case 'report':$db=Database::getInstance()->getConnection();$out=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai','thong_bao_do_an_content','thong_bao_do_an_notice','thong_bao_do_an_timeline'] as $t)$out[$t]=hash('sha256',json_encode($db->query('SELECT * FROM '.$t.' ORDER BY id')->fetchAll()));echo json_encode($out);break;
default:throw new RuntimeException('Unknown operation');}
