<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
session_start();define('ROLE_SINH_VIEN','sinh_vien');define('ROLE_GIANG_VIEN','giang_vien');define('ROLE_LANH_DAO','lanh_dao');
$checks=0;$failures=[];$calls=0;$sessionCalls=0;$next=[];
function validateCSRF($token){return is_string($token)&&$token==='synthetic-csrf';}
function sanitize($s){return htmlspecialchars(strip_tags(trim($s)),ENT_QUOTES,'UTF-8');}
function authenticateSchoolAccount($email,$password){global $calls,$next;++$calls;return $next;}
function createSecureSession($u){global $sessionCalls;++$sessionCalls;$_SESSION['auth_fingerprint']=$u['auth_fingerprint'];$_SESSION['bat_buoc_doi_mat_khau']=!empty($u['bat_buoc_doi_mat_khau']);}
require dirname(__DIR__,2).'/app/Services/AuthenticationService.php';
use App\Services\AuthenticationService as Auth;
$check=static function($ok,$label)use(&$checks,&$failures){++$checks;if(!$ok)$failures[]=$label;};
$input=['email'=>'synthetic@example.test','password'=>'synthetic-only','csrf_token'=>'synthetic-csrf'];
foreach([[],['csrf_token'=>[]],array_merge($input,['csrf_token'=>'bad'])] as $i){$r=Auth::submit($i,[]);$check($r['error']==='Token bảo mật không hợp lệ'&&$calls===0,'CSRF before authentication');}
foreach([['email'=>''],['email'=>'bad'],['password'=>''],['email'=>[]],['password'=>[]]] as $patch){$r=Auth::submit(array_merge($input,$patch),[]);$check((bool)$r['fields']&&$calls===0,'Malformed/missing fields do not authenticate');}
$next=['success'=>false,'message'=>'Tài khoản hoặc mật khẩu không hợp lệ. Liên hệ Lãnh đạo nếu cần hỗ trợ.'];$r=Auth::submit($input,[]);$check($r['error']===$next['message']&&$sessionCalls===0&&$r['redirect']===null,'Failed auth preserves generic message and creates no session');
$next=['success'=>false,'message'=>'Đã vượt số lần đăng nhập. Vui lòng thử lại sau 15 phút.'];$r=Auth::submit($input,[]);$check($r['kind']==='warning'&&$sessionCalls===0,'Server throttle is warning, no frontend timer');
$user=['id'=>100001,'email'=>'synthetic@example.test','ho_ten'=>'Synthetic Account','vai_tro'=>'sinh_vien','vai_tro_id'=>1,'profile_id'=>200001,'auth_fingerprint'=>'synthetic-fingerprint','bat_buoc_doi_mat_khau'=>false];
foreach(['sinh_vien'=>'sinh_vien/dashboard.php','giang_vien'=>'giang_vien/dashboard.php','lanh_dao'=>'lanh_dao/dashboard.php'] as $role=>$url)foreach(['co_so_nganh','chuyen_nganh','invalid',''] as $context){
 $_SESSION=[];$user['vai_tro']=$role;$next=['success'=>true,'user'=>$user];$r=Auth::submit(array_merge($input,['role_filter'=>$role]),['context'=>$context]);$check($r['redirect']===$url,'Original Dashboard '.$role);$check($_SESSION['vai_tro']===$role&&$_SESSION['user_id']===$user['id']&&$_SESSION['profile_id']===$user['profile_id']&&$_SESSION['auth_fingerprint']===$user['auth_fingerprint'],'Original session contract');$check(isset($_SESSION['login_time'])&&strlen($_SESSION['csrf_token'])===64,'CSRF rotation and login time');$check(in_array($context,['co_so_nganh','chuyen_nganh'],true)?($_SESSION['he_dao_tao']??null)===$context:!isset($_SESSION['he_dao_tao']),'Only supported academic context');}
$_SESSION=[];$before=$sessionCalls;$r=Auth::submit(array_merge($input,['role_filter'=>'other']),[]);$check($r['error']==='Tài khoản này không có quyền truy cập'&&$sessionCalls===$before&&!isset($_SESSION['user_id']),'Role mismatch cannot create session');
$user['bat_buoc_doi_mat_khau']=true;$next=['success'=>true,'user'=>$user];$r=Auth::submit($input,['context'=>'co_so_nganh']);$check($r['redirect']==='change_password.php'&&$_SESSION['bat_buoc_doi_mat_khau']&&$_SESSION['he_dao_tao']==='co_so_nganh','Forced change precedes Dashboard and retains context');
$result=['passed'=>!$failures,'checks'=>$checks,'failures'=>$failures,'method'=>'Hermetic service test with synthetic auth function doubles; no production credentials, DB or throttle touched'];file_put_contents(__DIR__.'/service-results.json',json_encode($result,JSON_PRETTY_PRINT));echo json_encode($result).PHP_EOL;exit($failures?1:0);
