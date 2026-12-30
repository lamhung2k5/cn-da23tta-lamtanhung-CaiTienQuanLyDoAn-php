<?php
namespace App\ViewModels;

final class LecturerReviewViewModel
{
    public const TYPES = [''=>'Tất cả', 'co_so_nganh'=>'Cơ sở ngành', 'chuyen_nganh'=>'Chuyên ngành'];

    public static function filters(array $query): array
    {
        $f = LecturerStudentsViewModel::filters($query);
        $f['xem'] = is_scalar($query['xem'] ?? null) ? filter_var($query['xem'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 0 : 0;
        foreach (['search_mssv','search_ten','search_lop'] as $key) {
            $f[$key] = is_string($query[$key] ?? null) ? mb_substr(trim($query[$key]), 0, 500, 'UTF-8') : '';
        }
        return $f;
    }

    public static function url(array $filters = [], array $changes = []): string
    {
        $query = array_filter(array_replace(self::filters($filters), $changes), static fn($v)=>$v !== '' && $v !== 0);
        return BASE_URL.'giang_vien/duyet_sinh_vien.php?'.http_build_query($query);
    }

    public static function base(): array
    {
        return ['title'=>'Duyệt sinh viên — Giảng viên', 'article'=>true, 'listing'=>false,
            'workspace'=>true, 'lecturerWorkspace'=>true, 'lecturerReview'=>true, 'page'=>'review',
            'links'=>\getMenuLinks(), 'serverNow'=>date(DATE_ATOM), 'schedules'=>[], 'documents'=>[],
            'success'=>\getFlashMessage('success'), 'error'=>\getFlashMessage('error'),
            'retryHref'=>BASE_URL.'giang_vien/duyet_sinh_vien.php'];
    }
}
