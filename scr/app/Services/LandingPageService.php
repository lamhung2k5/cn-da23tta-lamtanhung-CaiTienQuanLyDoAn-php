<?php
namespace App\Services;

use App\ViewModels\LandingViewModel;

final class LandingPageService
{
    public function data(int $page = 1, int $perPage = 5): array
    {
        $now = time();
        $model = new \ThongBaoModel();
        $total = $model->countPublicAnnouncements();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $rows = $model->publicAnnouncementsPage($perPage, ($page - 1) * $perPage);
        $window = new \DangKyThoiGian();
        $schedules = [];
        foreach (['co_so_nganh' => 'Cơ sở ngành', 'chuyen_nganh' => 'Chuyên ngành'] as $type => $name) {
            $schedules[] = LandingViewModel::schedule($type, $name, $window->status($type, $now), \RegistrationPolicy::mode($type), $now);
        }
        $links = \getMenuLinks();
        // Mốc chung (nhận quyển, chấm, gửi phiếu) chỉ dành cho giảng viên và lãnh đạo.
        $staff = in_array(\getCurrentUser()['vai_tro'] ?? '', [ROLE_GIANG_VIEN, ROLE_LANH_DAO], true);
        $boards = MilestoneBoard::build($staff, $now);
        return ['title' => 'Hệ thống quản lý đề tài — Khoa Công nghệ thông tin',
            'announcements' => array_map([LandingViewModel::class, 'announcement'], $rows),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'schedules' => $schedules,
            'banners' => HomeBannerService::slides(), 'bannerInterval' => HomeBannerService::interval(), 'boards' => $boards, 'events' => MilestoneBoard::events($boards),
            'serverNow' => date(DATE_ATOM, $now), 'links' => $links, 'unavailable' => false];
    }
}
