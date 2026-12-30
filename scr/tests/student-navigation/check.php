<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/bootstrap.php';
use App\ViewModels\SessionNavigationViewModel as Nav;
use App\ViewModels\LandingViewModel;
use App\Core\View;
$results=[];$check=static function($ok,$label)use(&$results){$results[]=['passed'=>(bool)$ok,'label'=>$label];};$links=getMenuLinks();$original=$_SESSION;
foreach([null,'sinh_vien','giang_vien','lanh_dao'] as $role){$user=$role?['id'=>9,'vai_tro'=>$role]:null;$vm=['links'=>$links,'page'=>'catalog','workspace'=>true,'listing'=>false];$nav=Nav::forUser($user,$vm);$student=$role==='sinh_vien';
 $check($nav['student']===$student,'Student context '.$role);$check(str_ends_with($nav['topicHref'],$student?'sinh_vien/danh_sach_de_tai.php':'danh_sach_de_tai_cong_khai.php'),'Contextual catalog '.$role);
 $check($nav['lookup'][0]['label']===($student?'Đề tài có thể đăng ký':'Tra cứu đề tài'),'Contextual label '.$role);$check($nav['calendarLabel']===($student?'Lịch đăng ký':'Kế hoạch'),'Calendar label '.$role);
 $check(count($nav['forms'])===($student?1:2),'Role-appropriate forms '.$role);$check(!empty($nav['forms'][0]['newTab'])===$student,'Form target '.$role);$check(!empty($nav['lookup'][2]['newTab'])===$student,'Results target '.$role);
 $_SESSION=$role?['user_id'=>9,'vai_tro'=>$role,'ho_ten'=>'User <b>','email'=>'test@example.test']:[];
 foreach(['co_so_nganh','chuyen_nganh'] as $type){$href=Nav::registrationHref($type);$check(str_ends_with($href,$student?'sinh_vien/danh_sach_de_tai.php?loai='.$type:'auth/login.php?context='.$type),'Countdown route '.$role.'/'.$type);$s=LandingViewModel::schedule($type,'Name',['state'=>'open','label'=>'Open','can_register'=>true,'starts_at'=>'2026-12-01 00:00:00','ends_at'=>'2026-12-25 23:59:59'],'direct',time());$check($s['loginUrl']===$href,'Schedule shares navigation map '.$role.'/'.$type);}
 $vm+=['title'=>'Title','schedules'=>[],'serverNow'=>date(DATE_ATOM),'notificationCount'=>0];$header=View::render('partials/public-header',$vm);$services=View::render('home/sections/quick-services',$vm);
 $check(str_contains($header,e($nav['topicHref']))&&str_contains($services,e($nav['topicHref'])),'Header and Quick Services agree '.$role);$check(str_contains($services,e($nav['topicServiceLabel'])),'Quick Services label '.$role);
 if($student){$check(str_contains($header,'aria-label="Biểu mẫu sinh viên"')&&!str_contains($header,e($links['bieu_mau_giang_vien'])),'Student excludes lecturer forms');$check(str_contains($header,'target="_blank" rel="noopener noreferrer"'),'Safe external targets');$check(str_contains($header,'<summary class="active">Tra cứu'),'Catalog active dropdown');}
 else $check(str_contains($header,'>Kế hoạch</a>'),'Other contexts preserve current calendar label '.$role);
}
$_SESSION=$original;$passed=!array_filter($results,static fn($r)=>!$r['passed']);file_put_contents(__DIR__.'/view-results.json',json_encode(['passed'=>$passed,'checks'=>count($results),'results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode(['passed'=>$passed,'checks'=>count($results),'failures'=>array_values(array_filter($results,static fn($r)=>!$r['passed']))]),PHP_EOL;exit($passed?0:1);
