<?php
require_once __DIR__ . '/../bootstrap.php';
requireRole(ROLE_LANH_DAO);
requirePost();
$db = Database::getInstance()->getConnection();
try {
    $values = PasswordSupport::validate($_POST);
    $db->beginTransaction();
    foreach ($values as $field=>$value) { (new CaiDatModel())->setValue('ho_tro_mat_khau_' . $field, $value); }
    auditSecurity('settings.password_support');
    $db->commit();
    setFlashMessage('success', 'Đã lưu kênh hỗ trợ quên mật khẩu.');
} catch (Throwable $error) {
    if ($db->inTransaction()) { $db->rollBack(); }
    setFlashMessage('error', $error instanceof DomainException ? $error->getMessage() : safeError($error));
}
redirect('lanh_dao/cai_dat_thong_so.php#ho-tro-mat-khau');
