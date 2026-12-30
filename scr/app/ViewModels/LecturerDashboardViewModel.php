<?php
namespace App\ViewModels;
final class LecturerDashboardViewModel
{
    public static function base(): array
    {
        return ['title'=>'Tổng quan — Giảng viên','article'=>true,'listing'=>false,'workspace'=>true,'lecturerWorkspace'=>true,'lecturerDashboard'=>true,'page'=>'dashboard','links'=>\getMenuLinks(),
          'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'success'=>\getFlashMessage('success'),'error'=>\getFlashMessage('error'),'requestGroups'=>[],
          'retryHref'=>BASE_URL.'giang_vien/dashboard.php'];
    }
    public static function group(array $row,array $lecturer,int $used): array
    {
        $type=$row['he_dao_tao'];$limit=(int)$lecturer[$type==='co_so_nganh'?'gioi_han_sv_csn':'gioi_han_sv_cn'];$reason='';$quota=false;
        if($row['topic_status']!==STATUS_DA_DUYET)$reason='Đề tài chưa được duyệt.';
        elseif((int)$row['occupied']>=min(1,(int)$row['so_luong_sv']))$reason='Đề tài đã có sinh viên được duyệt.';
        elseif($used>=$limit){$reason='Bạn đã đủ số lượng sinh viên hướng dẫn trong hệ này.';$quota=true;}
        return ['id'=>(int)$row['de_tai_id'],'title'=>(string)$row['tieu_de'],'category'=>$type,'categoryLabel'=>$type==='co_so_nganh'?'Cơ sở ngành':'Chuyên ngành','reason'=>$reason,'quota'=>$quota,'requests'=>[]];
    }
    public static function request(array $row): array
    {
        return ['id'=>(int)$row['id'],'name'=>(string)$row['ten_sinh_vien'],'code'=>(string)$row['ma_sinh_vien'],'class'=>(string)($row['lop']??''),'email'=>(string)($row['email_sinh_vien']??''),
          'date'=>strtotime($row['ngay_dang_ky'])!==false?date('d/m/Y H:i',strtotime($row['ngay_dang_ky'])):'—'];
    }
}
