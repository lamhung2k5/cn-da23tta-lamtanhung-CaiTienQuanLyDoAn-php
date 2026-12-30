<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=dirname(__DIR__,2);
$db=new PDO('mysql:host=test-db;port=3306;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_account_ui_test'")->fetchColumn()) { throw new RuntimeException('Test DB exists; refusing overwrite.'); }
$db->exec('CREATE DATABASE qldt_account_ui_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->exec('USE qldt_account_ui_test');
foreach (['schema.sql','seed.sql'] as $file) { $db->exec(file_get_contents($root.'/database/'.$file)); }
echo "Synthetic account UI database prepared.\n";
