<?php
namespace App\ViewModels;

final class StaffProfileViewModel
{
    public const FIELDS=['ho_ten'=>['Họ và tên',255],'khoa'=>['Khoa / đơn vị',255],'chuyen_mon'=>['Chuyên môn',255],'chuc_vu'=>['Chức vụ',255],'so_dien_thoai'=>['Số điện thoại',20]];
    public static function mode(string $role,$requested): string
    {return $role===ROLE_LANH_DAO&&$requested===ROLE_GIANG_VIEN?ROLE_GIANG_VIEN:$role;}
    public static function url(string $mode,bool $editing=false): string
    {return BASE_URL.($editing?'edit-profile.php':'profile.php').'?'.http_build_query(['mode'=>$mode]);}
    public static function revision(array $info): string {ksort($info);if(is_array($info['profile']??null))ksort($info['profile']);return hash('sha256',json_encode($info));}
    public static function editable(string $role,bool $hasProfile): array
    {return $hasProfile?($role===ROLE_GIANG_VIEN?['ho_ten','khoa','chuyen_mon','so_dien_thoai']:['ho_ten','chuc_vu','khoa','so_dien_thoai']):['ho_ten'];}
    public static function page(array $info,bool $editing,string $mode,array $submitted=[],array $errors=[],string $error=''): array
    {
        $role=$info['ma_vai_tro'];$teacher=$role===ROLE_GIANG_VIEN;$label=$teacher?'Giảng viên':'Lãnh đạo';$profile=$info['profile'];$codeKey=$teacher?'ma_giang_vien':'ma_lanh_dao';$codeLabel=$teacher?'Mã giảng viên':'Mã lãnh đạo';
        $values=['ho_ten'=>(string)$info['ho_ten']];foreach(self::editable($role,$profile!==null) as $key)if($key!=='ho_ten')$values[$key]=(string)($profile[$key]??'');
        foreach($values as $key=>$value)if(is_string($submitted[$key]??null))$values[$key]=$submitted[$key];
        $fields=[];$details=['ho_ten'=>['Họ và tên',$values['ho_ten']],'email'=>['Email',$info['email']],'role'=>['Vai trò',$label]];
        $order=['ho_ten','email','role'];if($profile!==null)$order[]=$codeKey;
        foreach(self::editable($role,$profile!==null) as $key)if($key!=='ho_ten')$order[]=$key;
        foreach($order as $key){$readonly=in_array($key,['email','role',$codeKey],true);$name=$key==='email'?'Email':($key==='role'?'Vai trò':($key===$codeKey?$codeLabel:self::FIELDS[$key][0]));$value=$key==='email'?$info['email']:($key==='role'?$label:($key===$codeKey?(string)($profile[$codeKey]??''):$values[$key]));
            $fields[$key]=['label'=>$name,'value'=>$value,'readonly'=>$readonly,'max'=>$readonly?0:self::FIELDS[$key][1],'type'=>$key==='email'?'email':($key==='so_dien_thoai'?'tel':'text'),'required'=>$key==='ho_ten','autocomplete'=>$key==='ho_ten'?'name':($key==='so_dien_thoai'?'tel':''),'error'=>$errors[$key]??''];
            $details[$key]=[$name,$value];
        }
        $vm=LeaderApprovedViewModel::base();unset($vm['leaderApproved']);
        return array_replace($vm,['title'=>($editing?'Chỉnh sửa hồ sơ':'Thông tin cá nhân').' — '.$label,'staffProfile'=>true,'profilePage'=>true,'lecturerWorkspace'=>$mode===ROLE_GIANG_VIEN,'page'=>'profile','editing'=>$editing,'mode'=>$mode,'values'=>$values,'profileFields'=>$fields,'details'=>$details,'errors'=>$errors,'error'=>$error,'version'=>self::revision($info),
            'person'=>['name'=>$info['ho_ten'],'email'=>$info['email'],'code'=>(string)($profile[$codeKey]??''),'hasProfile'=>$profile!==null,'roleLabel'=>$label],
            'profileHref'=>self::url($mode),'editHref'=>self::url($mode,true),'passwordHref'=>BASE_URL.'change_password.php?'.http_build_query(['mode'=>$mode])]);
    }
}
