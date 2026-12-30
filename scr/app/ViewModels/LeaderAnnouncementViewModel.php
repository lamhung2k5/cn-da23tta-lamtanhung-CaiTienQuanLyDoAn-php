<?php
namespace App\ViewModels;

final class LeaderAnnouncementViewModel
{
    public const STATES = [''=>'Tất cả','active'=>'Đang hiển thị','scheduled'=>'Chờ công bố','hidden'=>'Đã ẩn','expired'=>'Hết hạn'];
    public const TYPES = ['info'=>'Thông tin','success'=>'Thành công','warning'=>'Cảnh báo','danger'=>'Quan trọng'];

    public static function filters(array $query): array
    {
        $state = is_string($query['state'] ?? null) && isset(self::STATES[$query['state']]) ? $query['state'] : '';
        $page = is_scalar($query['page'] ?? null) ? filter_var($query['page'], FILTER_VALIDATE_INT) : false;
        return ['state'=>$state, 'search'=>is_string($query['search'] ?? null) ? mb_substr(trim($query['search']),0,500,'UTF-8') : '', 'page'=>$page && $page>0 ? $page : 1];
    }

    public static function url(array $query=[], array $changes=[]): string
    {
        $values = array_filter(array_replace(self::filters($query),$changes),static fn($v)=>$v!=='' && $v!==0);
        return BASE_URL.'lanh_dao/quan_ly_thong_bao.php?'.http_build_query($values);
    }

    public static function base(): array
    {
        $vm=LeaderApprovedViewModel::base();unset($vm['leaderApproved']);
        return array_replace($vm,['title'=>'Thông báo chung — Lãnh đạo','leaderAnnouncements'=>true,'page'=>'announcements','retryHref'=>self::url()]);
    }

    public static function revision(array $row): string
    {
        ksort($row);return hash('sha256',json_encode($row));
    }
}
