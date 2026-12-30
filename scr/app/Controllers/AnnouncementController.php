<?php
namespace App\Controllers;

use App\Core\View;
use App\ViewModels\AnnouncementDetailViewModel;

final class AnnouncementController
{
    public function show(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            \securityDeny(405, 'Trang này chỉ dùng để đọc thông báo.');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $preview = ($_GET['preview'] ?? null) === '1' && \hasRole(ROLE_LANH_DAO);
        $row = $id && $id > 0 ? (new \ThongBaoModel())->getPublicAnnouncement($id, $preview) : null;
        header('Cache-Control: no-store');
        if (!$row) {
            http_response_code(404);
        }
        $vm = AnnouncementDetailViewModel::fromRow($row ?: null, $preview);
        $vm['content'] = View::render('announcements/detail', $vm);
        echo View::render('layouts/public', $vm);
    }
}
