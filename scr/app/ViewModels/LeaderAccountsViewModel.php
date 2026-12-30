<?php
namespace App\ViewModels;
final class LeaderAccountsViewModel
{
    public const ROLES=[''=>'Tất cả','sinh_vien'=>'Sinh viên','giang_vien'=>'Giảng viên','lanh_dao'=>'Lãnh đạo'];
    public const STATES=[''=>'Tất cả trạng thái','active'=>'Hoạt động','inactive'=>'Đã khóa'];
    public const EXTRA=['sinh_vien'=>['ma_sinh_vien'=>['MSSV',50,true],'lop'=>['Lớp',100,false],'khoa_hoc'=>['Khóa học',50,false],'chuyen_nganh'=>['Chuyên ngành',255,false],'so_dien_thoai_sv'=>['Điện thoại',20,false]],'giang_vien'=>['ma_giang_vien'=>['Mã giảng viên',50,true],'khoa'=>['Khoa',255,false],'chuyen_mon'=>['Chuyên môn',255,false],'so_dien_thoai'=>['Điện thoại',20,false]],'lanh_dao'=>['ma_lanh_dao'=>['Mã lãnh đạo',50,true],'chuc_vu'=>['Chức vụ',255,false],'khoa_ld'=>['Khoa',255,false],'so_dien_thoai_ld'=>['Điện thoại',20,false]]];
    public static function filters(array $q): array {$f=LecturerStudentsViewModel::filters($q);unset($f['loai']);$f['role']=is_string($q['role']??null)&&isset(self::ROLES[$q['role']])?$q['role']:'';$f['status']=is_string($q['status']??null)&&isset(self::STATES[$q['status']])?$q['status']:'';return $f;}
    public static function url(array $f=[],array $changes=[]): string {return BASE_URL.'lanh_dao/quan_ly_nguoi_dung.php?'.http_build_query(array_filter(array_replace(self::filters($f),$changes),static fn($v)=>$v!==''&&$v!==0));}
    public static function base(): array {$v=LeaderApprovedViewModel::base();unset($v['leaderApproved']);return array_replace($v,['title'=>'Quản lý tài khoản — Lãnh đạo','leaderAccounts'=>true,'warning'=>\getFlashMessage('warning'),'page'=>'accounts','retryHref'=>self::url()]);}
    public static function revision(array $r): string {return hash('sha256',json_encode(array_map(static fn($k)=>(string)($r[$k]??''),['id','email','ho_ten','vai_tro_id','trang_thai','mat_khau','bat_buoc_doi_mat_khau'])));}
    public static function draft(array $input): array {$keys=['vai_tro','ho_ten','email'];foreach(self::EXTRA as $fields)$keys=array_merge($keys,array_keys($fields));$out=[];foreach($keys as $key)if(is_string($input[$key]??null))$out[$key]=mb_substr($input[$key],0,1000,'UTF-8');return $out;}
}
