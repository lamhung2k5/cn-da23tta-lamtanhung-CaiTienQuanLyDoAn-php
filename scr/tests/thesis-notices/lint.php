<?php
if(PHP_SAPI!=='cli')exit(1);
$count=0;$failures=[];$root=dirname(__DIR__,2);foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app')) as $file){if($file->getExtension()!=='php')continue;$output=[];exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file->getPathname()).' 2>&1',$output,$code);$count++;if($code)$failures[]=$output;}
echo json_encode(['passed'=>!$failures,'files'=>$count,'failures'=>$failures],JSON_PRETTY_PRINT);exit($failures?1:0);
