<?php
// Isolated rendering/controller contract: no bootstrap, session or database access.
define('ROOT_PATH', dirname(__DIR__, 2) . '/');
define('BASE_URL', 'http://localhost:8082/');
define('ROLE_LANH_DAO', 'leader');
require ROOT_PATH . 'helpers/ThongBaoPolicy.php';
require ROOT_PATH . 'app/Core/Asset.php';
require ROOT_PATH . 'app/Core/View.php';
require ROOT_PATH . 'app/ViewModels/AnnouncementDetailViewModel.php';
require ROOT_PATH . 'app/Controllers/AnnouncementController.php';
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function js($v) { return json_encode($v, JSON_HEX_TAG); }
function getMenuLinks() { return []; }
function generateCSRF() { return 'test-only'; }
function hasRole($role) { return $GLOBALS['leader']; }
function securityDeny($code, $message) { http_response_code($code); throw new RuntimeException('denied'); }
class ThongBaoModel {
    public function getPublicAnnouncement($id, $preview) {
        $r = $GLOBALS['row'];
        return $id === 42 && !$r['personal'] && ($preview || ThongBaoPolicy::state($r) === 'active') ? $r : null;
    }
}
$checks = 0;
function check($ok, $label) { global $checks; if (!$ok) throw new RuntimeException($label); ++$checks; }
$base = ['tieu_de'=>'Tiêu đề <script>bad()</script>', 'noi_dung'=>"Dòng 1\n\n<script>bad()</script> & giữ nguyên", 'created_at'=>'2026-12-09 09:00:00', 'trang_thai'=>'mo', 'ngay_bat_dau'=>null, 'ngay_ket_thuc'=>null, 'personal'=>false];
foreach (['active', 'hidden', 'scheduled', 'expired', 'personal'] as $state) {
    foreach ([false, true] as $leader) foreach ([false, true] as $requested) {
        $row = $base;
        if ($state === 'hidden') $row['trang_thai'] = 'khoa';
        if ($state === 'scheduled') $row['ngay_bat_dau'] = date('Y-m-d', strtotime('+1 day'));
        if ($state === 'expired') $row['ngay_ket_thuc'] = date('Y-m-d', strtotime('-1 day'));
        if ($state === 'personal') $row['personal'] = true;
        $_SERVER['REQUEST_METHOD']='GET'; $_GET=['id'=>'42', 'preview'=>$requested?'1':'0']; http_response_code(200);
        ob_start(); (new App\Controllers\AnnouncementController())->show(); $html=ob_get_clean();
        $allowed=$state!=='personal' && ($state==='active' || ($leader && $requested));
        check(http_response_code()===($allowed?200:404), "$state status");
        check(substr_count($html, '<h1')===1, "$state single heading");
        check(!str_contains($html, '<script>bad()'), "$state escaping");
        check(str_contains($html, 'article-preview-section')===($allowed && $leader && $requested), "$state preview boundary");
        if ($allowed) {
            check(str_contains($html, e($row['noi_dung'])), "$state unchanged plain text");
            check(!str_contains($html,'landing-data') && !str_contains($html,'article-detail-test'), "$state no fixture/calendar");
        }
    }
}
$_SERVER['REQUEST_METHOD']='POST';
try { (new App\Controllers\AnnouncementController())->show(); throw new RuntimeException('POST accepted'); }
catch (RuntimeException $e) { check($e->getMessage()==='denied' && http_response_code()===405, 'GET only'); }
echo "PASS: $checks isolated controller/view checks\n";
