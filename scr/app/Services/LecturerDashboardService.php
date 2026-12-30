<?php
namespace App\Services;
use App\Models\LecturerDashboardModel;use App\ViewModels\LecturerDashboardViewModel as VM;use App\ViewModels\StudentPortalViewModel as Topic;
final class LecturerDashboardService
{
    public function data(array $user): array
    {
        $vm=VM::base();$lecturerModel=new \GiangVienModel();$lecturer=$lecturerModel->getByNguoiDungId($user['id']);
        if(!$lecturer){$vm['missingProfile']=true;$vm['lecturerWorkspace']=false;$vm['backHref']=BASE_URL.($user['vai_tro']===ROLE_LANH_DAO?'lanh_dao/dashboard.php':'index.php?view=public');return $vm;}
        $model=new LecturerDashboardModel();$stats=$lecturerModel->getThongKeDeTai($lecturer['id']);$guidance=$model->guidance((int)$lecturer['id']);
        $vm+=['missingProfile'=>false,'groups'=>['co_so_nganh'=>[],'chuyen_nganh'=>[]],'categories'=>[],'recent'=>[]];$pendingCount=0;
        foreach($model->pending((int)$lecturer['id']) as $row){$type=$row['he_dao_tao'];$id=(int)$row['de_tai_id'];
            if(!isset($vm['groups'][$type][$id]))$vm['groups'][$type][$id]=VM::group($row,$lecturer,$guidance[$type]);
            $vm['groups'][$type][$id]['requests'][]=VM::request($row);$pendingCount++;
        }
        foreach(['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'] as $type=>$label){
            $vm['groups'][$type]=array_values($vm['groups'][$type]);$count=array_sum(array_map(static fn($g)=>count($g['requests']),$vm['groups'][$type]));
            try{$mode=\RegistrationPolicy::mode($type);}catch(\DomainException $error){$mode=null;}
            $vm['categories'][$type]=['label'=>$label,'count'=>$count,'mode'=>$mode,'used'=>$guidance[$type],'limit'=>(int)$lecturer[$type==='co_so_nganh'?'gioi_han_sv_csn':'gioi_han_sv_cn']];
            foreach($vm['groups'][$type] as $g)$vm['requestGroups'][]=$g;
        }
        $total=(int)($stats['tong_de_tai']??0);$cap=max(0,(int)(new \CaiDatModel())->getSoDeTaiToiDaGV());
        $vm['stats']=[['label'=>'Tổng đề tài','value'=>$total,'detail'=>'CSN: '.(int)($stats['de_tai_csn']??0).' · CN: '.(int)($stats['de_tai_cn']??0),'icon'=>'topics'],['label'=>'Đã được duyệt','value'=>(int)($stats['da_duyet']??0),'detail'=>'Đề tài','icon'=>'filecheck'],['label'=>'Chờ lãnh đạo duyệt','value'=>(int)($stats['cho_duyet']??0),'detail'=>'Đề tài','icon'=>'assignment'],['label'=>'Yêu cầu chờ xử lý','value'=>$pendingCount,'detail'=>'Đăng ký của sinh viên','icon'=>'users']];
        $vm['canCreate']=$total<$cap;$vm['createLimit']=$cap;
        foreach($model->recent((int)$lecturer['id']) as $row){$t=Topic::topic($row);$t['lecturer']=(string)$user['ho_ten'];$t['status']=(string)$row['trang_thai'];$t['showCapacity']=$row['trang_thai']===STATUS_DA_DUYET;$t['date']=Topic::date($row['created_at']);$vm['recent'][]=$t;$vm['documents'][$t['id']]=$t;}
        $vm['boards']=MilestoneBoard::build(true);
        return $vm;
    }
}
