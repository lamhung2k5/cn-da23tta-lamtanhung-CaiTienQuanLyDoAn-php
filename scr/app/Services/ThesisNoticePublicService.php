<?php
namespace App\Services;
use App\ViewModels\ThesisNoticeViewModel as VM;
final class ThesisNoticePublicService
{
    public function data(bool $preview=false): array
    {
        if($preview&&(\getCurrentUser()['vai_tro']??'')!==ROLE_LANH_DAO)throw new TopicManagementException('Bạn không có quyền xem trước.',403);
        $m=new \ThongBaoDoAnModel();$page=$m->getPageContent()?:null;$active=$page&&\ThongBaoPolicy::state($page)==='active';$visible=$page&&($active||$preview);$groups=['co_so_nganh'=>[],'chuyen_nganh'=>[]];$notice=null;$schedules=[];
        if($visible){foreach(VM::TYPES as $type=>$label){$groups[$type]=$m->getTimelineItems($type);usort($groups[$type],static fn($a,$b)=>[(int)$a['thu_tu'],(int)$a['id']]<=>[(int)$b['thu_tu'],(int)$b['id']]);}$notice=$m->getNotice();$window=new \DangKyThoiGian();foreach(VM::TYPES as $type=>$label){$status=$window->status($type);$schedules[]=['type'=>$type,'label'=>$label,'status'=>$status['label'],'mode'=>\RegistrationPolicy::MODES[\RegistrationPolicy::mode($type)],'start'=>$status['starts_at']??null,'end'=>$status['ends_at']??null];}}
        return ['pageContent'=>$visible?$page:null,'active'=>(bool)$active,'available'=>(bool)$visible,'preview'=>$preview,'groups'=>$groups,'notice'=>$notice,'registration'=>$schedules,'unavailable'=>false];
    }
}
