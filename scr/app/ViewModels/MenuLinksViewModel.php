<?php
namespace App\ViewModels;
final class MenuLinksViewModel
{
    public const FIELDS=[
        'ket_qua_thi'=>['label'=>'Kết quả thi','location'=>'Tra cứu và Tra cứu nhanh'],
        'bieu_mau_sinh_vien'=>['label'=>'Biểu mẫu sinh viên','location'=>'Mục Biểu mẫu trên thanh điều hướng'],
        'bieu_mau_giang_vien'=>['label'=>'Biểu mẫu giảng viên','location'=>'Mục Biểu mẫu trên thanh điều hướng']
    ];
    public static function url(): string{return BASE_URL.'lanh_dao/cau_hinh_menu.php';}
    public static function base(): array
    {
        $vm=LeaderApprovedViewModel::base();unset($vm['leaderApproved']);
        return array_replace($vm,['title'=>'Liên kết biểu mẫu — Lãnh đạo','leaderLinks'=>true,'page'=>'links','retryHref'=>self::url()]);
    }
}
