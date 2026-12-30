<?php
namespace App\Services;
use App\Models\StudentTopicModel;
use App\ViewModels\StudentPortalViewModel as VM;
use App\ViewModels\LandingViewModel;
final class StudentPortalService
{
    public function data(array $user,string $page,array $query): array
    {
        $student=(new \SinhVienModel())->getByNguoiDungId($user['id']);
        if(!$student){\securityDeny(403,'Không tìm thấy hồ sơ Sinh viên.');}
        $savedModel=new \DeTaiQuanTamModel();$saved=$savedModel->savedMap($student['id']);
        $context=$savedModel->registrationContext($student['id']);$window=null;$now=time();$schedules=[];
        if(in_array($page,['dashboard','catalog'],true)){$window=new \DangKyThoiGian();
        foreach(['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'] as $type=>$name){
            $schedule=LandingViewModel::schedule($type,$name,$window->status($type,$now),\RegistrationPolicy::mode($type),$now);$schedule['category']=$type;$schedules[]=$schedule;
        }
        }
        $noticeModel=new \ThongBaoModel();
        $vm=['notificationCount'=>$noticeModel->countChuaDoc($user['id']),'title'=>(['dashboard'=>'Tổng quan','catalog'=>'Đề tài có thể đăng ký','my-topics'=>'Đề tài của tôi','saved'=>'Đề tài quan tâm'][$page]).' — Sinh viên','article'=>true,'listing'=>false,'links'=>\getMenuLinks(),
            'studentPage'=>true,'workspace'=>true,'page'=>$page,'savedCount'=>$savedModel->savedCount($student['id']),
            'serverNow'=>date(DATE_ATOM,$now),'schedules'=>$schedules,'boards'=>MilestoneBoard::build(false,$now),'participation'=>['co_so_nganh','chuyen_nganh'],'unavailable'=>false,
            'student'=>['name'=>$user['ho_ten'],'code'=>$student['ma_sinh_vien'],'className'=>$student['lop'],'cohort'=>$student['khoa_hoc'],'major'=>$student['chuyen_nganh'],'email'=>$user['email']],
            'success'=>\getFlashMessage('success'),'error'=>\getFlashMessage('error'),'topics'=>[],'registrations'=>[],'documents'=>[]];
        if(in_array($page,['dashboard','my-topics'],true)){
            foreach((new StudentTopicModel())->registrations((int)$student['id']) as $row){
                $t=VM::registration($row,$context);
                $vm['registrations'][]=$t;$vm['documents'][$t['id']]=$t;
            }
            return $vm;
        }
        if($page==='saved'){
            $type=is_string($query['loai']??null)&&in_array($query['loai'],['co_so_nganh','chuyen_nganh'],true)?$query['loai']:null;
            $window=new \DangKyThoiGian();
            foreach($savedModel->listForStudent((int)$student['id'],$type) as $row){
                $t=VM::savedTopic($row);$t['mode']=null;
                try{
                    $t['registration']=\DeTaiQuanTamService::registrationState($row,$context,$window);
                    if($t['registration']['can_register'])$t['mode']=\RegistrationPolicy::mode($row['he_dao_tao']);
                }catch(\DomainException $error){
                    $t['registration']=['can_register'=>false,'state'=>'unconfigured','label'=>'Cơ chế đăng ký chưa được cấu hình hợp lệ','description'=>'Bạn vẫn có thể bỏ quan tâm hoặc quay lại sau.'];
                }
                $vm['topics'][]=$t;if($t['available'])$vm['documents'][$t['id']]=$t;
            }
            $vm+=['filters'=>['loai'=>$type??'','search'=>''],'total'=>count($vm['topics']),'mode'=>null];
            return $vm;
        }
        $filters=VM::filters($query);$model=new \DeTaiModel();$base=['he_dao_tao'=>$filters['loai']];$teachers=[];$technologies=[];
        foreach($model->getDeTaiDaDuyet($base) as $row){$teachers[(int)$row['giang_vien_id']]=$row['ten_giang_vien'];$technologies+=\DeTaiModel::technologyTokens($row['cong_nghe']??'');}
        asort($teachers,SORT_NATURAL|SORT_FLAG_CASE);asort($technologies,SORT_NATURAL|SORT_FLAG_CASE);
        if(!isset($teachers[$filters['giang_vien']]))$filters['giang_vien']=0;
        if(!array_key_exists($filters['cong_nghe'],$technologies))$filters['cong_nghe']='';
        $rows=$model->getDeTaiDaDuyet($base+['title_teacher_only'=>true,'search'=>$filters['search'],'giang_vien_id'=>$filters['giang_vien'],
            'followed'=>$filters['quan_tam'],'student_id'=>(int)$student['id'],'sort'=>$filters['sap_xep'],'technology'=>$filters['cong_nghe']]);
        foreach($rows as $row){$t=VM::topic($row);$t['savedId']=$saved[$t['id']]??null;
            $t['followReason']=\DeTaiQuanTamService::followRestriction($row['he_dao_tao'],$context);
            $t['registration']=\DeTaiQuanTamService::registrationState($row,$context,$window);
            $vm['topics'][]=$t;$vm['documents'][$t['id']]=$t;
        }
        $vm+=['filters'=>$filters,'teachers'=>$teachers,'technologies'=>$technologies,'total'=>count($rows),
            'mode'=>\RegistrationPolicy::mode($filters['loai']),'filterOptionsEmpty'=>!$teachers];
        return $vm;
    }
}
