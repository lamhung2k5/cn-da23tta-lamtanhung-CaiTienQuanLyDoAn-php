<?php
require_once __DIR__ . '/../bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { securityDeny(405, 'Trang này chỉ cung cấp hướng dẫn liên hệ.'); }
$support = PasswordSupport::settings();
?>
<!doctype html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Hỗ trợ quên mật khẩu</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container py-4" style="max-width:800px"><article class="card shadow-sm"><div class="card-body p-4" style="overflow-wrap:anywhere">
    <h1 class="h3">Quên mật khẩu?</h1>
    <p>Hệ thống sử dụng tài khoản do trường cấp. Bạn cần liên hệ bộ phận phụ trách để xác minh danh tính và nhận mật khẩu tạm.</p>
    <p><?= nl2br(e($support['huong_dan'])) ?></p>
    <?php if ($support['email']): ?><p>Email: <a href="mailto:<?= e($support['email']) ?>"><?= e($support['email']) ?></a></p><?php endif; ?>
    <?php if ($support['dien_thoai']): ?><p>Điện thoại: <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $support['dien_thoai'])) ?>"><?= e($support['dien_thoai']) ?></a></p><?php endif; ?>
    <ol><li>Cung cấp mã sinh viên và email trường khi liên hệ. Giảng viên dùng mã giảng viên và email tài khoản của mình.</li><li>Bộ phận phụ trách xác minh danh tính trước khi cấp mật khẩu tạm qua kênh đã xác minh.</li><li>Đăng nhập bằng mật khẩu tạm, đổi sang mật khẩu riêng rồi đăng nhập lại.</li></ol>
    <p class="text-muted">Không gửi mật khẩu cũ hoặc mật khẩu mới cho người hỗ trợ. Trang này không nhận yêu cầu trực tuyến và không tự gửi email.</p>
    <a href="login.php" class="btn btn-primary">Quay lại đăng nhập</a>
</div></article></main></body></html>
