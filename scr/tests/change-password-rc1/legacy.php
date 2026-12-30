<?php
namespace App\Controllers { function header($value,$replace=true,$code=null) { $GLOBALS['capturedHeaders'][]=[$value,$code]; } }
namespace App\Core { final class View { public static array $last=[]; public static function render($name,$vm): string {self::$last=$vm;return '';} } }
namespace {
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
session_start();define('BASE_URL','http://localhost:8082/');define('PASSWORD_MIN_LENGTH',8);
final class NguoiDungModel {public int $calls=0;public function changePassword($id,$old,$new): array {++$this->calls;return ['success'=>false,'message'=>'test-model-error'];}}
function requireLogin(){if(empty($GLOBALS['actor']))throw new RuntimeException('guest');}
function getCurrentUser(){return $GLOBALS['actor'];}
function validateCSRF($token){return $token==='test-token';}
function securityDeny($status,$message){throw new RuntimeException((string)$status);}
function safeError($error){}
require dirname(__DIR__,2).'/app/ViewModels/ChangePasswordViewModel.php';
require dirname(__DIR__,2).'/app/Controllers/ChangePasswordController.php';
$checks=0;$check=function($ok){++$GLOBALS['checks'];if(!$ok)throw new RuntimeException('Check '.$GLOBALS['checks'].' failed');};
$model=new NguoiDungModel();$controller=new App\Controllers\ChangePasswordController($model);
foreach(['sinh_vien','giang_vien','lanh_dao'] as $role){
 $GLOBALS['actor']=['id'=>123,'vai_tro'=>$role];$_SESSION=['vai_tro'=>$role];$_SERVER['REQUEST_METHOD']='GET';$_GET=['mode'=>'giang_vien','next'=>'https://example.invalid'];$GLOBALS['capturedHeaders']=[];
 $controller->legacy();$mode=$role==='lanh_dao'?'giang_vien':$role;
 $check(in_array(['Location: '.BASE_URL.'change_password.php?mode='.$mode,302],$GLOBALS['capturedHeaders'],true));
 $check($model->calls===0);
 $_SERVER['REQUEST_METHOD']='POST';$_POST=['csrf_token'=>'test-token','change_password'=>'','old_password'=>'old-fixture','new_password'=>'short','confirm_password'=>'short'];
 $controller->legacy();$check(isset(App\Core\View::$last['fields']['new_password'])&&$model->calls===0);
 $_POST['new_password']=$_POST['confirm_password']='valid-fixture';$controller->legacy();$check(App\Core\View::$last['error']==='test-model-error');$model->calls=0;
 $_POST['csrf_token']='bad';$controller->legacy();$check(App\Core\View::$last['error']!==''&&$model->calls===0);
 $_SERVER['REQUEST_METHOD']='PUT';try{$controller->legacy();$check(false);}catch(RuntimeException $e){$check($e->getMessage()==='405');}
}
$GLOBALS['actor']=null;try{$controller->legacy();$check(false);}catch(RuntimeException $e){$check($e->getMessage()==='guest');}
echo json_encode(['passed'=>true,'checks'=>$checks,'scope'=>'Controller compatibility with isolated doubles; no database mutation']);
}
