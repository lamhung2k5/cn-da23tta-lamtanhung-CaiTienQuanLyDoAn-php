<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['HTTP_HOST']='localhost:8082';
$_SERVER['SERVER_PORT']='8082';
require_once dirname(__DIR__,2).'/bootstrap.php';
use App\Core\View;
use App\ViewModels\LecturerDirectoryViewModel as Lecturer;
$checks=0;$failures=[];
$check=static function(bool $ok,string $label) use (&$checks,&$failures):void { $checks++;if(!$ok)$failures[]=$label; };
$pdo=Database::getInstance()->getConnection();$pdo->exec('START TRANSACTION READ ONLY');
try {
    $public=(new GiangVienModel())->getDirectory();
    $expected=$pdo->query("SELECT gv.id FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE vt.ma_vai_tro IN ('giang_vien','lanh_dao') AND nd.trang_thai='active' AND gv.hien_thi_cong_khai=1 ORDER BY nd.ho_ten,gv.id")->fetchAll(PDO::FETCH_COLUMN);
    $check(array_map('intval',$expected)===array_map('intval',array_column($public,'id')),'Public predicate and source order unchanged');
    $check(count(array_filter($public,static fn($p)=>$p['trang_thai']!=='active'||(int)$p['hien_thi_cong_khai']!==1))===0,'Only public active profiles');
} finally { $pdo->rollBack(); }
$base=['id'=>100001,'ho_ten'=>'Giảng viên Kiểm thử A','hoc_ham_hoc_vi'=>'TS.','chuc_vu_cong_khai'=>'Trưởng khoa',
    'email'=>'a@example.test','so_dien_thoai'=>'0000000001','so_noi_bo'=>'135',
    'nguoi_dung_id'=>'PRIVATE_USER_SENTINEL','ma_vai_tro'=>'PRIVATE_ROLE_SENTINEL','chuyen_mon'=>'PRIVATE_EXPERTISE_SENTINEL','khoa'=>'PRIVATE_UNIT_SENTINEL'];
$p=Lecturer::lecturer($base);$card=View::render('lecturers/partials/card',['lecturer'=>$p]);
$check($p['fullName']===$base['ho_ten']&&$p['academicDegree']==='TS.','Name and degree separate');
$check(count($p)===8&&!str_contains(json_encode($p),'PRIVATE_'),'Presentation fields whitelisted');
$check(str_contains($card,'giang_vien_chi_tiet_v2.php?id=100001')&&!str_contains($card,'fixture='),'Real existing destination');
$check(!str_contains($card,'mailto:')&&!str_contains($card,'tel:'),'Production contact stays plain text');
$check(!str_contains($card,'TS. '.$base['ho_ten']),'No merged display name');
$bad=$base;$bad['ho_ten']='<img src=x onerror=alert(1)>';$bad['hoc_ham_hoc_vi']='<script>x</script>';$bad['email']='" onclick="bad';
$html=View::render('lecturers/partials/card',['lecturer'=>Lecturer::lecturer($bad)]);
$check(!str_contains($html,'<img')&&!str_contains($html,'<script>')&&str_contains($html,'&lt;img'),'HTML escape');
$check(Lecturer::present(0)&&Lecturer::present('0')&&!Lecturer::present(null)&&!Lecturer::present('  '),'Optional presence preserves zero');
$fields=['hoc_ham_hoc_vi','chuc_vu_cong_khai','email','so_dien_thoai','so_noi_bo'];
for($mask=0;$mask<32;$mask++){
    $row=$base;foreach($fields as $i=>$field)if($mask&(1<<$i))$row[$field]=$i%2?null:'   ';
    $html=View::render('lecturers/partials/card',['lecturer'=>Lecturer::lecturer($row)]);
    $academic=(int)Lecturer::present($row['hoc_ham_hoc_vi'])+(int)Lecturer::present($row['chuc_vu_cong_khai']);
    $contact=(int)Lecturer::present($row['email'])+(int)Lecturer::present($row['so_dien_thoai'])+(int)Lecturer::present($row['so_noi_bo']);
    $check(substr_count($html,'class="lecturer-academic-item"')===$academic,'Academic combination '.$mask);
    $check(substr_count($html,'class="lecturer-contact-item"')===$contact,'Contact combination '.$mask);
    $check(substr_count($html,'lecturer-content-group')===(int)($academic>0)+(int)($contact>0),'Conditional divider/group '.$mask);
    $check(!str_contains($html,'Chưa cập nhật')&&!str_contains($html,'PRIVATE_'),'No placeholders or private fields '.$mask);
}
$full=[];for($i=0;$i<6;$i++){$row=$base;$row['id']+=$i;$row['ho_ten']='Giảng viên Kiểm thử '.chr(65+$i);$row['chuc_vu_cong_khai']=['Trưởng khoa','Phó Trưởng khoa','Giảng viên'][$i%3];$full[]=$row;}
$mixed=$full;$mixed[1]['so_dien_thoai']=null;$mixed[1]['so_noi_bo']=null;$mixed[2]['hoc_ham_hoc_vi']=null;$mixed[3]['email']='';$mixed[3]['so_dien_thoai']='';$mixed[3]['so_noi_bo']='';
foreach(['hoc_ham_hoc_vi','chuc_vu_cong_khai','email','so_dien_thoai','so_noi_bo'] as $f)$mixed[5][$f]=null;
$long=$full;$long[1]['ho_ten']=mb_substr(str_repeat('Tên giảng viên dài kiểm thử ',15),0,255);$long[1]['hoc_ham_hoc_vi']=str_repeat('D',50);$long[1]['email']=str_repeat('a',64).'@'.str_repeat('b',63).'.'.str_repeat('c',63).'.'.str_repeat('d',48).'.example.test';
$minimal=array_slice($full,0,2);foreach($minimal as &$row)foreach($fields as $f)$row[$f]=null;unset($row);
$unknown=[$minimal[0],array_merge($full[0],['id'=>100099,'chuc_vu_cong_khai'=>'Chức vụ khác'])];
$datasets=['mixed'=>$mixed,'full'=>$full,'minimal'=>$minimal,'long'=>$long,'odd'=>array_slice($mixed,0,5),'unknown'=>$unknown,'empty'=>[],'error'=>[]];
$samples=[];foreach($datasets as $name=>$rows){$vm=Lecturer::page($rows,$name==='error');$vm['content']=View::render('lecturers/index',$vm);$samples[$name]=View::render('layouts/public',$vm);$check(!str_contains($samples[$name],'PRIVATE_'),'No private values in page '.$name);}
$check(str_contains($samples['empty'],'Chưa có thông tin giảng viên')&&!str_contains($samples['empty'],'Không có giảng viên phù hợp'),'Empty directory distinguished');
$check(str_contains($samples['error'],'Chưa thể tải danh sách giảng viên'),'Error distinct from empty');
$result=['passed'=>!$failures,'checks'=>$checks,'failures'=>$failures,'publicCount'=>count($public),'method'=>'Read-only DB parity + synthetic in-memory View tests; no data writes'];
file_put_contents(__DIR__.'/backend-results.json',json_encode($result,JSON_PRETTY_PRINT));
if(in_array('--render',$argv,true))echo json_encode(['results'=>$result,'samples'=>$samples],JSON_UNESCAPED_UNICODE);else echo json_encode($result,JSON_UNESCAPED_UNICODE).PHP_EOL;
exit($failures?1:0);
