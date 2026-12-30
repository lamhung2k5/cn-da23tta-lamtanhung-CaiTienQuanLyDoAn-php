<?php
namespace App\Controllers;
use App\Core\View;
use App\Services\ThesisNoticePublicService;
final class ThesisNoticeController
{
    public function show(): void {if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){header('Allow: GET');\securityDeny(405);}header('Cache-Control: no-store');try{$data=(new ThesisNoticePublicService())->data();}catch(\Throwable $e){\safeError($e);http_response_code(503);$data=['available'=>false,'unavailable'=>true,'preview'=>false];}$vm=['title'=>'Thông báo đồ án','article'=>true,'listPage'=>true,'listing'=>false,'thesisPublic'=>true,'links'=>\getMenuLinks()]+$data;$vm['content']=View::render('thesis/public',$vm);echo View::render('layouts/public',$vm);}
}
