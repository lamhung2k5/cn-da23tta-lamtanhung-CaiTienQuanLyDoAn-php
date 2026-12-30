<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_NAME!=='qldt_student_detail_test'||DB_HOST!=='qldt-student-detail-db-test')throw new RuntimeException('Wrong DB');$db=Database::getInstance()->getConnection();
if(($argv[1]??'')==='fail-read')$db->exec('RENAME TABLE de_tai TO de_tai_detail_off');elseif(($argv[1]??'')==='restore-read')$db->exec('RENAME TABLE de_tai_detail_off TO de_tai');else throw new RuntimeException('Unknown operation');
