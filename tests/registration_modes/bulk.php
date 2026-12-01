<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/fixture.php';
$settings=new CaiDatModel();$settings->setValue('dang_ky_csn_co_che','manual');
$db=Database::getInstance()->getConnection();$model=new DangKyDeTaiModel();
foreach ([1,2] as $student) {
    $_SESSION=['user_id'=>$student,'vai_tro'=>ROLE_SINH_VIEN];
    if (!$model->dangKyDeTai($student,1)['success']) { throw new RuntimeException('Request fixture failed'); }
}
$before=(int)$db->query('SELECT COUNT(*) FROM thong_bao WHERE nguoi_nhan_id IN (1,2)')->fetchColumn();
$ids=$db->query('SELECT id FROM dang_ky_de_tai ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$_SESSION=['user_id'=>3,'vai_tro'=>ROLE_GIANG_VIEN];
$result=$model->duyetHangLoat($ids,3);
if (!$result['success'] || $result['so_duyet']!==1) { throw new RuntimeException('Bulk approval did not resolve competing requests correctly'); }
echo "PASS: Bulk selection awards one student and handles auto-rejected peers.\n";
if ((int)$db->query("SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='da_duyet'")->fetchColumn()!==1 || (int)$db->query("SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='tu_choi'")->fetchColumn()!==1) { throw new RuntimeException('Bulk final statuses incorrect'); }
echo "PASS: Bulk results contain one approval and one explicit rejection.\n";
$model->duyetSinhVien($ids[0],3);
if ((int)$db->query('SELECT COUNT(*) FROM thong_bao WHERE nguoi_nhan_id IN (1,2)')->fetchColumn()!==$before+2) { throw new RuntimeException('Duplicate bulk notifications'); }
echo "PASS: Bulk and repeated approval notify each student once.\n3 bulk checks passed.\n";
