<?php
require_once __DIR__.'/bootstrap.php';
requireLogin();
if((getCurrentUser()['vai_tro']??'')===ROLE_SINH_VIEN)(new \App\Controllers\StudentProfileController())->show(false);
else (new \App\Controllers\StaffProfileController())->show(false);
