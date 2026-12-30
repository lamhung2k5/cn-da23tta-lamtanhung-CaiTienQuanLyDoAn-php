<?php if (!defined('ROOT_PATH')) { http_response_code(404); exit; } $passwordSupport = PasswordSupport::settings(); ?>
<section class="card mb-4" id="ho-tro-mat-khau"><div class="card-body">
    <h4>Kênh hỗ trợ quên mật khẩu</h4>
    <p class="text-muted">Thông tin này hiển thị công khai ở trang đăng nhập. Chỉ nhập kênh liên hệ chính thức của bộ phận phụ trách.</p>
    <form method="POST" action="xu_ly_ho_tro_mat_khau.php" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-6"><label class="form-label" for="support-email">Email hỗ trợ</label><input type="email" name="email" id="support-email" class="form-control" maxlength="254" value="<?= e($passwordSupport['email']) ?>"></div>
        <div class="col-md-6"><label class="form-label" for="support-phone">Điện thoại hỗ trợ</label><input type="text" name="dien_thoai" id="support-phone" class="form-control" maxlength="40" value="<?= e($passwordSupport['dien_thoai']) ?>"></div>
        <div class="col-12"><label class="form-label" for="support-instructions">Hướng dẫn liên hệ</label><textarea id="support-instructions" name="huong_dan" rows="3" maxlength="2000" class="form-control"><?= e($passwordSupport['huong_dan']) ?></textarea></div>
        <div class="col-12"><button class="btn btn-primary">Lưu kênh hỗ trợ</button> <a href="../auth/ho_tro_mat_khau.php" class="btn btn-outline-secondary" target="_blank">Xem hướng dẫn công khai</a></div>
    </form>
</div></section>
