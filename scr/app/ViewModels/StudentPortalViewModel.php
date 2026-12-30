<?php
namespace App\ViewModels;
final class StudentPortalViewModel
{
    public static function filters(array $query): array
    {
        $text=static fn($key,$default='')=>is_string($query[$key]??null)?trim($query[$key]):$default;
        return ['loai'=>in_array($text('loai'),['co_so_nganh','chuyen_nganh'],true)?$text('loai'):'co_so_nganh',
            'search'=>$text('search'),'giang_vien'=>filter_var($query['giang_vien']??null,FILTER_VALIDATE_INT)?:0,
            'cong_nghe'=>\DeTaiModel::normalizeTechnology($text('cong_nghe')),
            'quan_tam'=>in_array($text('quan_tam'),['saved','unsaved'],true)?$text('quan_tam'):'',
            'sap_xep'=>in_array($text('sap_xep'),['newest','oldest','title'],true)?$text('sap_xep'):'newest'];
    }
    public static function topic(array $row): array
    {
        $topic=TopicCatalogViewModel::topic($row);
        // Existing registration SQL caps each topic at one student, even if the stored setting is larger.
        $topic['capacity']=min(1,max(0,(int)$row['so_luong_sv']));
        $topic['notes']=(string)($row['ghi_chu']??'');
        $topic['technologies']=array_values(\DeTaiModel::technologyTokens($row['cong_nghe']??''));
        return $topic;
    }
    public static function savedTopic(array $row): array
    {
        $available=($row['trang_thai_de_tai']??'')===STATUS_DA_DUYET&&(int)($row['de_tai_id']??0)>0;
        $safe=$available?$row:['tieu_de'=>$row['tieu_de']??'','he_dao_tao'=>$row['he_dao_tao']??''];
        $safe['id']=$available?(int)$row['de_tai_id']:0;$safe['con_lai']=$available?(int)$row['con_lai']:0;$safe['so_luong_sv']=$available?(int)$row['so_luong_sv']:0;
        $t=self::topic($safe);$t['available']=$available;$t['savedId']=(int)$row['quan_tam_id'];$t['cardKey']='saved-'.$t['savedId'];$t['followReason']='';
        return $t;
    }
    public static function registration(array $row,array $context=[]): array
    {
        $t=self::topic($row);$status=(string)($row['registration_status']??'');
        $t['registrationId']=(int)$row['registration_id'];$t['status']=$status;
        $t['date']=self::date($row['ngay_dang_ky']??null);$t['registeredAt']=(string)($row['ngay_dang_ky']??'');
        $t['reason']=(string)($row['registration_reason']??'');
        $t['canDelete']=$status===STATUS_TU_CHOI;$t['canWithdraw']=$status===STATUS_CHO_DUYET;
        $t['canBrowseAlternatives']=$status===STATUS_TU_CHOI&&empty($context['types'][$t['category']])&&empty($context['pending_types'][$t['category']]);
        return $t;
    }
    public static function pageUrl(string $page): string
    {
        if($page==='notifications')return BASE_URL.'thong_bao.php';
        if($page==='profile')return BASE_URL.'profile.php';
        $files=['dashboard'=>'dashboard.php','catalog'=>'danh_sach_de_tai.php','my-topics'=>'de_tai_cua_toi.php','saved'=>'de_tai_quan_tam.php'];
        if(!isset($files[$page]))throw new \InvalidArgumentException('Unknown student page.');
        return BASE_URL.'sinh_vien/'.$files[$page];
    }
    public static function url(array $filters,array $changes=[]): string
    {
        $query=array_filter(array_replace($filters,$changes),static fn($v)=>$v!==''&&$v!==0);
        return BASE_URL.'sinh_vien/danh_sach_de_tai.php?'.http_build_query($query);
    }
    public static function date(?string $date): string
    {
        return $date&&strtotime($date)!==false?date('d/m/Y',strtotime($date)):'—';
    }
    public static function icon(string $name): string
    {
        $paths=['copy'=>'<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15H4V4h11v1"/>','plus'=>'<path d="M12 4v16M4 12h16"/>','users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M16 5a3 3 0 0 1 0 6M21 21v-3a6 6 0 0 0-4-5"/>','filecheck'=>'<path d="M14 2H5v20h14V7ZM14 2v6h5M8 14l3 3 5-6"/>','assignment'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v4H9zM9 13h6M9 17h4"/>','chart'=>'<path d="M4 3v18h17M8 17v-5M13 17V8M18 17V4"/>','link'=>'<path d="m10 13 4-4M8 16l-1 1a4 4 0 0 1-6-6l5-5a4 4 0 0 1 6 0M16 8l1-1a4 4 0 0 1 6 6l-5 5a4 4 0 0 1-6 0"/>','settings'=>'<path d="M4 7h16M4 17h16"/><circle cx="8" cy="7" r="3"/><circle cx="16" cy="17" r="3"/>','bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>','home'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="11" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="18" width="7" height="3" rx="1"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>','topics'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v4H9zM9 12h6M9 16h6"/>',
        'file'=>'<path d="M14 2H5v20h14V7ZM14 2v6h5M8 14h8M8 18h6"/>','saved'=>'<path d="M6 3h12v19l-6-4-6 4Z"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>','edit'=>'<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4ZM13.5 6.5l4 4"/>','trash'=>'<path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/>','key'=>'<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>','eye-off'=>'<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6 0 10 7 10 7a18 18 0 0 1-3 3.8M6.6 6.6C3.8 8.4 2 12 2 12s4 7 10 7a10 10 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/>','lock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>','unlock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 7.7-1.5"/>','eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>','check'=>'<path d="m4 12 5 5L20 6"/>','close'=>'<path d="m6 6 12 12M18 6 6 18"/>','chevron'=>'<path d="m9 5 7 7-7 7"/>','down'=>'<path d="m6 9 6 6 6-6"/>',
        'logout'=>'<path d="M10 3H4v18h6M14 8l5 4-5 4M8 12h13"/>','password'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
        'search'=>'<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>','filter'=>'<path d="M4 6h16M7 12h10M10 18h4"/>','warning'=>'<path d="M12 3 2 21h20ZM12 10v5M12 18v.5"/>','danger'=>'<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>','info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7v1"/>',
        'image'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m4 18 5-5 4 4 3-3 4 4"/>','checklist'=>'<path d="m3 6 2 2 3-4M3 14l2 2 3-4M11 6h10M11 14h10M11 20h10"/>','megaphone'=>'<path d="M3 10v4h4l9 5V5l-9 5Zm4 4 1 6h3l-1-5M19 9a4 4 0 0 1 0 6"/>','idcard'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c0-3 6-3 6 0m2-6h4m-4 4h4"/>','swap'=>'<path d="M7 4 3 8l4 4M3 8h14M17 12l4 4-4 4m4-4H7"/>','calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>'];
        return '<svg class="topic-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['file']).'</svg>';
    }
}
