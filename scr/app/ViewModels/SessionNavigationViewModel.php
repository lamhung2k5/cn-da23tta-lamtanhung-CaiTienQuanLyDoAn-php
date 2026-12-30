<?php
namespace App\ViewModels;
final class SessionNavigationViewModel
{
    public static function current(): ?array
    {
        $user=\getCurrentUser();if(!$user)return null;
        $areas=['sinh_vien'=>['Sinh viên','sinh_vien/dashboard.php'],'giang_vien'=>['Giảng viên','giang_vien/dashboard.php'],'lanh_dao'=>['Lãnh đạo','lanh_dao/dashboard.php']];
        if(!isset($areas[$user['vai_tro']]))return null;
        return ['role'=>(string)$user['vai_tro'],'name'=>(string)$user['ho_ten'],'label'=>$areas[$user['vai_tro']][0],'home'=>BASE_URL.$areas[$user['vai_tro']][1]];
    }

    /** One presentation map for Header, Landing services and registration links. No authorization policy. */
    public static function site(array $vm=[]): array
    {
        return self::forUser(\getCurrentUser(),$vm);
    }
    public static function forUser(?array $user,array $vm=[]): array
    {
        $student=($user['vai_tro']??'')===ROLE_SINH_VIEN;
        $landing=BASE_URL.'index.php'.($user?'?view=public':'');
        $topics=BASE_URL.($student?'sinh_vien/danh_sach_de_tai.php':'danh_sach_de_tai_cong_khai.php');
        $topicCurrent=($student&&($vm['page']??'')==='catalog')||(!empty($vm['topicPage'])&&empty($vm['lecturerPage']));
        $lookup=[['label'=>$student?'Đề tài có thể đăng ký':'Tra cứu đề tài','href'=>$topics,'current'=>$topicCurrent],
            ['label'=>'Giảng viên','href'=>BASE_URL.'khoa_cntt.php','current'=>!empty($vm['lecturerPage'])]];
        $links=$vm['links']??[];
        if(!empty($links['ket_qua_thi'])&&\safeHref($links['ket_qua_thi'])!=='#')$lookup[]=['label'=>'Kết quả thi','href'=>\safeHref($links['ket_qua_thi']),'newTab'=>$student];
        $forms=[];
        foreach(($student?['bieu_mau_sinh_vien'=>'Biểu mẫu sinh viên']:['bieu_mau_giang_vien'=>'Giảng viên','bieu_mau_sinh_vien'=>'Sinh viên']) as $key=>$label){
            if(!empty($links[$key])&&\safeHref($links[$key])!=='#')$forms[]=['label'=>$label,'href'=>\safeHref($links[$key]),'newTab'=>$student];
        }
        $plan=BASE_URL.'thong_bao_do_an.php';
        return ['student'=>$student,'landingHref'=>$landing,'planHref'=>$plan,'planCurrent'=>!empty($vm['thesisPublic']),'calendarHref'=>$student?$landing.'#calendar-title':$plan,'calendarLabel'=>$student?'Lịch đăng ký':'Kế hoạch',
            'announcementsHref'=>BASE_URL.'thong_bao_cong_khai.php','lookup'=>$lookup,'forms'=>$forms,
            'topicHref'=>$topics,'topicServiceLabel'=>$student?'Đề tài có thể đăng ký':'Danh sách đề tài',
            'homeCurrent'=>empty($vm['workspace'])&&empty($vm['listing'])&&empty($vm['topicPage'])&&empty($vm['lecturerPage'])&&empty($vm['authenticationPage'])&&empty($vm['passwordSupportPage'])&&empty($vm['thesisPublic'])];
    }
    public static function registrationHref(string $type): string
    {
        $type=$type==='chuyen_nganh'?'chuyen_nganh':'co_so_nganh';
        return (\getCurrentUser()['vai_tro']??'')===ROLE_SINH_VIEN
            ? BASE_URL.'sinh_vien/danh_sach_de_tai.php?loai='.$type
            : BASE_URL.'auth/login.php?context='.$type;
    }
}
