<?php
namespace App\ViewModels;

final class LecturerStudentsViewModel
{
    public const TYPES = [''=>'Tất cả', 'co_so_nganh'=>'Cơ sở ngành', 'chuyen_nganh'=>'Chuyên ngành'];

    public static function filters(array $query): array
    {
        $type = is_string($query['loai'] ?? null) && isset(self::TYPES[$query['loai']]) ? $query['loai'] : '';
        $search = is_string($query['search'] ?? null) ? mb_substr(trim($query['search']), 0, 500, 'UTF-8') : '';
        $page = is_scalar($query['page'] ?? null) ? filter_var($query['page'], FILTER_VALIDATE_INT) : false;
        return ['loai'=>$type, 'search'=>$search, 'page'=>$page && $page > 0 ? $page : 1];
    }

    public static function url(array $filters = [], array $changes = []): string
    {
        return BASE_URL.'giang_vien/danh_sach_sinh_vien.php?'.http_build_query(array_replace(self::filters($filters), $changes));
    }

    public static function base(): array
    {
        return ['title'=>'Sinh viên của tôi — Giảng viên', 'article'=>true, 'listing'=>false,
            'workspace'=>true, 'lecturerWorkspace'=>true, 'lecturerStudents'=>true, 'page'=>'students',
            'links'=>\getMenuLinks(), 'serverNow'=>date(DATE_ATOM), 'schedules'=>[], 'documents'=>[],
            'success'=>\getFlashMessage('success'), 'error'=>\getFlashMessage('error'),
            'retryHref'=>BASE_URL.'giang_vien/danh_sach_sinh_vien.php'];
    }
}
