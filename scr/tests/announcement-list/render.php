<?php
// Exercise real controller/service/view code with an in-memory model; no database writes.
define('ROOT_PATH', dirname(__DIR__, 2) . '/');
define('BASE_URL', 'http://localhost:8082/');
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function js($v) { return json_encode($v, JSON_HEX_TAG); }
function generateCSRF() { return 'test-only'; }
function getMenuLinks() { return []; }
function safeError($e) {}
function securityDeny($code, $message) { http_response_code($code); throw new RuntimeException('denied'); }
class ThongBaoModel {
    public function countPublicAnnouncements() { if ($GLOBALS['failure']) throw new RuntimeException('PRIVATE_DATABASE_ERROR'); return $GLOBALS['total']; }
    public function publicAnnouncementsPage($limit, $offset) {
        $rows=[];
        for ($i=$offset; $i<min($offset+$limit,$GLOBALS['total']); $i++) $rows[]=['id'=>$i+1,'tieu_de'=>'Thông báo <script>bad()</script>','noi_dung'=>'Tóm tắt & nội dung','created_at'=>'2026-12-10 09:00:00'];
        return $rows;
    }
}
class DangKyThoiGian {
    public function status($type,$now) { return ['state'=>'unconfigured','label'=>'Chưa thiết lập','can_register'=>false]; }
    public static function timestamp($date) { return null; }
}
class RegistrationPolicy { public static function mode($type) { return 'auto'; } }
foreach (['Core/Asset','Core/View','ViewModels/LandingViewModel','ViewModels/PaginationViewModel','Services/LandingPageService','Controllers/HomeController'] as $file) require ROOT_PATH.'app/'.$file.'.php';
$checks=0;
function check($condition,$label) { global $checks; if (!$condition) throw new RuntimeException($label); ++$checks; }
$_SERVER['REQUEST_METHOD']='GET'; $failure=false;
foreach ([0,7,24,397] as $total) foreach (['1','2','3','20','999','-1','abc'] as $requested) {
    $_GET=['page'=>$requested]; http_response_code(200);
    ob_start(); (new App\Controllers\HomeController())->announcements(); $html=ob_get_clean();
    $pages=max(1,(int)ceil($total/10)); $page=min(max(1,(int)$requested),$pages); $count=min(10,max(0,$total-($page-1)*10));
    check(http_response_code()===200,'Available status');
    check(substr_count($html,'class="announcement-list-item"')===$count,'Server-side page slice');
    check(str_contains($html,"$count / $total thông báo"),'Current count / total');
    check(str_contains($html,'class="institutional-pagination"')===($pages>1),'Pagination only for multiple pages');
    check(!str_contains($html,'landing-data')&&!str_contains($html,'announcement-list.js')&&!str_contains($html,'article-sample-note'),'No fixture/calendar/sample label');
    check(!str_contains($html,'<script>bad()')&&substr_count($html,'<h1')===1,'Escaping and single heading');
    if ($pages>1) check(str_contains($html,'aria-current="page" aria-label="Trang '.$page.'"'),'Selected page');
    if ($total===0) check(str_contains($html,'Chưa có thông báo'),'Empty state');
}
$failure=true;$_GET=[];http_response_code(200);
ob_start();(new App\Controllers\HomeController())->announcements();$html=ob_get_clean();
check(http_response_code()===503,'Unavailable HTTP status preserved');
check(str_contains($html,'Chưa thể tải thông báo')&&!str_contains($html,'Chưa có thông báo'),'Unavailable differs from empty');
check(!str_contains($html,'announcement-list-summary')&&!str_contains($html,'PRIVATE_DATABASE_ERROR'),'No fake count or private error');
foreach ([1,2,7,8,40] as $pages) for($page=1;$page<=$pages;$page++) {
    $vm=App\ViewModels\PaginationViewModel::create($page,$pages,BASE_URL.'thong_bao_cong_khai.php');
    $selected=array_values(array_filter($vm['items'],static fn($i)=>!$i['gap']&&$i['current']));
    check(count($selected)===1&&$selected[0]['number']===$page,'Exactly one selected page');
    check(($vm['previous']===null)===($page===1)&&($vm['next']===null)===($page===$pages),'Pagination endpoints');
}
echo "PASS: $checks controller/service/view checks (no database access)\n";
