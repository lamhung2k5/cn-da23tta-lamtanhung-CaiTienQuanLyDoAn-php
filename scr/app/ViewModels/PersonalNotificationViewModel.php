<?php
namespace App\ViewModels;
final class PersonalNotificationViewModel
{
    public static function filters(array $query): array
    {
        $filter=($query['filter']??null)==='unread'?'unread':'all';
        $page=is_scalar($query['page']??null)?filter_var($query['page'],FILTER_VALIDATE_INT):false;
        return ['filter'=>$filter,'page'=>$page&&$page>0?$page:1];
    }
    public static function mode(string $role,$requested): string
    {
        return $role===ROLE_SINH_VIEN?'':StaffProfileViewModel::mode($role,$requested);
    }
    public static function url(string $filter='all',int $page=1,string $mode=''): string
    {
        $query=['filter'=>$filter==='unread'?'unread':'all','page'=>max(1,$page)];
        if(in_array($mode,[ROLE_GIANG_VIEN,ROLE_LANH_DAO],true))$query['mode']=$mode;
        return BASE_URL.'thong_bao.php?'.http_build_query($query);
    }
    public static function base(string $role,string $mode): array
    {
        $label=[ROLE_SINH_VIEN=>'Sinh viên',ROLE_GIANG_VIEN=>'Giảng viên',ROLE_LANH_DAO=>'Lãnh đạo'][$role];
        return ['title'=>'Thông báo cá nhân — '.$label,'article'=>true,'listing'=>false,'workspace'=>true,'studentPage'=>$role===ROLE_SINH_VIEN,'lecturerWorkspace'=>$mode===ROLE_GIANG_VIEN,'notificationPage'=>true,'page'=>'notifications','mode'=>$mode,'links'=>\getMenuLinks(),
            'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],'success'=>\getFlashMessage('success'),'error'=>null];
    }
    /** Return only an application-relative PHP destination for the existing redirect helper. */
    public static function destination($link): ?string
    {
        if(!is_string($link)||trim($link)==='')return null;$link=trim($link);
        if(str_starts_with($link,BASE_URL))$link=substr($link,strlen(BASE_URL));
        elseif(str_starts_with($link,'/')){ $base=parse_url(BASE_URL,PHP_URL_PATH)?:'/';if(!str_starts_with($link,$base)||str_starts_with($link,'//'))return null;$link=substr($link,strlen($base)); }
        if(str_starts_with($link,'./'))$link=substr($link,2);
        if(preg_match('/[\x00-\x1f\x7f\\\\]/',rawurldecode($link)))return null;
        $parts=parse_url($link);if($parts===false||isset($parts['scheme'])||isset($parts['host']))return null;
        $path=rawurldecode($parts['path']??'');
        if(!preg_match('~^(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.php$~D',$path))return null;
        return $path.(isset($parts['query'])?'?'.$parts['query']:'').(isset($parts['fragment'])?'#'.$parts['fragment']:'');
    }
    public static function item(array $row,array $filters,string $mode=''): array
    {
        $date=strtotime((string)($row['created_at']??''));$target=self::destination($row['link']??null);
        return ['personal'=>true,'id'=>(int)$row['id'],'title'=>(string)$row['tieu_de'],'summary'=>(string)$row['noi_dung'],
          'read'=>(bool)$row['da_doc'],'tone'=>in_array($row['loai'],['info','success','warning','danger'],true)?$row['loai']:'info',
          'datetime'=>$date===false?'':date(DATE_ATOM,$date),'date'=>$date===false?'—':date('d/m/Y H:i',$date),
          'hasDestination'=>$target!==null,'filters'=>$filters,'action'=>BASE_URL.'thong_bao.php'.($mode!==''?'?'.http_build_query(['mode'=>$mode]):'')];
    }
}
