<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';
Database::getInstance()->getConnection()->exec(file_get_contents(__DIR__ . '/migrations/004_bat_buoc_doi_mat_khau.sql'));
echo 'Migration 004 applied to ' . DB_NAME . PHP_EOL;
