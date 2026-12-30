<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('LOCAL_DB_NAME=qldt_modes_test');
$root = dirname(__DIR__, 2);
$db = new PDO('mysql:host=test-db;port=3306;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_modes_test'")->fetchColumn()) { throw new RuntimeException('Test DB exists; refusing overwrite.'); }
$db->exec('CREATE DATABASE qldt_modes_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->exec('USE qldt_modes_test');
foreach (['schema.sql','seed.sql'] as $file) { $db->exec(file_get_contents($root . '/database/' . $file)); }
require $root . '/bootstrap.php';
$m = new DangKyDeTaiModel(); $settings = new CaiDatModel(); $checks = 0;
function modeCheck($condition, $label) { global $checks; if (!$condition) { throw new RuntimeException($label); } ++$checks; echo "PASS: $label\n"; }
function actor($email) { $r=(new NguoiDungModel())->login($email,'BaselineDemo!2026'); if (!$r['success']) { throw new RuntimeException('Fixture login'); } $_SESSION=$r['user']+['user_id'=>$r['user']['id']]; }
function inputModes($csn,$cn) { $data=['xac_nhan'=>'1']; foreach (RegistrationPolicy::KEYS as $type=>$key) { $data[$key]=$type==='co_so_nganh'?$csn:$cn; $data['cu_'.$key]=RegistrationPolicy::mode($type); } return $data; }
function expectModeFailure($data,$label) { $failed=false;try { RegistrationPolicy::changeModes($data); } catch (DomainException $e) { $failed=true; } modeCheck($failed,$label); }
foreach (['csn','cn'] as $type) { $settings->setValue('dang_ky_'.$type.'_bat_dau','2000-01-01 00:00:00'); $settings->setValue('dang_ky_'.$type.'_ket_thuc','2100-01-01 00:00:00'); }
modeCheck(RegistrationPolicy::mode('co_so_nganh')==='direct' && RegistrationPolicy::mode('chuyen_nganh')==='direct','Both modes default to direct');
actor('sv1@example.test');
modeCheck($m->dangKyDeTai(1,1)['success'],'Direct registration succeeds immediately');
$r=$m->findOneBy(['sinh_vien_id'=>1,'de_tai_id'=>1]);
modeCheck($r['trang_thai']==='da_duyet' && $r['co_che_dang_ky']==='direct','Direct status and mode snapshot persisted');
actor('sv2@example.test');
modeCheck(!$m->dangKyDeTai(2,1)['success'],'Full direct topic rejects second student');
actor('ld1@example.test');
expectModeFailure(inputModes('manual','direct'),'Cannot change mode while registration is open');
$settings->setValue('cho_phep_dang_ky','0');
RegistrationPolicy::changeModes(inputModes('manual','direct'));
modeCheck(RegistrationPolicy::mode('co_so_nganh')==='manual' && RegistrationPolicy::mode('chuyen_nganh')==='direct','Modes independent by type');
modeCheck($m->findById($r['id'])['trang_thai']==='da_duyet','Mode change preserves confirmed registration');
$db->exec('DELETE FROM dang_ky_de_tai');$db->exec('UPDATE de_tai SET so_luong_da_dang_ky=0');
$settings->setValue('cho_phep_dang_ky','1');
actor('sv1@example.test');
modeCheck($m->dangKyDeTai(1,1)['success'],'Manual request accepted');
$first=$m->findOneBy(['sinh_vien_id'=>1,'de_tai_id'=>1]);
modeCheck($first['trang_thai']==='cho_duyet' && $first['co_che_dang_ky']==='manual' && $first['ngay_duyet']===null,'Manual request not approved');
modeCheck(!$m->dangKyDeTai(1,5)['success'],'One pending request per type across lecturers');
actor('sv2@example.test');
modeCheck($m->dangKyDeTai(2,1)['success'],'Multiple students may request the same topic');
$second=$m->findOneBy(['sinh_vien_id'=>2,'de_tai_id'=>1]);
modeCheck((int)$m->queryOne('SELECT so_luong_da_dang_ky FROM de_tai WHERE id=1')['so_luong_da_dang_ky']===0,'Pending requests do not consume a seat');
$context=(new DeTaiQuanTamModel())->registrationContext(2);
modeCheck(isset($context['pending_types']['co_so_nganh']) && empty($context['types']['co_so_nganh']),'Pending context distinct from confirmed');
modeCheck(DeTaiQuanTamService::followRestriction('co_so_nganh',$context)==='','Pending does not disable following');
actor('ld1@example.test');$settings->setValue('cho_phep_dang_ky','0');
expectModeFailure(inputModes('direct','direct'),'Pending requests block mode change even while closed');
actor('sv1@example.test');
modeCheck(!$m->xoaDangKyAnToan($second['id'],true,false,true)['success'],'Cannot withdraw another student request');
modeCheck($m->xoaDangKyAnToan($first['id'],true,false,true)['success'],'Own request can be withdrawn after closing');
$settings->setValue('cho_phep_dang_ky','1');
modeCheck($m->dangKyDeTai(1,1)['success'],'Withdrawn request may be resubmitted while open');
$first=$m->findOneBy(['sinh_vien_id'=>1,'de_tai_id'=>1]);
actor('gv2@example.test');
modeCheck(!$m->duyetSinhVien($first['id'],4)['success'],'Other lecturer cannot approve');
actor('gv1@example.test');$settings->setValue('cho_phep_dang_ky','0');
modeCheck($m->duyetSinhVien($first['id'],3)['success'],'Lecturer may approve after registration closes');
modeCheck($m->findById($second['id'])['trang_thai']==='tu_choi' && $m->findById($second['id'])['ly_do_tu_choi']!=='','Competing requests automatically rejected with reason');
modeCheck((int)$m->queryOne('SELECT so_luong_da_dang_ky FROM de_tai WHERE id=1')['so_luong_da_dang_ky']===1,'Approval counts exactly one seat');
$noticeCount=(int)$db->query('SELECT COUNT(*) FROM thong_bao WHERE nguoi_nhan_id IN (1,2)')->fetchColumn();
$repeat=$m->duyetSinhVien($first['id'],3);
modeCheck($repeat['success'] && !$repeat['changed'] && $noticeCount===(int)$db->query('SELECT COUNT(*) FROM thong_bao WHERE nguoi_nhan_id IN (1,2)')->fetchColumn(),'Repeated approval does not duplicate counters or notifications');
actor('sv1@example.test');
modeCheck(!$m->xoaDangKyAnToan($first['id'],true,false,true)['success'],'Confirmed topic cannot be withdrawn');
actor('ld1@example.test');RegistrationPolicy::changeModes(inputModes('direct','direct'));
modeCheck($m->findById($first['id'])['trang_thai']==='da_duyet','Switch back preserves approval');
expectModeFailure(array_replace(inputModes('manual','direct'),['xac_nhan'=>'0']),'Explicit change confirmation required');
expectModeFailure(array_replace(inputModes('manual','direct'),['cu_dang_ky_csn_co_che'=>'manual']),'Stale settings form rejected');
RegistrationPolicy::changeModes(inputModes('manual','direct'));$settings->setValue('cho_phep_dang_ky','1');
actor('sv2@example.test');modeCheck($m->dangKyDeTai(2,5)['success'],'Losing student may request another available topic');
$pending=$m->findOneBy(['sinh_vien_id'=>2,'de_tai_id'=>5]);
actor('gv2@example.test');modeCheck($m->tuChoiSinhVien($pending['id'],'Chưa phù hợp')['success'],'Lecturer can explicitly reject with reason');
actor('sv2@example.test');modeCheck($m->dangKyDeTai(2,5)['success'],'Rejected request can be retried without duplicate key');
modeCheck($m->findById($pending['id'])['ly_do_tu_choi']===null,'Retry clears previous rejection details');
$db->exec(file_get_contents($root.'/database/migrations/005_co_che_dang_ky.sql'));
modeCheck(RegistrationPolicy::mode('co_so_nganh')==='manual' && $m->findById($pending['id'])['trang_thai']==='cho_duyet','Migration rerun preserves mode and pending state');
echo "$checks model checks passed.\n";
