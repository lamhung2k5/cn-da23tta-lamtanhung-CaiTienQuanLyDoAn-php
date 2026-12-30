<?php
namespace App\Controllers;

use App\Core\View;
use App\ViewModels\LecturerDirectoryViewModel;

final class LecturerDirectoryController
{
    public function index(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            \securityDeny(405, 'Trang này chỉ dùng để tra cứu giảng viên.');
        }
        try {
            // Existing Model owns public/active/role policy and source ordering.
            $rows = (new \GiangVienModel())->getDirectory();
            $vm = LecturerDirectoryViewModel::page($rows);
        } catch (\Throwable $error) {
            \safeError($error);
            http_response_code(503);
            header('Retry-After: 60');
            $vm = LecturerDirectoryViewModel::page([], true);
        }
        header('Cache-Control: no-store');
        $vm['content'] = View::render('lecturers/index', $vm);
        echo View::render('layouts/public', $vm);
    }
}
