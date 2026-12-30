<?php
namespace App\ViewModels;
final class LeaderSettingsViewModel
{
    public const TABS=['dot-do-an'=>'Đợt đồ án','quy-tac'=>'Quy tắc đăng ký','han-muc'=>'Hạn mức hướng dẫn','ho-tro'=>'Hỗ trợ mật khẩu'];
    public const GROUPS=['csn'=>'co_so_nganh','cn'=>'chuyen_nganh'];
    public const TYPES=['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'];
    public static function tab($value): string
    {
        // Old bookmarks: both former tabs now live in "Đợt đồ án".
        return is_string($value)&&isset(self::TABS[$value])?$value:'dot-do-an';
    }
    public static function url(string $tab='dot-do-an'): string {return BASE_URL.'lanh_dao/cai_dat_thong_so.php?tab='.self::tab($tab);}
    public static function base(): array {$v=LeaderApprovedViewModel::base();unset($v['leaderApproved']);return array_replace($v,['title'=>'Thiết lập đợt đồ án — Lãnh đạo','leaderSettings'=>true,'page'=>'settings','retryHref'=>self::url()]);}
    public static function keys(string $op): array
    {
        if($op==='plan'||$op==='plan_cn'){$s=$op==='plan_cn'?'_cn':'';return ['so_ke_hoach'.$s,'ngay_ke_hoach'.$s];}
        if($op==='window')return array_keys(\DangKyThoiGian::DEFAULTS);
        if($op==='pause')return ['cho_phep_dang_ky'];
        if($op==='round_shared')return \App\Services\Milestones::keys('chung');
        if($op==='round_csn'||$op==='round_cn'){$g=substr($op,6);return array_merge(self::keys($g==='cn'?'plan_cn':'plan'),['dang_ky_'.$g.'_bat_dau','dang_ky_'.$g.'_ket_thuc'],\App\Services\Milestones::keys($g));}
        if($op==='support')return ['ho_tro_mat_khau_email','ho_tro_mat_khau_dien_thoai','ho_tro_mat_khau_huong_dan'];
        return [];
    }
    public static function revision(array $settings,string $op): string {$data=[];foreach(self::keys($op) as $key)$data[$key]=isset($settings[$key])?[$settings[$key]['value'],$settings[$key]['updated_at']]:null;return hash('sha256',json_encode($data));}
    /** Phiên bản của toàn bộ hạn mức: ai đó vừa sửa thì lần lưu cũ bị từ chối. */
    public static function limitsRevision(array $lecturers): string {return hash('sha256',json_encode(array_map(static fn($l)=>[(int)$l['id'],(int)$l['csn'],(int)$l['cn']],$lecturers)));}
    public static function target(string $op): string {if($op==='limits')return 'han-muc';return $op==='modes'?'quy-tac':($op==='support'?'ho-tro':'dot-do-an');}
}
