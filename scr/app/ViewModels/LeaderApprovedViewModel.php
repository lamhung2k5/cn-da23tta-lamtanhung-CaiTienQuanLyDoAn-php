<?php
namespace App\ViewModels;

final class LeaderApprovedViewModel
{
    public const TYPES = LeaderReviewViewModel::TYPES;
    public const STUDENTS = [''=>'Tất cả','chua_co'=>'Chưa có sinh viên','da_co'=>'Đã có sinh viên'];

    public static function filters(array $query): array
    {
        $f=LeaderReviewViewModel::filters($query);
        $f['sinh_vien']=is_string($query['sinh_vien']??null)&&isset(self::STUDENTS[$query['sinh_vien']])?$query['sinh_vien']:'';
        return $f;
    }

    public static function url(array $filters=[],array $changes=[]): string
    {
        return BASE_URL.'lanh_dao/de_tai_da_duyet.php?'.http_build_query(array_filter(array_replace(self::filters($filters),$changes),static fn($v)=>$v!==''&&$v!==0));
    }

    public static function base(): array
    {
        return ['title'=>'Đề tài đã duyệt — Lãnh đạo','article'=>true,'listing'=>false,'workspace'=>true,
            'leaderApproved'=>true,'lecturerWorkspace'=>false,'page'=>'approved','links'=>\getMenuLinks(),
            'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],
            'success'=>\getFlashMessage('success'),'error'=>\getFlashMessage('error'),
            'retryHref'=>BASE_URL.'lanh_dao/de_tai_da_duyet.php'];
    }
}
