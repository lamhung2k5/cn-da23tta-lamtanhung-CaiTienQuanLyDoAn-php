<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__,2).'/bootstrap.php';
use App\Models\PublicTopicModel;
use App\ViewModels\TopicCatalogViewModel;
use App\Core\View;
$checks=0; $failures=[];
$check=static function(bool $ok,string $label) use (&$checks,&$failures):void { $checks++; if (!$ok) $failures[]=$label; };
$model=new PublicTopicModel();
$legacy=preg_replace('/^<\?php/','',file_get_contents(__DIR__.'/legacy-query.php'));
$lecturers=$model->lecturers();
$first=(string)($lecturers[0]['id'] ?? '0');
$cases=[[],['he_dao_tao'=>'co_so_nganh'],['he_dao_tao'=>'chuyen_nganh'],['he_dao_tao'=>'unknown'],['giang_vien'=>$first],['giang_vien'=>'999999999'],['search'=>'%'],['search'=>'_'],['search'=>'NO_MATCH_TOPIC_87234'],['search'=>"' OR 1=1 --"],['search'=>'PHP'],['search'=>'Python'],['he_dao_tao'=>'co_so_nganh','giang_vien'=>$first,'search'=>'%']];
foreach (['created_at_desc','created_at_asc','name_asc','name_desc','slots_desc','slots_asc','unknown'] as $sort) $cases[]=['sort'=>$sort];
foreach ($cases as $case) {
    $_GET=$case;
    $old=(static function() use ($legacy) {eval($legacy);return ['topics'=>$danhSachDeTai,'lecturers'=>$danhSachGiangVien];})();
    $new=$model->search(TopicCatalogViewModel::filters($case));
    $check(array_column($old['topics'],'id')===array_column($new,'id'),'Legacy IDs and order '.json_encode($case));
    $check($old['lecturers']===$lecturers,'Lecturer options preserved');
    $check(count(array_filter($new,static fn($row)=>$row['trang_thai']!=='da_duyet'||$row['con_lai']<=0))===0,'Only approved and remaining');
}
$row=['id'=>73,'tieu_de'=>'<script>alert(1)</script>','ten_giang_vien'=>'<img src=x onerror=alert(1)>',
    'email_giang_vien'=>'bad"@example.test','mo_ta'=>"Dòng đầu\n\nDòng sau <b>nguyên văn</b>", 'cong_nghe'=>"Python; giải thích, không tách\nDòng hai",'yeu_cau_sinh_vien'=>'<script>x</script>','ghi_chu'=>'', 'he_dao_tao'=>'co_so_nganh','con_lai'=>2,'so_luong_sv'=>3];
$t=TopicCatalogViewModel::topic($row); $html=View::render('topics/partials/card',['topic'=>$t]);
$check(!str_contains($html,'<script>')&&!str_contains($html,'<img'),'HTML escaped in all partials');
$check(str_contains($html,'&lt;script&gt;'),'Escaped source preserved');
$check($t['technology']===$row['cong_nghe']&&str_contains($html,e($row['cong_nghe'])),'Free text technology exact');
$check($t['description']===$row['mo_ta'],'Original description lines preserved');
$check($t['email']==='','Invalid email omitted');
$check(count($t['sections'])===3,'Conditional sections');
$check(substr_count($html,'data-reading-target=')===4,'Details and only populated tabs');
foreach (['mo_ta','cong_nghe','yeu_cau_sinh_vien','ghi_chu'] as $key) $row[$key]='';
$html=View::render('topics/partials/card',['topic'=>TopicCatalogViewModel::topic($row)]);
$check(!str_contains($html,'role="tablist"')&&!str_contains($html,'topic-inset-divider')&&!str_contains($html,'topic-technology-label'),'Missing data has no empty sections or dividers');
$check(TopicCatalogViewModel::filters(['search'=>['x'],'sort'=>['x']])===['he_dao_tao'=>'','giang_vien'=>'','search'=>'','sort'=>'created_at_desc'],'Array query input normalized safely');
file_put_contents(__DIR__.'/backend-results.json',json_encode(['passed'=>!$failures,'checks'=>$checks,'failures'=>$failures],JSON_PRETTY_PRINT));
echo json_encode(['checks'=>$checks,'failures'=>$failures]).PHP_EOL;
exit($failures?1:0);
