<?php
if(PHP_SAPI!=='cli')exit(1);require dirname(__DIR__,2).'/bootstrap.php';if(DB_NAME!=='qldt_student_detail_test'||DB_HOST!=='qldt-student-detail-db-test')throw new RuntimeException('Wrong DB');
use App\Services\StudentTopicDetailService as Service;use App\Services\TopicManagementException;
$_SESSION=['user_id'=>1,'vai_tro'=>ROLE_SINH_VIEN];$s=new Service();$checks=0;$check=static function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
foreach([100,101,102,103,105,108] as $id){$d=$s->resolve($id);$check($d['topic']['id']===$id,'visible '.$id);$check(str_contains($d['url'],'drawer='.$id),'canonical '.$id);$check(str_contains($d['url'],in_array($id,[102,103,105],true)?'de_tai_cua_toi.php':'danh_sach_de_tai.php'),'correct destination');}
foreach([104,106,107,99999] as $id){try{$s->resolve($id);throw new RuntimeException('Forbidden visible');}catch(TopicManagementException $e){$check($e->status===404,'foreign/saved/private/missing');}}
foreach([null,0,-1,[],"1 OR 1=1",'1.5'] as $bad){try{$s->resolve($bad);throw new RuntimeException('Invalid accepted');}catch(TopicManagementException $e){$check($e->status===400,'invalid id');}}
$full=$s->resolve(100);$check(!$full['registered']&&$full['topic']['remaining']===0&&!$full['topic']['registration']['can_register'],'full approved readable/not registerable');$own=$s->resolve(102);$check($own['registered']&&$own['topic']['status']==='da_duyet','own accepted private');$check($s->resolve(103)['topic']['canWithdraw'],'own pending actions');$check($s->resolve(105)['topic']['canDelete'],'own rejected actions');
$_SESSION=['user_id'=>9,'vai_tro'=>ROLE_SINH_VIEN];$check($s->resolve(107)['registered'],'profile ID different from user ID');try{$s->resolve(102);throw new RuntimeException('Foreign registration visible');}catch(TopicManagementException $e){$check($e->status===404,'offset ownership');}
$_SESSION=['user_id'=>3,'vai_tro'=>ROLE_GIANG_VIEN];try{$s->resolve(101);throw new RuntimeException('Wrong role accepted');}catch(TopicManagementException $e){$check($e->status===403,'student role only');}
echo json_encode(['passed'=>true,'checks'=>$checks],JSON_PRETTY_PRINT);
