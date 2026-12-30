<?php
require_once __DIR__ . '/../bootstrap.php';
requireRole(ROLE_SINH_VIEN);
requirePost();
$id = filter_var($_POST['dang_ky_id'] ?? null, FILTER_VALIDATE_INT);
$result = $id > 0 ? (new DangKyDeTaiModel())->xoaDangKyAnToan($id, true, false, true) : ['success'=>false,'message'=>'Yêu cầu không hợp lệ.'];
setFlashMessage($result['success'] ? 'success' : 'error', $result['message']);
redirect('sinh_vien/de_tai_cua_toi.php');
