<?php
if(PHP_SAPI!=='cli')exit(1);$count=0;foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__,2).'/app')) as $file){if($file->getExtension()!=='php')continue;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file->getPathname()),$out,$code);if($code!==0){echo implode("\n",$out);exit(1);}$out=[];$count++;}echo $count." PHP files passed lint\n";
