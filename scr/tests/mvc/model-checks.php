<?php
if (PHP_SAPI !== 'cli' || getenv('MVC_TEST_MODE') !== '1' || getenv('DB_NAME') !== 'qldt_mvc_test') exit(1);
require dirname(__DIR__, 2) . '/bootstrap.php';
$checks=0;
function check($condition, $name) { global $checks; if (!$condition) throw new RuntimeException($name); $checks++; }
$model=new ThongBaoModel();
check($model->countPublicAnnouncements()===13,'Public count excludes private and inactive');
check(count($model->publicAnnouncementsPage(5))===5,'Preview limited');
check(count($model->publicAnnouncementsPage(10,10))===3,'Pagination');
check(!array_intersect(array_column($model->publicAnnouncementsPage(100),'tieu_de'),['PRIVATE_MUST_NOT_LEAK','HIDDEN_MUST_NOT_LEAK','FUTURE_MUST_NOT_LEAK','EXPIRED_MUST_NOT_LEAK']),'Visibility filter');
check($model->getPublicAnnouncement($model->publicAnnouncementsPage(1)[0]['id'])!==null,'Detail policy unchanged');
$settings=(new DangKyThoiGian())->settings();
$start=DangKyThoiGian::timestamp($settings['dang_ky_csn_bat_dau']);$end=DangKyThoiGian::timestamp($settings['dang_ky_csn_ket_thuc']);
$window=new DangKyThoiGian();
foreach ([[$start-1,'before'],[$start,'open'],[$end,'open'],[$end+1,'closed']] as [$now,$state]) check($window->status('co_so_nganh',$now)['state']===$state,'Inclusive boundary '.$state);
$db=Database::getInstance()->getConnection();
$db->beginTransaction();
try {
 (new CaiDatModel())->setValue('cho_phep_dang_ky','0');
 check((new DangKyThoiGian())->status('co_so_nganh',$end+1)['state']==='paused','Paused precedence after close');
 (new CaiDatModel())->setValue('dang_ky_csn_bat_dau','invalid');
 check((new DangKyThoiGian())->status('co_so_nganh')['state']==='unconfigured','Invalid schedule');
} finally { $db->rollBack(); }
try { \App\Core\View::render('../../config/local',[]); throw new RuntimeException('View traversal accepted'); } catch (InvalidArgumentException $expected) { $checks++; }
$data=(new \App\Services\LandingPageService())->data();
check(count($data['announcements'])===5&&$data['total']===13,'Service bounded preview and exact total');
check(count($data['schedules'])===2&&str_contains($data['schedules'][0]['open'],'+07:00'),'Offset schedule data');
check(!str_contains(json_encode($data['announcements']),'<svg'),'Summary plain text');
echo "PASS $checks model/view-contract checks\n";
