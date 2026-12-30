<?php
namespace App\ViewModels;
final class ThesisNoticeViewModel
{
    public const TABS=['page-settings'=>'Cấu hình trang','co-so-nganh'=>'Cơ sở ngành','chuyen-nganh'=>'Chuyên ngành','notice'=>'Lưu ý quan trọng'];
    public const TYPES=['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'];
    public const STATES=['active'=>'Đang hiển thị','hidden'=>'Đang ẩn','scheduled'=>'Chờ công bố','expired'=>'Hết hạn công bố','missing'=>'Chưa cấu hình'];
    public static function tab($q): string {return is_string($q)&&isset(self::TABS[$q])?$q:'page-settings';}
    public static function type(string $tab): string {return $tab==='chuyen-nganh'?'chuyen_nganh':'co_so_nganh';}
    public static function url(array $q=[],array $changes=[]): string {$tab=self::tab($q['tab']??$q['current_tab']??null);$search=is_string($q['search']??null)?mb_substr(trim($q['search']),0,500,'UTF-8'):'';$state=in_array($q['state']??null,['mo','khoa'],true)?$q['state']:'';$page=is_scalar($q['page']??null)?filter_var($q['page'],FILTER_VALIDATE_INT):false;return BASE_URL.'lanh_dao/quan_ly_noi_dung_do_an.php?'.http_build_query(array_filter(array_replace(['tab'=>$tab,'search'=>$search,'state'=>$state,'page'=>$page&&$page>0?$page:1],$changes),static fn($v)=>$v!==''&&$v!==0));}
    public static function base(): array {$v=LeaderApprovedViewModel::base();unset($v['leaderApproved']);return array_replace($v,['title'=>'Trang kế hoạch đồ án — Lãnh đạo','leaderThesis'=>true,'page'=>'thesis-notices','retryHref'=>self::url()]);}
    public static function revision(?array $r): string {if(!$r)return hash('sha256','missing');ksort($r);return hash('sha256',json_encode($r));}
    public static function date(array $r): string {return checkdate((int)($r['thang']??0),(int)($r['ngay']??0),(int)($r['nam']??0))?sprintf('%04d-%02d-%02d',$r['nam'],$r['thang'],$r['ngay']):'';}
    public static function requirements(?string $text): array {return array_values(array_filter(array_map('trim',explode('|',$text??'')),static fn($v)=>$v!==''));}
    public static function deadline(array $r): string {$date=self::date($r);if($date==='')return 'Chưa có ngày hợp lệ';$end=strtotime($date.' 23:59:59');$days=(int)floor(($end-time())/86400);return $days<0?'Đã hết hạn':($days===0?'Hôm nay':'Còn '.$days.' ngày');}
}
