<?php
namespace App\ViewModels;
final class AccountImportViewModel
{
    public const TYPES=['sinh_vien'=>'Sinh viên','giang_vien'=>'Giảng viên'];
    public const FIELDS=['sinh_vien'=>['ma_sinh_vien'=>['MSSV',50],'lop'=>['Lớp',100],'khoa_hoc'=>['Khóa học',50],'chuyen_nganh'=>['Chuyên ngành',255],'so_dien_thoai'=>['Điện thoại',20]],'giang_vien'=>['ma_giang_vien'=>['Mã giảng viên',50],'khoa'=>['Khoa',255],'chuyen_mon'=>['Chuyên môn',255],'hoc_ham_hoc_vi'=>['Học hàm/học vị',50],'so_dien_thoai'=>['Điện thoại',20]]];
    public static function code(string $role): string {return $role==='sinh_vien'?'ma_sinh_vien':'ma_giang_vien';}
    public static function url(string $role,array $query=[]): string {return BASE_URL.'auth/import_'.($role==='sinh_vien'?'sinh_vien':'giang_vien').'.php'.($query?'?'.http_build_query($query):'');}
    public static function headers(string $role): array {return array_merge(['email','ho_ten','mat_khau'],array_keys(self::FIELDS[$role]));}
    public static function base(string $role): array {$v=LeaderAccountsViewModel::base();unset($v['leaderAccounts']);return array_replace($v,['title'=>'Nhập '.mb_strtolower(self::TYPES[$role],'UTF-8'),'leaderImport'=>true,'role'=>$role,'retryHref'=>self::url($role)]);}
}
