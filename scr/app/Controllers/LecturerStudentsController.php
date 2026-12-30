<?php
namespace App\Controllers;

use App\Core\View;
use App\Services\LecturerStudentsService;
use App\Services\TopicManagementException;
use App\ViewModels\LecturerStudentsViewModel as VM;

final class LecturerStudentsController
{
    public function show(): void
    {
        \requireLogin();
        $user = \getCurrentUser();
        if (!in_array($user['vai_tro'], [ROLE_GIANG_VIEN, ROLE_LANH_DAO], true)) {
            \securityDeny(403, 'Bạn không có quyền truy cập khu vực giảng viên.');
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            \securityDeny(405, 'Trang này chỉ hỗ trợ GET.');
        }
        header('Cache-Control: no-store');
        $vm = VM::base();
        try {
            $vm = array_replace($vm, (new LecturerStudentsService())->data($user, $_GET));
            $vm['content'] = View::render('lecturers/students', $vm);
        } catch (\Throwable $error) {
            $expected = $error instanceof TopicManagementException;
            http_response_code($expected ? $error->status : 503);
            if (!$expected) \safeError($error);
            $vm['lecturerWorkspace'] = false;
            $vm['message'] = $expected ? $error->getMessage() : 'Chưa thể tải danh sách sinh viên. Vui lòng thử lại.';
            $vm['backHref'] = BASE_URL.($user['vai_tro'] === ROLE_LANH_DAO ? 'lanh_dao/dashboard.php' : 'giang_vien/dashboard.php');
            $vm['content'] = View::render('lecturers/tm/error', $vm);
        }
        echo View::render('layouts/workspace', $vm);
    }
}
