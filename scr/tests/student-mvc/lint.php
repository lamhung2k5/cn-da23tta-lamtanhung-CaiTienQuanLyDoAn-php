<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=dirname(__DIR__,2);$failures=[];$count=0;
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app')) as $file){if($file->getExtension()!=='php')continue;$count++;$output=[];$code=0;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file->getPathname()).' 2>&1',$output,$code);if($code)$failures[]=['file'=>substr($file->getPathname(),strlen($root)+1),'error'=>implode("\n",$output)];}
foreach(['sinh_vien/dashboard.php','sinh_vien/danh_sach_de_tai.php'] as $file){$count++;$out=[];$code=0;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($root.'/'.$file).' 2>&1',$out,$code);if($code)$failures[]=['file'=>$file,'error'=>implode("\n",$out)];}
echo json_encode(['passed'=>!$failures,'checks'=>$count,'failures'=>$failures]),PHP_EOL;exit($failures?1:0);
