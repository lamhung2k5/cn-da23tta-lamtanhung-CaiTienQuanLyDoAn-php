<?php
if(!defined('ROOT_PATH')){http_response_code(404);exit;}
(new \App\Controllers\AccountImportController())->show($importRole);
