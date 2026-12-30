<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
Database::getInstance()->getConnection()->exec(file_get_contents(__DIR__ . '/migrations/005_co_che_dang_ky.sql'));
echo 'Migration 005 applied to ' . DB_NAME . PHP_EOL;
