<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/bootstrap.php';
use App\ViewModels\StudentPortalViewModel as VM;
use App\Core\View;
$results=[];$check=static function($ok,$label)use(&$results){$results[]=['passed'=>(bool)$ok,'label'=>$label];};
$filter=VM::filters(['loai'=>['bad'],'search'=>['bad'],'giang_vien'=>['bad'],'cong_nghe'=>['bad'],'quan_tam'=>'invalid','sap_xep'=>'drop table']);
$check($filter===['loai'=>'co_so_nganh','search'=>'','giang_vien'=>0,'cong_nghe'=>'','quan_tam'=>'','sap_xep'=>'newest'],'Reject nonscalar/invalid filters');
$filters=VM::filters(['loai'=>'chuyen_nganh','search'=>'  mẫu  ','giang_vien'=>'3','cong_nghe'=>' PHP ','quan_tam'=>'saved','sap_xep'=>'oldest']);
$check($filters['search']==='mẫu'&&$filters['cong_nghe']==='php'&&$filters['giang_vien']===3,'Normalize supported GET controls');
$url=VM::url($filters,['loai'=>'co_so_nganh']);parse_str(parse_url($url,PHP_URL_QUERY),$q);$check($q['quan_tam']==='saved'&&$q['sap_xep']==='oldest'&&$q['search']==='mẫu','Academic links preserve all filter values');
$row=['id'=>7,'tieu_de'=>'<script>alert(1)</script>','he_dao_tao'=>'co_so_nganh','ten_giang_vien'=>'A & B','mo_ta'=>'<img src=x onerror=alert(1)>','ghi_chu'=>'<b>note</b>','cong_nghe'=>'PHP, MySQL, JavaScript, HTML','con_lai'=>1,'so_luong_sv'=>3];
$t=VM::topic($row);$check($t['capacity']===1&&$t['remaining']===1,'Display capacity follows existing LEAST(1, capacity) policy');$check(count($t['technologies'])===4&&$t['technologies'][1]==='MySQL','TT2 uses verified backend CSV tokenizer');
$t+=['savedId'=>null,'followReason'=>'','registration'=>['can_register'=>true,'state'=>'open']];
$vm=['topic'=>$t,'mode'=>'direct','filters'=>VM::filters([])];
$html=View::render('students/partials/topic-card',$vm);
$check(!str_contains($html,'<script>alert')&&str_contains($html,'&lt;script&gt;'),'Escaped title');$check(!str_contains($html,'<img src=x')&&str_contains($html,'&lt;img'),'Escaped description');$check(str_contains($html,'&lt;b&gt;note&lt;/b&gt;'),'Escaped notes');
$check(substr_count($html,'name="csrf_token"')===2,'Separate CSRF for follow and registration forms');$check(str_contains($html,'data-student-register')&&str_contains($html,'dang_ky_de_tai.php')&&str_contains($html,'xu_ly_quan_tam.php'),'Forms retain original mutation routes');$check(str_contains($html,'+1')&&substr_count($html,'class="topic-tag"')===4,'TT2 max three technologies and +n');
foreach(['pending','registered','full','ineligible','pending_other','lecturer_full','closed','before','paused','unconfigured','unavailable'] as $state){$v=$vm;$v['topic']['registration']=['state'=>$state,'can_register'=>false,'label'=>'Blocked','description'=>'Reason'];$h=View::render('students/partials/topic-card',$v);$check((bool)preg_match('/class="topic-button topic-primary st-register"[^>]*disabled/s',$h),'Backend blocked state disables registration: '.$state);}
$v=$vm;$v['topic']['followReason']='Already registered';$h=View::render('students/partials/topic-card',$v);$check((bool)preg_match('/class="topic-link st-follow"[^>]*disabled/s',$h),'Follow restriction is enforced in view');
$v['topic']['savedId']=8;$h=View::render('students/partials/topic-card',$v);$check(str_contains($h,'aria-pressed="true"')&&!preg_match('/class="topic-link st-follow"[^>]*disabled/s',$h),'Existing saved item can still be removed under restriction');
foreach(['cho_duyet','da_duyet','tu_choi'] as $status){$v=$vm;$v['topic']+=['registrationId'=>4,'date'=>'13/12/2026','registeredAt'=>'2026-12-13','status'=>$status,'canDelete'=>$status==='tu_choi'];$h=View::render('students/partials/registration-card',$v);$check(str_contains($h,'data-student-delete')===($status==='tu_choi'),'Delete only rejected registration: '.$status);}
$now=time();foreach(['before','open','closed','paused','unconfigured'] as $state){$schedule=['category'=>'co_so_nganh','name'=>'Cơ sở ngành','state'=>$state,'label'=>'State','open'=>date(DATE_ATOM,$now-100),'close'=>date(DATE_ATOM,$now+100)];$h=View::render('students/partials/countdown',['schedule'=>$schedule,'serverNow'=>date(DATE_ATOM,$now)]);$check(substr_count($h,'class="digit"')===4&&!str_contains($h,'clockaction'),'AC3 anatomy state '.$state);}
$failed=array_filter($results,static fn($r)=>!$r['passed']);file_put_contents(__DIR__.'/view-results.json',json_encode(['passed'=>!$failed,'checks'=>count($results),'results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode(['passed'=>!$failed,'checks'=>count($results),'failures'=>array_values($failed)]),PHP_EOL;exit($failed?1:0);
