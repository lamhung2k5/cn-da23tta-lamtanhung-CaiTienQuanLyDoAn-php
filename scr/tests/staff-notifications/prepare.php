<?php
if(PHP_SAPI!=='cli')exit(1);
$db=null;for($i=0;$i<30;$i++){try{$db=new PDO('mysql:host=qldt-staff-notifications-db-test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);break;}catch(PDOException){usleep(500000);}}if(!$db)throw new RuntimeException('DB not ready');
if($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_staff_notifications_test'")->fetchColumn())throw new RuntimeException('Refuse overwrite');$db->exec('CREATE DATABASE qldt_staff_notifications_test CHARACTER SET utf8mb4');$db->exec('USE qldt_staff_notifications_test');$root=dirname(__DIR__,2);foreach(['schema.sql','seed.sql'] as $file)$db->exec(file_get_contents($root.'/database/'.$file));foreach(glob($root.'/database/migrations/*.sql') as $file)$db->exec(file_get_contents($file));
$db->exec("INSERT INTO nguoi_dung(id,email,mat_khau,ho_ten,vai_tro_id,trang_thai) SELECT 8,'leader-empty@example.test',mat_khau,'Leader without teaching profile',3,'active' FROM nguoi_dung WHERE id=3");$db->exec("INSERT INTO lanh_dao(nguoi_dung_id,ma_lanh_dao) VALUES (8,'EMPTY_LEADER')");
foreach(['thong_bao_do_an_content','thong_bao_do_an_notice','thong_bao_do_an_timeline'] as $table)$db->exec('DELETE FROM '.$table);
$db->exec("INSERT INTO thong_bao_do_an_content(page_title,subtitle,date_badge,trang_thai) VALUES ('Thông báo đồ án kiểm thử','Nội dung công bố từ dữ liệu kiểm thử','Năm học 2026–2027','mo')");
$db->exec("INSERT INTO thong_bao_do_an_notice(tieu_de,noi_dung,trang_thai) VALUES ('Lưu ý hồ sơ','Nộp hồ sơ đúng thời hạn.','mo')");
$s=$db->prepare("INSERT INTO thong_bao_do_an_timeline(loai,thu_tu,tieu_de,noi_dung,ngay,thang,nam,yeu_cau,trang_thai) VALUES (?,?,?,'Nội dung mốc đồ án',20,12,2026,'Hồ sơ đã xác nhận|Báo cáo đầy đủ',?)");for($i=1;$i<=25;$i++)$s->execute([$i>15?'chuyen_nganh':'co_so_nganh',$i,'Mốc đồ án '.$i,$i===2?'khoa':'mo']);
echo "Prepared isolated notification fixture\n";

$db->exec('DELETE FROM thong_bao');
$st=$db->prepare('INSERT INTO thong_bao(id,nguoi_nhan_id,tieu_de,noi_dung,loai,link,da_doc,created_at) VALUES (?,?,?,?,?,?,?,?)');
foreach([1=>100,3=>200,5=>300] as $owner=>$start)for($n=1;$n<=25;$n++){$link=$n===1?($owner===1?'sinh_vien/de_tai_cua_toi.php':($owner===3?'giang_vien/danh_sach_de_tai.php':'lanh_dao/duyet_de_tai.php')):($n===2?'https://external.test/unsafe.php':null);$st->execute([$start+$n,$owner,'OWNER_'.$owner.'_NOTICE_'.$n,$n===4?"<script>PRIVATE_XSS</script>\nLong body":"Private body ".$n,['info','success','warning','danger'][$n%4],$link,$n>20?1:0,'2026-12-13 09:00:00']);}
$st->execute([999,null,'PUBLIC_ONLY_SECRET','Public body','info',null,0,'2026-12-13 09:00:00']);

$db->exec("INSERT INTO giang_vien(nguoi_dung_id,ma_giang_vien,khoa) VALUES (5,'LD_NOTICE','Fixture')");
