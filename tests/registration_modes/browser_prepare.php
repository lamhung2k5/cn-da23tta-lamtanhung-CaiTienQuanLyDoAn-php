<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/fixture.php';
(new CaiDatModel())->setValue('dang_ky_csn_co_che','manual');
foreach ([1,2] as $id) {
    $_SESSION=['user_id'=>$id,'vai_tro'=>ROLE_SINH_VIEN];
    (new DeTaiQuanTamModel())->addForCurrentStudent($id,1);
    $result=(new DangKyDeTaiModel())->dangKyDeTai($id,1);
    if (!$result['success']) { throw new RuntimeException($result['message']); }
}
echo "Browser manual-mode fixture ready.\n";
