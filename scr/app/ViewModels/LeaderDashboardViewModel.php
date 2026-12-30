<?php
namespace App\ViewModels;

final class LeaderDashboardViewModel
{
    public const TYPES = ['co_so_nganh'=>'Cơ sở ngành','chuyen_nganh'=>'Chuyên ngành'];

    public static function base(): array
    {
        return ['title'=>'Tổng quan — Lãnh đạo','article'=>true,'listing'=>false,'workspace'=>true,
            'lecturerWorkspace'=>false,'leaderDashboard'=>true,'page'=>'dashboard','links'=>\getMenuLinks(),
            'serverNow'=>date(DATE_ATOM),'schedules'=>[],'documents'=>[],
            'success'=>\getFlashMessage('success'),'error'=>\getFlashMessage('error'),
            'retryHref'=>BASE_URL.'lanh_dao/dashboard.php'];
    }

    public static function document(array $row): array
    {
        $topic = TopicCatalogViewModel::topic($row);
        $topic['showCapacity'] = false;
        if (trim((string)($row['chuyen_nganh'] ?? '')) !== '') {
            array_unshift($topic['sections'],['key'=>'majors','label'=>'Ngành áp dụng','title'=>'Ngành áp dụng','text'=>(string)$row['chuyen_nganh']]);
        }
        return $topic;
    }

    public static function stats(array $counts): array
    {
        $account = BASE_URL.'lanh_dao/quan_ly_nguoi_dung.php';
        return [
            ['label'=>'Tổng giảng viên','value'=>(int)$counts['tong_giang_vien'],'icon'=>'user','href'=>$account],
            ['label'=>'Tổng sinh viên','value'=>(int)$counts['tong_sinh_vien'],'icon'=>'users','href'=>$account],
            ['label'=>'Đề tài chờ duyệt','value'=>(int)$counts['de_tai_cho_duyet'],'icon'=>'assignment','alert'=>(int)$counts['de_tai_cho_duyet']>0,'href'=>BASE_URL.'lanh_dao/duyet_de_tai.php'],
            ['label'=>'Đề tài đã duyệt','value'=>(int)$counts['de_tai_da_duyet'],'icon'=>'filecheck','href'=>BASE_URL.'lanh_dao/de_tai_da_duyet.php']
        ];
    }
}
