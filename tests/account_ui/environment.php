<?php
require dirname(__DIR__,2).'/bootstrap.php';
if (getenv('ACCOUNT_UI_TEST_MODE')!=='1' || DB_NAME!=='qldt_account_ui_test' || (($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1' && getenv('DOCKER_TEST_MODE') !== '1')) { http_response_code(404);exit; }
echo DB_NAME;
