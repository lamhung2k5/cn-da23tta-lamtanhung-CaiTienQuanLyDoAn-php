<?php

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function js($value, $flags = 0) {
    return json_encode($value, $flags | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function safeCsvRow($row) {
    return array_map(function ($value) {
        return is_string($value) && preg_match('/^[=+@\-\t\r\n]/', $value) ? "'" . $value : $value;
    }, $row);
}

function securityStorageDirectory() {
    // Test databases must not invalidate real sessions or share login throttles.
    return ROOT_PATH . 'storage/security/' . hash('sha256', DB_HOST . ':' . DB_PORT . '/' . DB_NAME);
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(generateCSRF()) . '">';
}

function safeHref($value) {
    $value = trim((string)$value);
    if ($value === '' || preg_match('/[\x00-\x20\\\\]/', $value)) { return '#'; }
    $scheme = parse_url($value, PHP_URL_SCHEME);
    if ($scheme !== null && $scheme !== false && !in_array(strtolower($scheme), ['http','https','mailto'], true)) { return '#'; }
    if (strpos($value, '//') === 0) { return '#'; }
    return $value;
}

function accountSessionFingerprint($user) {
    $versionFile = securityStorageDirectory() . '/account-' . (int)$user['id'] . '.version';
    $version = is_file($versionFile) ? file_get_contents($versionFile) : '';
    return hash('sha256', $user['mat_khau'] . '|' . $user['vai_tro_id'] . '|' . $version);
}

function invalidateAccountSessions($id) {
    $directory = securityStorageDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) { throw new RuntimeException('Security directory unavailable.'); }
    if (file_put_contents($directory . '/account-' . (int)$id . '.version', bin2hex(random_bytes(32)), LOCK_EX) === false) {
        throw new RuntimeException('Cannot invalidate account sessions.');
    }
}

function securityRequestPath() {
    $path = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $root = str_replace('\\', '/', ROOT_PATH);
    return strpos($path, $root) === 0 ? substr($path, strlen($root)) : '';
}

function securityWantsJson() {
    return strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest') === 0
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
        || in_array(securityRequestPath(), ['lanh_dao/xu_ly_phan_cong.php','lanh_dao/xu_ly_phan_cong_cham.php','sinh_vien/xoa_dang_ky.php'], true);
}

function securityHtmlNavigation() {
    return !securityWantsJson() && stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false;
}

function securityFormReturnPage() {
    // Application-owned destinations only. Never trust Referer, return_to or next URLs.
    $pages = [
        'auth/login.php'=>'auth/login.php', 'change_password.php'=>'change_password.php', 'settings.php'=>'change_password.php', 'edit-profile.php'=>'edit-profile.php',
        'auth/import_sinh_vien.php'=>'auth/import_sinh_vien.php', 'auth/import_giang_vien.php'=>'auth/import_giang_vien.php',
        'thong_bao.php'=>'thong_bao.php',
        'lanh_dao/xu_ly_tai_khoan.php'=>'lanh_dao/quan_ly_nguoi_dung.php',
        'lanh_dao/xu_ly_tao_nguoi_dung.php'=>'lanh_dao/quan_ly_nguoi_dung.php',
        'lanh_dao/cau_hinh_menu.php'=>'lanh_dao/cau_hinh_menu.php',
        'lanh_dao/anh_trang_chu.php'=>'lanh_dao/anh_trang_chu.php',
        'lanh_dao/quan_ly_thong_bao.php'=>'lanh_dao/quan_ly_thong_bao.php',
        'lanh_dao/quan_ly_noi_dung_do_an.php'=>'lanh_dao/quan_ly_noi_dung_do_an.php',
        'lanh_dao/xu_ly_cai_dat.php'=>'lanh_dao/cai_dat_thong_so.php',
        'lanh_dao/xu_ly_cai_dat_dang_ky.php'=>'lanh_dao/cai_dat_thong_so.php',
        'lanh_dao/xu_ly_co_che_dang_ky.php'=>'lanh_dao/cai_dat_thong_so.php',
        'lanh_dao/xu_ly_ho_tro_mat_khau.php'=>'lanh_dao/cai_dat_thong_so.php',
        'lanh_dao/xu_ly_gioi_thieu_giang_vien.php'=>'lanh_dao/gioi_thieu_giang_vien.php',
        'lanh_dao/xu_ly_duyet.php'=>'lanh_dao/duyet_de_tai.php',
        'sinh_vien/dang_ky_de_tai.php'=>'sinh_vien/danh_sach_de_tai.php',
        'sinh_vien/xu_ly_quan_tam.php'=>'sinh_vien/de_tai_quan_tam.php', 'sinh_vien/rut_yeu_cau.php'=>'sinh_vien/de_tai_cua_toi.php',
        'giang_vien/tao_de_tai.php'=>'giang_vien/tao_de_tai.php', 'giang_vien/sua_de_tai.php'=>'giang_vien/danh_sach_de_tai.php',
        'giang_vien/gui_duyet.php'=>'giang_vien/danh_sach_de_tai.php', 'giang_vien/xoa_de_tai.php'=>'giang_vien/danh_sach_de_tai.php',
        'giang_vien/xu_ly_duyet.php'=>'giang_vien/duyet_sinh_vien.php', 'giang_vien/xu_ly_duyet_hang_loat.php'=>'giang_vien/duyet_sinh_vien.php',
        'giang_vien/xu_ly_xoa_dang_ky.php'=>'giang_vien/duyet_sinh_vien.php', 'giang_vien/xoa_dang_ky_gv.php'=>'giang_vien/duyet_sinh_vien.php',
    ];
    return $pages[securityRequestPath()] ?? null;
}

function securityFormRedirect($page, $message, $freshSession = false) {
    if ($freshSession) {
        if (session_status() === PHP_SESSION_ACTIVE) { destroySecureSession(); }
        session_id(''); session_start(); session_regenerate_id(true);
    }
    setFlashMessage('error', $message);
    header('Location: ' . BASE_URL . $page, true, 303);
    exit;
}

function securityDeny($status = 403, $message = 'Bạn không có quyền thực hiện yêu cầu này.', $code = null) {
    $code = $code ?? ($status === 401 ? 'authentication_required' : 'request_rejected');
    if (securityWantsJson()) {
        $data = ['success'=>false, 'message'=>$message, 'code'=>$code];
        if ($status === 401) { $data['redirect'] = BASE_URL . 'auth/login.php'; }
        if ($code === 'password_change_required') { $data['redirect'] = BASE_URL . 'change_password.php'; }
        header('Cache-Control: no-store');
        jsonResponse($data, $status);
    }
    if (securityHtmlNavigation()) {
        $returnPage = securityFormReturnPage();
        if ($status === 401) { securityFormRedirect('auth/login.php', $message, true); }
        if ($code === 'password_change_required') { securityFormRedirect('change_password.php', $message); }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($status, [400,403,409,422], true) && $returnPage) {
            securityFormRedirect($returnPage, $message);
        }
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
        echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Không thể hoàn tất yêu cầu</title><body style="font-family:Arial,sans-serif;background:#f5f7fa;padding:24px"><main style="max-width:640px;margin:40px auto;padding:24px;background:white;border-radius:12px"><h1 style="font-size:24px">Không thể hoàn tất yêu cầu</h1><p>' . e($message) . '</p><p>Mã phản hồi: ' . (int)$status . '</p><a href="' . e(BASE_URL . ($returnPage ?? 'index.php')) . '">Quay lại</a> · <a href="' . e(BASE_URL . 'auth/login.php') . '">Đăng nhập</a></main></body></html>';
        exit;
    }
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $message;
    exit;
}

// Normal account-management form navigation gets a page and flash message.
// Fetch/API requests keep the existing error statuses instead of receiving HTML redirects.
function isAccountManagementHtmlPost() {
    $path = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && $path === str_replace('\\', '/', ROOT_PATH . 'lanh_dao/xu_ly_tai_khoan.php')
        && securityHtmlNavigation();
}

function accountManagementFormError($message, $login = false) {
    securityFormRedirect($login ? 'auth/login.php' : 'lanh_dao/quan_ly_nguoi_dung.php', $message, $login);
}

function requirePost() {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');
        securityDeny(405, 'Thao tác này yêu cầu phương thức POST.');
    }
}

function safeError($exception) {
    error_log(get_class($exception) . ': ' . $exception->getMessage());
    return 'Không thể hoàn tất yêu cầu. Vui lòng thử lại hoặc liên hệ Lãnh đạo.';
}

function auditSecurity($action, $targetId = null) {
    $directory = securityStorageDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Security audit directory unavailable.');
    }
    $entry = json_encode(['time' => date(DATE_ATOM), 'actor' => $_SESSION['user_id'] ?? null,
        'action' => $action, 'target' => $targetId], JSON_UNESCAPED_UNICODE);
    if (file_put_contents($directory . '/audit.log', $entry . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Security audit log unavailable.');
    }
}

function authenticateSchoolAccount($email, $password) {
    $email = strtolower(trim((string)$email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || !is_string($password) || strlen($password) > 1024) {
        return ['success' => false, 'message' => 'Tài khoản hoặc mật khẩu không hợp lệ.'];
    }
    $directory = securityStorageDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Login throttle unavailable.');
    }
    // IP is always locked first: blocked IPs cannot create unlimited account files.
    $keys = [hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'cli')) => 20,
        hash('sha256', 'account:' . $email) => 5];
    $handles = [];
    $states = [];
    try {
        foreach ($keys as $key => $limit) {
            $handle = fopen($directory . '/login-' . $key . '.json', 'c+');
            if (!$handle || !flock($handle, LOCK_EX)) {
                throw new RuntimeException('Cannot lock login throttle.');
            }
            $handles[$key] = $handle;
            $state = json_decode(stream_get_contents($handle), true);
            if (!is_array($state) || time() - ($state['start'] ?? 0) >= 900) {
                $state = ['start' => time(), 'failures' => 0];
            }
            $states[$key] = $state;
            if ($state['failures'] >= $limit) {
                return ['success' => false, 'message' => 'Đã vượt số lần đăng nhập. Vui lòng thử lại sau 15 phút.'];
            }
        }
        $result = (new NguoiDungModel())->login($email, $password);
        foreach ($handles as $key => $handle) {
            // Successful logins clear only their account counter, not shared IP failures.
            if (!$result['success']) {
                $states[$key]['failures']++;
            } elseif ($keys[$key] === 5) {
                $states[$key]['failures'] = 0;
            }
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode($states[$key]));
            fflush($handle);
        }
        if (!$result['success']) {
            $result['message'] = 'Tài khoản hoặc mật khẩu không hợp lệ. Liên hệ Lãnh đạo nếu cần hỗ trợ.';
        }
        return $result;
    } finally {
        foreach ($handles as $handle) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}

function validateSchoolSession() {
    if (!isLoggedIn()) { return; }
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare('SELECT nd.id, nd.email, nd.ho_ten, nd.mat_khau, nd.bat_buoc_doi_mat_khau, nd.trang_thai, nd.vai_tro_id, vt.ma_vai_tro FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE nd.id=?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    $fingerprint = $user ? accountSessionFingerprint($user) : '';
    if (!$user || $user['trang_thai'] !== 'active' || !isset($_SESSION['auth_fingerprint']) ||
        !hash_equals($_SESSION['auth_fingerprint'], $fingerprint) ||
        time() - ($_SESSION['login_time'] ?? 0) > SESSION_TIMEOUT) {
        destroySecureSession();
        if (securityHtmlNavigation()) { securityFormRedirect('auth/login.php', 'Phiên đăng nhập đã hết hạn hoặc không còn hợp lệ. Vui lòng đăng nhập lại để tiếp tục.', true); }
        if (securityWantsJson() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { securityDeny(401, 'Phiên đăng nhập không còn hợp lệ. Vui lòng đăng nhập lại.'); }
        redirect('auth/login.php');
    }
    $_SESSION['email'] = $user['email'];
    $_SESSION['bat_buoc_doi_mat_khau'] = (bool)$user['bat_buoc_doi_mat_khau'];
    $_SESSION['ho_ten'] = $user['ho_ten'];
    $_SESSION['vai_tro'] = $user['ma_vai_tro'];
    $_SESSION['vai_tro_id'] = $user['vai_tro_id'];
    $_SESSION['login_time'] = time();
}

function requireTopicOwner($topicId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare('SELECT dt.*, gv.nguoi_dung_id AS owner_id FROM de_tai dt JOIN giang_vien gv ON gv.id=dt.giang_vien_id WHERE dt.id=?');
    $stmt->execute([(int)$topicId]);
    $topic = $stmt->fetch();
    if (!$topic || (!hasRole(ROLE_LANH_DAO) && (int)$topic['owner_id'] !== (int)($_SESSION['user_id'] ?? 0))) {
        securityDeny();
    }
    return $topic;
}

function requireRegistrationOwner($registrationId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare('SELECT dk.*, gv.nguoi_dung_id AS owner_id FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN giang_vien gv ON gv.id=dt.giang_vien_id WHERE dk.id=?');
    $stmt->execute([(int)$registrationId]);
    $registration = $stmt->fetch();
    if (!$registration || (!hasRole(ROLE_LANH_DAO) && (int)$registration['owner_id'] !== (int)($_SESSION['user_id'] ?? 0))) {
        securityDeny();
    }
    return $registration;
}

function initializeSecurity() {
    if (PHP_SAPI === 'cli') { return; }
    set_exception_handler(function ($error) {
        $message = safeError($error);
        securityDeny(500, $message);
    });
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self'");
    if (IS_HTTPS && !DEVELOPMENT_MODE) { header('Strict-Transport-Security: max-age=31536000'); }
    if (isLoggedIn()) { header('Cache-Control: no-store'); }
    validateSchoolSession();
    if (isAccountManagementHtmlPost() && !isLoggedIn()) {
        accountManagementFormError('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại trước khi cập nhật tài khoản.', true);
    }
    $path = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
    $root = str_replace('\\', '/', ROOT_PATH);
    if (!empty($_SESSION['bat_buoc_doi_mat_khau']) && !in_array(substr($path, strlen($root)), ['change_password.php','auth/logout.php'], true)) {
        if (securityWantsJson() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { securityDeny(403, 'Bạn cần đổi mật khẩu được cấp lại trước khi thực hiện thao tác này.', 'password_change_required'); }
        redirect('change_password.php');
    }
    if (strpos($path, $root . 'lanh_dao/') === 0) { requireRole(ROLE_LANH_DAO); }
    if (strpos($path, $root . 'sinh_vien/') === 0) { requireRole(ROLE_SINH_VIEN); }
    if (strpos($path, $root . 'giang_vien/') === 0) {
        requireLogin();
        if (!in_array($_SESSION['vai_tro'], [ROLE_GIANG_VIEN, ROLE_LANH_DAO], true)) { securityDeny(); }
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!validateCSRF($token)) {
            securityDeny(403, 'Biểu mẫu không còn hợp lệ. Vui lòng tải lại trang, kiểm tra thông tin và nhập lại mật khẩu nếu có.', 'csrf_invalid');
        }
    }
}
