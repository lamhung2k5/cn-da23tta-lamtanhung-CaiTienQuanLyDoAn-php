<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_NAME!=='qldt_menu_links_test'||DB_HOST!=='qldt-menu-links-db-test')throw new RuntimeException('Wrong DB');
$path=$argv[1]??'';$dir=realpath(dirname($path));if(!$dir||!str_starts_with($dir,'/tmp/qldt-menu-links-model-')||basename($path)!=='links.json')throw new RuntimeException('Wrong test path');
try{(new App\Models\MenuLinksModel($path))->save(['ket_qua_thi'=>'https://example.test/'.($argv[3]??'child'),'bieu_mau_sinh_vien'=>'','bieu_mau_giang_vien'=>''],$argv[2]??'',true);echo 'saved';}catch(App\Services\TopicManagementException $e){echo $e->status;}
