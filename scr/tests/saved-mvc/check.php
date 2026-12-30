<?php
if(PHP_SAPI!=='cli')exit(1);
putenv('LOCAL_DB_HOST=qldt-follow-unlimited-test');putenv('LOCAL_DB_NAME=qldt_follow_test');putenv('LOCAL_DB_USER=root');putenv('LOCAL_DB_PASS=');
$_SERVER['HTTP_HOST']='127.0.0.1:8082';require dirname(__DIR__,2).'/bootstrap.php';
$db=Database::getInstance()->getConnection();$_SESSION=['user_id'=>1,'vai_tro'=>ROLE_SINH_VIEN,'ho_ten'=>'Student fixture'];$m=new DeTaiQuanTamModel();$checks=0;
function verify($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
verify($m->savedCount(1)===10,'Ten saved rows');
$before=$db->query('SELECT SUM(so_luong_da_dang_ky) FROM de_tai')->fetchColumn();
$owned=$m->savedMap(1)[7];$_SESSION['user_id']=2;try{$m->removeForCurrentStudent(2,$owned);throw new RuntimeException('Owner check bypassed');}catch(DomainException $e){$checks++;}$_SESSION['user_id']=1;
$db->exec("UPDATE de_tai SET trang_thai='nhap',tieu_de='HIDDEN PRIVATE TITLE' WHERE id=7");$db->exec('DELETE FROM de_tai WHERE id=8');
$db->beginTransaction();$m->removeForCurrentStudent(1,$owned);verify($m->savedCount(1)===9,'Owner can remove unavailable snapshot');$db->rollBack();
$service=new App\Services\StudentPortalService();$user=['id'=>1,'ho_ten'=>'Student fixture','email'=>'fixture@example.test'];$vm=$service->data($user,'saved',[]);
verify($vm['total']===10&&count($vm['documents'])===8,'Unavailable documents omitted');
foreach($vm['topics'] as $t){if(!$t['available']){verify($t['description']===''&&$t['technologies']===[]&&!$t['registration']['can_register'],'Unavailable is private and blocked');}}
$html=App\Core\View::render('students/saved',$vm);verify(!str_contains($html,'HIDDEN PRIVATE TITLE'),'Snapshot title only');verify(substr_count($html,'data-student-detail=')===8,'No hidden detail triggers');verify(substr_count($html,'data-student-register ')===8,'No hidden register form');verify(substr_count($html,'Bỏ quan tâm')===10,'All removable');
foreach(['co_so_nganh','chuyen_nganh'] as $type){$filtered=$service->data($user,'saved',['loai'=>$type]);verify($filtered['total']===5,'Filter count');foreach($filtered['topics'] as $t)verify($t['category']===$type,'Filter scope');}
verify($service->data($user,'saved',['loai'=>['bad']])['total']===10,'Malformed filter safe');
verify($db->query('SELECT SUM(so_luong_da_dang_ky) FROM de_tai')->fetchColumn()===$before,'Saved never reserves capacity');
$db->exec("UPDATE cai_dat SET value='1' WHERE key_name='cho_phep_dang_ky'");
$db->exec("UPDATE cai_dat SET value='2000-01-01 00:00:00' WHERE key_name IN ('dang_ky_csn_bat_dau','dang_ky_cn_bat_dau')");
$db->exec("UPDATE cai_dat SET value='2100-01-01 00:00:00' WHERE key_name IN ('dang_ky_csn_ket_thuc','dang_ky_cn_ket_thuc')");
foreach(['direct','manual'] as $mode){$db->exec("UPDATE cai_dat SET value='$mode' WHERE key_name IN ('dang_ky_csn_co_che','dang_ky_cn_co_che')");$open=$service->data($user,'saved',[]);foreach($open['topics'] as $t){if($t['available'])verify($t['registration']['can_register']&&$t['mode']===$mode,'Eligible uses configured mode');} $render=App\Core\View::render('students/saved',$open);verify(substr_count($render,'data-confirm-title=')===8,'C13 confirmation for each available topic');}
$vm=$open;$vm['content']=App\Core\View::render('students/saved',$vm);file_put_contents(__DIR__.'/rendered.html',App\Core\View::render('layouts/student',$vm));
foreach(json_decode(file_get_contents(__DIR__.'/protected-source.json'),true) as $file=>$hash)verify(hash_file('sha256',dirname(__DIR__,2).'/'.$file)===$hash,'Protected source '.$file);
file_put_contents(__DIR__.'/model-view-results.json',json_encode(['passed'=>true,'checks'=>$checks],JSON_PRETTY_PRINT));echo "$checks model/view/privacy/boundary checks passed\n";
