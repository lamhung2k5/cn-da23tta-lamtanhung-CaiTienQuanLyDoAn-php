<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';$dir=securityStorageDirectory();echo json_encode(['auditDirectoryWritable'=>is_writable($dir),'auditFileWritable'=>!file_exists($dir.'/audit.log')||is_writable($dir.'/audit.log')]);
