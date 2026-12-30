<?php
namespace App\Services;
use App\Models\StudentTopicDetailModel;
use App\ViewModels\StudentPortalViewModel as VM;

final class StudentTopicDetailService
{
    public function resolve($value): array
    {
        if(!\hasRole(ROLE_SINH_VIEN))throw new TopicManagementException('Bạn không có quyền truy cập.',403);
        $id=is_scalar($value)?filter_var($value,FILTER_VALIDATE_INT):false;
        if(!$id||$id<1)throw new TopicManagementException('Liên kết đề tài không hợp lệ.',400);
        $student=(new \SinhVienModel())->getByNguoiDungId((int)\getCurrentUser()['id']);
        if(!$student)throw new TopicManagementException('Không tìm thấy hồ sơ sinh viên.',403);
        $row=(new StudentTopicDetailModel())->visible((int)$student['id'],$id);
        if(!$row||!in_array($row['he_dao_tao'],['co_so_nganh','chuyen_nganh'],true))throw new TopicManagementException('Đề tài không tồn tại hoặc hiện không khả dụng.',404);
        $saved=new \DeTaiQuanTamModel();$context=$saved->registrationContext($student['id']);$registered=$row['registration_id']!==null;
        $topic=$registered?VM::registration($row,$context):VM::topic($row);
        $topic['savedId']=$saved->savedMap($student['id'])[$id]??null;
        $topic['followReason']=\DeTaiQuanTamService::followRestriction($row['he_dao_tao'],$context);
        $topic['mode']='direct';
        try{$topic['registration']=\DeTaiQuanTamService::registrationState($row,$context,new \DangKyThoiGian());$topic['mode']=\RegistrationPolicy::mode($row['he_dao_tao']);}
        catch(\DomainException){$topic['registration']=['can_register'=>false,'state'=>'unconfigured','label'=>'Cơ chế đăng ký chưa được cấu hình hợp lệ','description'=>'Vui lòng thử lại sau.'];}
        $url=$registered?VM::pageUrl('my-topics').'?'.http_build_query(['drawer'=>$id]):VM::url(['loai'=>$row['he_dao_tao'],'drawer'=>$id]);
        return ['topic'=>$topic,'registered'=>$registered,'url'=>$url];
    }
}
