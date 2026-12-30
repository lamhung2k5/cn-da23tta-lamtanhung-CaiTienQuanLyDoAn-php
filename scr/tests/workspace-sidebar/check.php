<?php
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap.php';
use App\ViewModels\WorkspaceNavigationViewModel as VM;use App\Core\View;
$checks=0;function verify($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
foreach(['sinh_vien'=>4,'giang_vien'=>4,'lanh_dao'=>12] as $role=>$count){$nav=VM::forRole($role,11,false);verify(count($nav['items'])===$count,'Role menu size');foreach($nav['items'] as $item){$path=explode('?',substr($item['href'],strlen(BASE_URL)),2)[0];verify(is_file(dirname(__DIR__,2).'/'.$path),'Existing destination '.$path);verify(!$item['current'],'Public page never highlights workspace');}$html=View::render('partials/workspace-sidebar',['workspaceNavigation'=>$nav]);verify(substr_count($html,'id="portal-sidebar"')===1,'Single sidebar component');verify(!str_contains($html,'11/'),'No saved cap');}
$nav=VM::forRole('giang_vien',null,true);verify(count($nav['items'])===5,'Review enabled by existing policy');verify(count(array_filter(VM::forRole('sinh_vien',9,false,'saved')['items'],fn($x)=>$x['current']))===1,'Exact active workspace item');verify(VM::forRole('unknown')===null,'Unknown role excluded');
$old=$_SESSION;$_SESSION=[];verify(App\Services\WorkspaceNavigationService::current()===null,'Guest excluded');$_SESSION=['user_id'=>1,'vai_tro'=>'sinh_vien','bat_buoc_doi_mat_khau'=>true];verify(App\Services\WorkspaceNavigationService::current()===null,'Mandatory password excluded');$_SESSION=$old;
$html=View::render('layouts/change-password',['mandatory'=>true,'title'=>'Mandatory test','content'=>'<main id="home"></main>']);verify(str_contains($html,'cp-identity')&&!str_contains($html,'portal-sidebar'),'Mandatory password flow keeps dedicated layout');
foreach(json_decode(file_get_contents(dirname(__DIR__).'/saved-mvc/protected-source.json'),true) as $file=>$hash)verify(hash_file('sha256',dirname(__DIR__,2).'/'.$file)===$hash,'Backend unchanged '.$file);
file_put_contents(__DIR__.'/unit-results.json',json_encode(['passed'=>true,'checks'=>$checks],JSON_PRETTY_PRINT));echo "$checks role/component/backend checks passed\n";
