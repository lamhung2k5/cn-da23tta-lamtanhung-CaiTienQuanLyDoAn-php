<?php
/**
 * TRANG TRỢ GIÚP - REDESIGNED THEO INDEX.PHP
 */

require_once 'bootstrap.php';

// Nếu đã đăng nhập, chuyển đến dashboard theo vai trò
if (isLoggedIn()) {
    switch ($_SESSION['vai_tro']) {
        case ROLE_GIANG_VIEN:
            redirect('giang_vien/dashboard.php');
            break;
        case ROLE_SINH_VIEN:
            redirect('sinh_vien/dashboard.php');
            break;
        case ROLE_LANH_DAO:
            redirect('lanh_dao/dashboard.php');
            break;
        default:
            redirect('auth/login.php');
    }
}

(new App\Controllers\InfoPageController())->help();
