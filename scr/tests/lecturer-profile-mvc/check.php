<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$_SERVER['HTTP_HOST']='localhost:8082';$_SERVER['SERVER_PORT']='8082';
require dirname(__DIR__,2).'/bootstrap.php';
use App\ViewModels\LecturerProfileViewModel as Profile;
use App\Core\View;
$checks=0;$failures=[];$check=static function($ok,$label)use(&$checks,&$failures){++$checks;if(!$ok)$failures[]=$label;};
$pdo=Database::getInstance()->getConnection();$pdo->exec('START TRANSACTION READ ONLY');
try {
 $model=new GiangVienModel();$public=$model->getDirectory();
 $expected=$pdo->query("SELECT gv.id FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE vt.ma_vai_tro IN ('giang_vien','lanh_dao') AND nd.trang_thai='active' AND gv.hien_thi_cong_khai=1 ORDER BY nd.ho_ten,gv.id")->fetchAll(PDO::FETCH_COLUMN);
 $check(array_map('intval',$expected)===array_map('intval',array_column($public,'id')),'Public authorization unchanged');
 $check($model->getPublicProfile(2147483647)===null,'Unknown profile not public');
 foreach ($public as $p) {
  $actual=$model->getPublicTopics($p['id']);$q=$pdo->prepare("SELECT id FROM de_tai WHERE giang_vien_id=? AND trang_thai='da_duyet' ORDER BY created_at DESC,id DESC");$q->execute([$p['id']]);
  $check(array_column($actual,'id')===$q->fetchAll(PDO::FETCH_COLUMN),'Approved profile includes full and original order');
 }
 $hidden=$pdo->query("SELECT gv.id FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id WHERE gv.hien_thi_cong_khai=0 OR nd.trang_thai<>'active' LIMIT 1")->fetchColumn();
 if($hidden)$check($model->getPublicProfile($hidden)===null,'Hidden profile denied');
} finally {$pdo->rollBack();}
$p=['id'=>100001,'ho_ten'=>'Giảng viên Kiểm thử','hoc_ham_hoc_vi'=>'TS.','chuc_vu_cong_khai'=>'Giảng viên','email'=>'test@example.test','so_dien_thoai'=>'0000000000','so_noi_bo'=>'135','khoa'=>'Đơn vị kiểm thử','chuyen_mon'=>"Hệ thống thông tin.\nKỹ thuật phần mềm."];
$rows=[];for($i=0;$i<6;$i++)$rows[]=['id'=>200001+$i,'tieu_de'=>'Đề tài kiểm thử '.($i+1),'he_dao_tao'=>$i<3?'co_so_nganh':'chuyen_nganh','mo_ta'=>str_repeat('Mô tả nghiên cứu. ',20),'cong_nghe'=>"PHP; phân tích dữ liệu.\nGiữ nguyên văn bản.",'yeu_cau_sinh_vien'=>'Yêu cầu gốc','ghi_chu'=>'Ghi chú gốc','so_luong_sv'=>3,'so_luong_da_dang_ky'=>$i%2?3:1,'created_at'=>'2026-12-10 09:00:00'];
foreach ([[],['he_dao_tao'=>'all'],['he_dao_tao'=>'invalid'],['he_dao_tao'=>[]]] as $q)$check(Profile::category($q)==='all','Safe default All');
foreach(['all'=>6,'co_so_nganh'=>3,'chuyen_nganh'=>3] as $category=>$count){$vm=Profile::page($p,$rows,['he_dao_tao'=>$category]);$check(count($vm['topics'])===$count&&$vm['counts']===['all'=>6,'co_so_nganh'=>3,'chuyen_nganh'=>3],'Counts/filter '.$category);$html=View::render('lecturers/profile',$vm);$check(substr_count($html,'name="he_dao_tao"')===3,'Three native filters');$check(!str_contains($html,'TS. '.$p['ho_ten']),'Name separate');}
$t=Profile::topic($rows[1],$p);$check($t['remaining']===0&&$t['sections'][2]['text']==='Yêu cầu gốc','Capacity and correct requirements mapping');$html=View::render('topics/partials/card',['topic'=>$t]);$check(str_contains($html,'Hết chỗ (0/3)')&&!str_contains(substr($html,0,strpos($html,'<template')),'topic-academic-lecturer'),'Full operable contextual card omits teacher');$check(str_contains($html,'topic-overview-contact')&&str_contains($html,'mailto:test@example.test'),'Drawer keeps public teacher/email');
$bad=$rows[0];unset($bad['so_luong_da_dang_ky']);$threw=false;try{Profile::topic($bad,$p);}catch(UnexpectedValueException $e){$threw=true;}$check($threw,'Counter mandatory');
$bad=$p;$bad['ho_ten']='<script>bad</script>';$bad['chuyen_mon']='<img src=x onerror=bad>';$html=View::render('lecturers/profile',Profile::page($bad,$rows,[]));$check(!str_contains($html,'<script>bad')&&!str_contains($html,'<img src=x')&&str_contains($html,'&lt;script&gt;'),'Source escaped');
$samples=[];foreach(['full','minimal','long','empty','missing','error'] as $state){$person=$p;$topics=$rows;if($state==='minimal')foreach(['hoc_ham_hoc_vi','chuc_vu_cong_khai','email','so_dien_thoai','so_noi_bo','khoa','chuyen_mon'] as $k)$person[$k]='';if($state==='long'){$person['ho_ten']=mb_substr(str_repeat('Tên giảng viên kiểm thử rất dài ',15),0,255);$person['chuyen_mon']=str_repeat("Chuyên môn.\n",21);}if($state==='empty')$topics=[];$vm=Profile::page(in_array($state,['missing','error'])?null:$person,$topics,[],$state==='error');$vm['content']=View::render('lecturers/profile',$vm);$samples[$state]=View::render('layouts/public',$vm);$check(!str_contains($samples[$state],'fixture=')&&!str_contains($samples[$state],'TVU_PROFILE_FIXTURES'),'Production no mock '.$state);}
$result=['passed'=>!$failures,'checks'=>$checks,'failures'=>$failures,'publicCount'=>count($public),'hiddenId'=>$hidden?:null,'method'=>'Read-only DB parity + isolated synthetic PHP View rendering, no DB writes'];file_put_contents(__DIR__.'/backend-results.json',json_encode($result,JSON_PRETTY_PRINT));echo json_encode(['results'=>$result,'samples'=>$samples],JSON_UNESCAPED_UNICODE);exit($failures?1:0);
