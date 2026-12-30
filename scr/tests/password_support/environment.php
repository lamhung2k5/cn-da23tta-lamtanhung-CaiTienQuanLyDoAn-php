<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
if (getenv('PASSWORD_SUPPORT_TEST_MODE') !== '1' || DB_NAME !== 'qldt_password_test' || (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true) && getenv('DOCKER_TEST_MODE') !== '1')) { http_response_code(404); exit; }
echo DB_NAME;
