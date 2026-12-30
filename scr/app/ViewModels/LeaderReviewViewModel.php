<?php
namespace App\ViewModels;

final class LeaderReviewViewModel
{
    public const TYPES = [''=>'Tất cả','co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'];

    public static function filters(array $query): array
    {
        $f = LecturerStudentsViewModel::filters($query);
        $id = is_scalar($query['giang_vien'] ?? null) ? filter_var($query['giang_vien'],FILTER_VALIDATE_INT) : false;
        $f['giang_vien'] = $id && $id>0 ? $id : 0;
        return $f;
    }

    public static function url(array $filters = [], array $changes = []): string
    {
        return BASE_URL.'lanh_dao/duyet_de_tai.php?'.http_build_query(array_filter(array_replace(self::filters($filters),$changes),static fn($v)=>$v!==''&&$v!==0));
    }

    public static function base(): array
    {
        $errors = $_SESSION['leader_review_errors'] ?? [];
        unset($_SESSION['leader_review_errors']);
        return ['title'=>'Duyệt đề tài — Lãnh đạo','article'=>true,'listing'=>false,'workspace'=>true,
            'leaderReview'=>true,'lecturerWorkspace'=>false,'page'=>'review','links'=>\getMenuLinks(),
            'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],
            'success'=>\getFlashMessage('success'),'error'=>\getFlashMessage('error'),'operationErrors'=>$errors,
            'retryHref'=>BASE_URL.'lanh_dao/duyet_de_tai.php'];
    }
}
