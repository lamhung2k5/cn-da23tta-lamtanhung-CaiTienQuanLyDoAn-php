<?php
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap.php';$db=Database::getInstance()->getConnection();
$settings=fn()=>$db->query("SELECT * FROM cai_dat WHERE key_name<>'gioi_han_de_tai_quan_tam' ORDER BY key_name")->fetchAll();
$saved=fn()=>$db->query('SELECT * FROM de_tai_quan_tam ORDER BY id')->fetchAll();
$beforeSettings=$settings();$beforeSaved=$saved();$old=$db->query("SELECT * FROM cai_dat WHERE key_name='gioi_han_de_tai_quan_tam'")->fetchAll();
$backup=__DIR__.'/removed-setting-backup.json';if(!file_exists($backup))file_put_contents($backup,json_encode($old,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$db->exec(file_get_contents(dirname(__DIR__,2).'/database/migrations/006_remove_followed_limit.sql'));
if($beforeSettings!==$settings()||$beforeSaved!==$saved())throw new RuntimeException('Unrelated data changed');
if($db->query("SELECT COUNT(*) FROM cai_dat WHERE key_name='gioi_han_de_tai_quan_tam'")->fetchColumn())throw new RuntimeException('Key still present');
echo json_encode(['passed'=>true,'otherSettingsPreserved'=>count($beforeSettings),'savedRowsPreserved'=>count($beforeSaved),'obsoleteKeyAbsent'=>true]);
