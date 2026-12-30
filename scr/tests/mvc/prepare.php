<?php
// Test fixture may mutate ONLY the disposable compose database.
if (PHP_SAPI !== 'cli' || getenv('MVC_TEST_MODE') !== '1' || getenv('DB_NAME') !== 'qldt_mvc_test') { exit(1); }
require dirname(__DIR__, 2) . '/bootstrap.php';
$db = Database::getInstance()->getConnection();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'qldt_mvc_test') { throw new RuntimeException('Wrong test DB.'); }
$db->exec('DELETE FROM thong_bao');
$stmt = $db->prepare("INSERT INTO thong_bao (nguoi_nhan_id,tieu_de,noi_dung,ngay_bat_dau,ngay_ket_thuc,trang_thai) VALUES (?,?,?,?,?,?)");
for ($i=0;$i<12;$i++) $stmt->execute([null, 'MVC public '.$i, '<script>alert(1)</script> Nội dung kiểm thử & "dài"', null, null, 'mo']);
$stmt->execute([1, 'PRIVATE_MUST_NOT_LEAK', 'Private', null, null, 'mo']);
$stmt->execute([null, 'HIDDEN_MUST_NOT_LEAK', 'Hidden', null, null, 'khoa']);
$stmt->execute([null, 'FUTURE_MUST_NOT_LEAK', 'Future', '2099-01-01', null, 'mo']);
$stmt->execute([null, 'EXPIRED_MUST_NOT_LEAK', 'Expired', null, '2000-01-01', 'mo']);
$stmt->execute([null, '<img src=x onerror=alert(1)>', '<svg onload=alert(1)>', null, null, 'mo']);
echo "Prepared synthetic public/private/visibility fixtures.\n";
