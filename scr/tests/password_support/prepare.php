<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('LOCAL_DB_NAME=qldt_password_test');
$root = dirname(__DIR__, 2);
$db = new PDO('mysql:host=test-db;port=3306;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_password_test'")->fetchColumn()) { throw new RuntimeException('Test database exists; refusing overwrite.'); }
$db->exec('CREATE DATABASE qldt_password_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->exec('USE qldt_password_test');
foreach (['schema.sql','seed.sql'] as $file) { $db->exec(file_get_contents($root . '/database/' . $file)); }
require $root . '/bootstrap.php';
$m = new NguoiDungModel(); $checks = 0;
function passwordCheck($condition, $label) { global $checks; if (!$condition) { throw new RuntimeException($label); } ++$checks; echo "PASS: $label\n"; }
$login = $m->login('sv1@example.test','BaselineDemo!2026');
passwordCheck($login['success'] && !$login['user']['bat_buoc_doi_mat_khau'], 'Existing accounts are not forced by default');
$db->exec('UPDATE nguoi_dung SET bat_buoc_doi_mat_khau=1 WHERE id=1');
$login = $m->login('sv1@example.test','BaselineDemo!2026');
passwordCheck($login['success'] && $login['user']['bat_buoc_doi_mat_khau'], 'Login carries persisted forced-change state');
$_SESSION = ['user_id'=>1,'auth_fingerprint'=>$login['user']['auth_fingerprint']];
passwordCheck(!$m->changePassword(1,'WrongPassword!','ModelNew!2026')['success'], 'Wrong current password rejected');
passwordCheck(!$m->changePassword(1,'BaselineDemo!2026','BaselineDemo!2026')['success'], 'Same password rejected');
passwordCheck(!$m->changePassword(1,'BaselineDemo!2026',str_repeat('x',73))['success'], 'Overlong password rejected');
passwordCheck(!$m->changePassword(2,'BaselineDemo!2026','ModelNew!2026')['success'], 'Cannot change another user password');
passwordCheck((int)$m->findById(1)['bat_buoc_doi_mat_khau'] === 1, 'Failed changes retain forced flag');
passwordCheck($m->changePassword(1,'BaselineDemo!2026','ModelNew!2026')['success'], 'Successful password change');
$row = $m->findById(1);
passwordCheck((int)$row['bat_buoc_doi_mat_khau'] === 0 && password_verify('ModelNew!2026',$row['mat_khau']) && $row['mat_khau'] !== 'ModelNew!2026', 'Change clears flag and stores hash');
passwordCheck(!$m->login('sv1@example.test','BaselineDemo!2026')['success'] && $m->login('sv1@example.test','ModelNew!2026')['success'], 'Old password fails and new password authenticates');
passwordCheck(!$m->changePassword(1,'ModelNew!2026','AnotherNew!2026')['success'], 'Stale session cannot change password after invalidation');
$defaults = PasswordSupport::settings();
passwordCheck($defaults['email'] === '' && $defaults['dien_thoai'] === '' && $defaults['huong_dan'] !== '', 'No invented support contacts');
foreach ([['email'=>'not-email'], ['dien_thoai'=>'javascript:alert(1)'], ['email'=>['bad']]] as $bad) {
    $rejected = false; try { PasswordSupport::validate($bad); } catch (DomainException $error) { $rejected = true; }
    passwordCheck($rejected, 'Invalid support configuration rejected');
}
$db->exec(file_get_contents($root . '/database/migrations/004_bat_buoc_doi_mat_khau.sql'));
passwordCheck((int)$m->findById(1)['bat_buoc_doi_mat_khau'] === 0, 'Migration rerun preserves flag');
$stmt = $db->prepare('UPDATE nguoi_dung SET mat_khau=?,bat_buoc_doi_mat_khau=0 WHERE id=1');
$stmt->execute([hashPassword('BaselineDemo!2026')]);
echo "$checks model checks passed; synthetic fixture ready.\n";
