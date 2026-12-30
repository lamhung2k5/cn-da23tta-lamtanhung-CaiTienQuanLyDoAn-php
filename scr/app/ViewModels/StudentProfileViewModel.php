<?php
namespace App\ViewModels;
final class StudentProfileViewModel
{
    public const FIELDS=['ho_ten'=>['Họ và tên',255],'lop'=>['Lớp',100],'khoa_hoc'=>['Khóa học',50],'chuyen_nganh'=>['Ngành',255],'so_dien_thoai'=>['Số điện thoại',20]];
    public static function input(array $input): array
    {
        $values=[];$errors=[];
        foreach(self::FIELDS as $key=>[$label,$max]){
            if(isset($input[$key])&&!is_string($input[$key])){$values[$key]='';$errors[$key]=$label.' không hợp lệ.';continue;}
            $values[$key]=trim($input[$key]??'');
            if(mb_strlen($values[$key],'UTF-8')>$max)$errors[$key]=$label.' không được vượt quá '.$max.' ký tự.';
        }
        if($values['ho_ten']===''&&!isset($errors['ho_ten']))$errors['ho_ten']='Vui lòng nhập họ tên.';
        return [$values,$errors];
    }
    public static function page(array $info,bool $editing,array $submitted=[],array $errors=[],?string $error=null): array
    {
        $profile=$info['profile']??null;$values=['ho_ten'=>(string)$info['ho_ten']];
        foreach(['lop','khoa_hoc','chuyen_nganh','so_dien_thoai'] as $key)$values[$key]=(string)($profile[$key]??'');
        $values=array_replace($values,array_intersect_key($submitted,self::FIELDS));
        return ['title'=>($editing?'Chỉnh sửa hồ sơ':'Thông tin cá nhân').' — Sinh viên','article'=>true,'listing'=>false,'workspace'=>true,'studentPage'=>true,'profilePage'=>true,'page'=>'profile','links'=>\getMenuLinks(),
          'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'success'=>null,'error'=>$error,'errors'=>$errors,'editing'=>$editing,'values'=>$values,
          'person'=>['name'=>(string)$info['ho_ten'],'email'=>(string)$info['email'],'code'=>(string)($profile['ma_sinh_vien']??''),'hasProfile'=>$profile!==null&&$profile!==false],
          'profileHref'=>BASE_URL.'profile.php?mode=sinh_vien','editHref'=>BASE_URL.'edit-profile.php?mode=sinh_vien','passwordHref'=>BASE_URL.'change_password.php?mode=sinh_vien'];
    }
}
