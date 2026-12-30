<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$id=$argv[1]??'';
if (!preg_match('/^[a-zA-Z0-9,-]{1,128}$/D',$id)) { throw new RuntimeException('Invalid session ID'); }
session_save_path(dirname(__DIR__,2).'/storage/baseline/account-ui-sessions');
session_id($id);session_start();
$_SESSION['login_time']=0;
session_write_close();
