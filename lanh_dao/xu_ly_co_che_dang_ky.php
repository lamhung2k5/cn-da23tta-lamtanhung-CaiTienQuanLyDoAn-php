<?php
require_once __DIR__ . '/../bootstrap.php';
requireRole(ROLE_LANH_DAO);
requirePost();
try {
    RegistrationPolicy::changeModes($_POST);
    setFlashMessage('success', 'Đã lưu cơ chế đăng ký. Các đề tài đã được xác nhận giữ nguyên.');
} catch (Throwable $error) {
    setFlashMessage('error', $error instanceof DomainException ? $error->getMessage() : safeError($error));
}
redirect('lanh_dao/cai_dat_thong_so.php#tab-dang-ky');
