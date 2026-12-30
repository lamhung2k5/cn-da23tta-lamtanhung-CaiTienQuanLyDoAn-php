<?php if (!hasRole(ROLE_LANH_DAO)) { securityDeny(); } ?>
<?php $securityFormState = $_SESSION['account_security_form'] ?? []; unset($_SESSION['account_security_form']); ?>
<div class="card mt-4">
    <div class="card-header">Khóa, mở khóa và cấp lại mật khẩu</div>
    <div class="card-body">
        <p class="text-muted">Trước khi cấp lại mật khẩu, hãy xác minh danh tính qua mã sinh viên/mã giảng viên và kênh liên hệ chính thức. Chuyển mật khẩu tạm qua kênh đã xác minh; người nhận bắt buộc đổi mật khẩu khi đăng nhập.</p>
        <form method="POST" action="xu_ly_tai_khoan.php"><?= csrf_field() ?>

            <label class="form-label" for="security-user">Tài khoản</label>
            <select class="form-select mb-3" name="user_id" id="security-user" required>
                <?php foreach ($danhSachNguoiDung as $account): ?>
                    <option value="<?= (int)$account['id'] ?>" <?= (string)$account['id'] === ($securityFormState['user_id'] ?? '') ? 'selected' : '' ?>><?= e($account['ho_ten'] . ' — ' . $account['email']) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="form-label" for="security-action">Thao tác</label>
            <select class="form-select mb-3" name="action" id="security-action" required>
                <option value="set_status" <?= ($securityFormState['action'] ?? '') === 'set_status' ? 'selected' : '' ?>>Đổi trạng thái</option>
                <option value="reset_password" <?= ($securityFormState['action'] ?? '') === 'reset_password' ? 'selected' : '' ?>>Cấp lại mật khẩu</option>
            </select>
            <label class="form-label" for="security-status">Trạng thái khi đổi</label>
            <select class="form-select mb-3" name="status" id="security-status">
                <option value="inactive" <?= ($securityFormState['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Khóa</option><option value="active" <?= ($securityFormState['status'] ?? '') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
            </select>
            <label class="form-label" for="security-new-password">Mật khẩu mới khi cấp lại (8–72 byte)</label>
            <input class="form-control mb-3" id="security-new-password" type="password" name="new_password" autocomplete="new-password" maxlength="72">
            <label class="form-label" for="security-confirm-password">Nhập lại mật khẩu mới</label>
            <input class="form-control mb-3" id="security-confirm-password" type="password" name="confirm_password" autocomplete="new-password" maxlength="72">
            <label class="form-label" for="security-current-password">Mật khẩu hiện tại của Lãnh đạo để xác nhận</label>
            <input class="form-control mb-3" id="security-current-password" type="password" name="current_password" autocomplete="current-password" required>
            <button class="btn btn-primary" type="submit">Xác nhận cập nhật</button>
        </form>
    </div>
</div>
