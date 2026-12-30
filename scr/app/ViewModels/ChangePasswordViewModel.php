<?php
namespace App\ViewModels;
final class ChangePasswordViewModel
{
    public static function ruleMessage(string $value,string $rule): string
    {
        $ascii=strlen($value)===mb_strlen($value,'UTF-8');
        if ($rule==='short') return $ascii?'Mật khẩu quá ngắn. Vui lòng nhập ít nhất '.PASSWORD_MIN_LENGTH.' ký tự.':'Mật khẩu quá ngắn. Vui lòng thêm ký tự và thử lại.';
        if ($rule==='long') return $ascii?'Mật khẩu quá dài. Vui lòng nhập tối đa 72 ký tự.':'Mật khẩu quá dài. Vui lòng giảm số ký tự và thử lại.';
        return 'Mật khẩu mới phải khác mật khẩu hiện tại.';
    }
    public static function validate(array $input): array
    {
        $errors=[];$values=[];
        foreach (['old_password'=>'Vui lòng nhập mật khẩu hiện tại.','new_password'=>'Vui lòng nhập mật khẩu mới.','confirm_password'=>'Vui lòng xác nhận mật khẩu mới.'] as $id=>$text) {
            $values[$id]=is_string($input[$id] ?? null)?$input[$id]:'';
            if ($values[$id]==='') $errors[$id]=$text;
        }
        $next=$values['new_password'];
        if ($next!=='') {
            if (str_contains($next,"\0")) $errors['new_password']='Mật khẩu mới không hợp lệ. Vui lòng chọn mật khẩu khác.';
            elseif (strlen($next)>72) $errors['new_password']=self::ruleMessage($next,'long');
            elseif (strlen($next)<PASSWORD_MIN_LENGTH) $errors['new_password']=self::ruleMessage($next,'short');
            elseif ($next===$values['old_password']) $errors['new_password']=self::ruleMessage($next,'same');
        }
        if ($values['confirm_password']!==''&&$values['confirm_password']!==$next) $errors['confirm_password']='Mật khẩu xác nhận không khớp.';
        return $errors;
    }
    public static function page(bool $mandatory,string $actualRole,array $query,array $result=[]): array
    {
        $allowed=$actualRole==='lanh_dao'?['lanh_dao','giang_vien']:[$actualRole];
        $mode=is_string($query['mode'] ?? null)&&in_array($query['mode'],$allowed,true)?$query['mode']:$actualRole;
        if (!in_array($mode,['sinh_vien','giang_vien','lanh_dao'],true)) $mode='';
        return ['title'=>'Đổi mật khẩu — TVU','mandatory'=>$mandatory,'fields'=>$result['fields'] ?? [],'error'=>$result['error'] ?? '',
            'backUrl'=>$mandatory?'':BASE_URL.'profile.php'.($mode!==''?'?'.http_build_query(['mode'=>$mode]):''),
            'action'=>BASE_URL.'change_password.php'.(!$mandatory&&$mode!==''?'?'.http_build_query(['mode'=>$mode]):'')];
    }
}
