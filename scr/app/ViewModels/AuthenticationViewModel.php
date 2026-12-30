<?php
namespace App\ViewModels;
final class AuthenticationViewModel
{
    public static function context(array $query): array
    {
        $out=[];foreach (['role','context'] as $key) if (is_string($query[$key] ?? null)&&$query[$key]!=='') $out[$key]=$query[$key];return $out;
    }
    public static function url(string $path,array $query): string
    {
        $query=self::context($query);return BASE_URL.$path.($query?'?'.http_build_query($query):'');
    }
    public static function login(array $query,array $input=[],array $result=[],?string $error=null,?string $success=null): array
    {
        $message=$result['error'] ?? $error ?? '';
        if ($message==='') $message=$error ?? '';
        $kind=$result['kind'] ?? (str_contains($message,'Phiên đăng nhập')?'warning':'danger');
        return ['title'=>'Đăng nhập — TVU','article'=>true,'listing'=>false,'authenticationPage'=>true,'links'=>\getMenuLinks(),
            'email'=>is_string($input['email'] ?? null)?$input['email']:'','fields'=>$result['fields'] ?? [],
            'error'=>$message,'feedbackKind'=>$kind,'success'=>$success ?? '',
            'action'=>self::url('auth/login.php',$query),'supportUrl'=>self::url('auth/ho_tro_mat_khau.php',$query),
            'roleFilter'=>is_string($query['role'] ?? null)?$query['role']:''];
    }
    public static function support(array $settings,array $query,bool $unavailable=false): array
    {
        $contacts=[];
        foreach ([['email','email','Email','mail'],['dien_thoai','phone','Điện thoại','phone']] as [$key,$kind,$label,$icon]) {
            $value=is_scalar($settings[$key] ?? null)?(string)$settings[$key]:'';
            if (trim($value)!=='') $contacts[]=['kind'=>$kind,'label'=>$label,'value'=>$value,'icon'=>$icon,'size'=>20,'href'=>ContactViewModel::href($kind,$value)];
        }
        return ['contacts'=>$contacts,'title'=>'Hỗ trợ quên mật khẩu — TVU','article'=>true,'listing'=>false,'passwordSupportPage'=>true,'links'=>\getMenuLinks(),
            'instructions'=>(string)($settings['huong_dan'] ?? ''),'email'=>(string)($settings['email'] ?? ''),
            'phone'=>(string)($settings['dien_thoai'] ?? ''),'unavailable'=>$unavailable,'backUrl'=>self::url('auth/login.php',$query)];
    }
}
