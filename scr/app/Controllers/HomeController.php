<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LandingPageService;

final class HomeController
{
    public function index(): void
    {
        if (\isLoggedIn() && ($_GET['view'] ?? null) !== 'public') {
            $role = \getCurrentUser()['vai_tro'];
            $targets = [ROLE_GIANG_VIEN => 'giang_vien/dashboard.php', ROLE_SINH_VIEN => 'sinh_vien/dashboard.php', ROLE_LANH_DAO => 'lanh_dao/dashboard.php'];
            if (isset($targets[$role])) \redirect($targets[$role]);
        }
        $this->respond(false);
    }

    public function announcements(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            \securityDeny(405, 'Trang này chỉ dùng để đọc thông báo.');
        }
        $this->respond(true);
    }

    private function respond(bool $listing): void
    {
        try {
            $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
            $vm = (new LandingPageService())->data($listing ? $page : 1, $listing ? 10 : 5);
        } catch (\Throwable $error) {
            \safeError($error);
            http_response_code(503);
            header('Retry-After: 60');
            $vm = ['title' => 'Hệ thống quản lý đề tài', 'announcements' => [], 'total' => 0, 'page' => 1,
                'pages' => 1, 'schedules' => [], 'serverNow' => date(DATE_ATOM), 'links' => \getMenuLinks(), 'unavailable' => true];
        }
        header('Cache-Control: no-store');
        $vm['listing'] = $listing;
        if ($listing) {
            $vm['title'] = 'Thông báo — TVU';
            $vm['article'] = true;
            $vm['listPage'] = true;
            $vm['pagination'] = \App\ViewModels\PaginationViewModel::create(
                $vm['page'], $vm['pages'], BASE_URL . 'thong_bao_cong_khai.php'
            );
        }
        $vm['content'] = View::render($listing ? 'home/announcements' : 'home/index', $vm);
        echo View::render('layouts/public', $vm);
    }
}
