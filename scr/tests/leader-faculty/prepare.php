<?php
if(PHP_SAPI!=='cli')exit(1);$db=null;for($i=0;$i<30;$i++){try{$db=new PDO('mysql:host=qldt-leader-faculty-db-test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);break;}catch(PDOException $e){usleep(500000);}}if(!$db)throw new RuntimeException('DB not ready');
if($db->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='qldt_leader_faculty_test'")->fetchColumn())throw new RuntimeException('Refuse overwrite');$db->exec('CREATE DATABASE qldt_leader_faculty_test CHARACTER SET utf8mb4');$db->exec('USE qldt_leader_faculty_test');$root=dirname(__DIR__,2);foreach(['schema.sql','seed.sql'] as $file)$db->exec(file_get_contents($root.'/database/'.$file));foreach(glob($root.'/database/migrations/*.sql') as $file)$db->exec(file_get_contents($file));
$db->exec('DELETE FROM dang_ky_de_tai');
// Give the existing leadership fixture a teaching profile; the second leader has none.
$db->exec("INSERT INTO giang_vien(nguoi_dung_id,ma_giang_vien,khoa,gioi_han_sv_csn,gioi_han_sv_cn) VALUES (5,'LEADER_REVIEW_TEACHER','Fixture',10,10)");
$stmt=$db->prepare("INSERT INTO nguoi_dung(id,email,mat_khau,ho_ten,vai_tro_id,trang_thai) SELECT ?,?,mat_khau,?,?,'active' FROM nguoi_dung WHERE id=3");
$stmt->execute([8,'leader-empty@example.test','Leader without teaching profile',3]);$db->exec("INSERT INTO lanh_dao(nguoi_dung_id,ma_lanh_dao) VALUES (8,'EMPTY_LEADER')");
for($i=10;$i<=24;$i++){$stmt->execute([$i,'student'.$i.'@example.test','Student '.$i,1]);$s=$db->prepare("INSERT INTO sinh_vien(id,nguoi_dung_id,ma_sinh_vien,lop) VALUES (?,?,?,'Fixture class')");$s->execute([$i,$i,'ST'.$i]);}
$topic=$db->prepare("INSERT INTO de_tai(id,ma_de_tai,ten_de_tai,tieu_de,mo_ta,giang_vien_id,he_dao_tao,so_luong_sv,trang_thai,created_at) VALUES (?,?,?,?,?,?,?,1,?,?)");
for($i=7;$i<=12;$i++)$topic->execute([$i,'LD_'.$i,'Topic '.$i,'Topic '.$i,'Owner-only description '.$i,1,$i%2?'co_so_nganh':'chuyen_nganh',$i===12?'tu_choi':'da_duyet','2026-12-15 09:00:00']);
$topic->execute([13,'FOREIGN_PRIVATE','Foreign title','FOREIGN_PRIVATE_TITLE','FOREIGN_PRIVATE_CONTENT',2,'co_so_nganh','nhap','2026-12-15 09:00:00']);
$topic->execute([14,'LEADER_REVIEW_PRIVATE','Leader title','LEADER_REVIEW_OWN_TITLE','LEADER_REVIEW_OWN_CONTENT',3,'chuyen_nganh','nhap','2026-12-15 09:00:00']);
$pending=$db->prepare("INSERT INTO dang_ky_de_tai(id,sinh_vien_id,de_tai_id,trang_thai,ngay_dang_ky) VALUES (?,?,?,'cho_duyet','2026-12-15 09:00:00')");
foreach([[10,10,1],[11,11,1],[12,12,2],[13,13,7],[14,14,8],[15,15,9],[16,16,10],[17,17,11],[18,18,12],[19,19,5],[20,1,1],[21,20,1]] as $row)$pending->execute($row);
// Student 1 already has an accepted CSN with another lecturer and is excluded from the actionable queue.
$db->exec("INSERT INTO dang_ky_de_tai(sinh_vien_id,de_tai_id,trang_thai) VALUES (1,5,'da_duyet'),(21,7,'da_duyet')");
$db->exec("UPDATE de_tai dt SET so_luong_da_dang_ky=(SELECT COUNT(*) FROM dang_ky_de_tai d WHERE d.de_tai_id=dt.id AND d.trang_thai='da_duyet')");
$db->exec("UPDATE cai_dat SET value='manual' WHERE key_name='dang_ky_csn_co_che'");$db->exec("UPDATE cai_dat SET value='direct' WHERE key_name='dang_ky_cn_co_che'");
// Snapshot account/config/foreign-topic data; decision tests may only change registration-related state.
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));echo "Lecturer fixture ready\n";

$topic=$db->prepare("INSERT INTO de_tai(id,ma_de_tai,ten_de_tai,tieu_de,mo_ta,giang_vien_id,he_dao_tao,so_luong_sv,trang_thai,created_at,chuyen_nganh,cong_nghe) VALUES (?,?,?,?,?,?,?,1,'cho_duyet','2026-12-17 09:00:00','Công nghệ thông tin','PHP, JS; SQL')");
for($i=30;$i<=61;$i++)$topic->execute([$i,'LEADER_REVIEW_'.$i,'Topic '.$i,'Đề tài kiểm thử '.$i,'Mô tả đầy đủ đề tài '.$i,$i%3===0?2:1,$i%2?'co_so_nganh':'chuyen_nganh']);
$db->exec("UPDATE de_tai SET tieu_de=REPEAT('Tên đề tài dài cần xuống dòng đầy đủ ',12),mo_ta=REPEAT('Nội dung đề tài dài. ',200) WHERE id=41");
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','dang_ky_de_tai'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));

$db->exec("UPDATE de_tai SET trang_thai='da_duyet' WHERE id BETWEEN 30 AND 61");
$account=$db->prepare("INSERT INTO nguoi_dung(id,email,mat_khau,ho_ten,vai_tro_id,trang_thai) SELECT ?,?,mat_khau,?,1,'active' FROM nguoi_dung WHERE id=3");
$student=$db->prepare("INSERT INTO sinh_vien(id,nguoi_dung_id,ma_sinh_vien,lop) VALUES (?,?,?,'AP26')");
$registration=$db->prepare("INSERT INTO dang_ky_de_tai(sinh_vien_id,de_tai_id,trang_thai,ngay_duyet) VALUES (?,?,?,?)");
for($i=30;$i<=61;$i++){$sid=$i+100;$account->execute([$sid,'approved'.$i.'@example.test','Sinh viên đã duyệt mẫu '.$i]);$student->execute([$sid,$sid,'AP'.$i]);$status=['da_duyet','cho_duyet','tu_choi'][$i%3];$registration->execute([$sid,$i,$status,$status==='da_duyet'&&$i!==30?'2026-12-17 09:00:00':null]);}
$db->exec("UPDATE de_tai dt SET so_luong_da_dang_ky=(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet')");
$db->exec('UPDATE de_tai SET so_luong_sv=5 WHERE id=30');
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));

// Synthetic export conditions: >10 rows per system, duplicate lecturer names, per-row notes, leading-zero code.
$db->exec("UPDATE dang_ky_de_tai SET trang_thai='da_duyet',ghi_chu=CONCAT('Ghi chú ',id) WHERE de_tai_id BETWEEN 30 AND 61");
$db->exec("UPDATE dang_ky_de_tai SET giang_vien_cham_id=IF(MOD(id,2)=0,1,2) WHERE de_tai_id BETWEEN 30 AND 61 AND MOD(id,3)=0");
$db->exec("UPDATE nguoi_dung SET ho_ten='Giảng viên trùng tên' WHERE id IN (3,4)");
$db->exec("UPDATE sinh_vien SET ma_sinh_vien='00130' WHERE id=130");
$insert=$db->prepare("INSERT INTO cai_dat(key_name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
$insert->execute(['so_ke_hoach','123']);$insert->execute(['ngay_ke_hoach','2026-12-17']);
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));

$insert->execute(['so_ke_hoach_cn','456']);$insert->execute(['ngay_ke_hoach_cn','2026-12-18']);
$insert->execute(['cho_phep_dang_ky','0']);
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));file_put_contents(__DIR__.'/settings-before.json',json_encode($db->query('SELECT * FROM cai_dat ORDER BY id')->fetchAll()));

$hash=password_hash('FixtureLeader!234',PASSWORD_BCRYPT);$st=$db->prepare('UPDATE nguoi_dung SET mat_khau=? WHERE id IN (5,8)');$st->execute([$hash]);
foreach(['nguoi_dung','giang_vien','sinh_vien','lanh_dao'] as $table)file_put_contents(__DIR__.'/'.$table.'-before.json',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));

for($i=200;$i<214;$i++){$s=$db->prepare("INSERT INTO nguoi_dung(id,email,mat_khau,ho_ten,vai_tro_id,trang_thai) SELECT ?,?,mat_khau,?,2,'active' FROM nguoi_dung WHERE id=3");$s->execute([$i,'faculty'.$i.'@example.test','Giảng viên hồ sơ '.$i]);$s=$db->prepare("INSERT INTO giang_vien(id,nguoi_dung_id,ma_giang_vien,hoc_ham_hoc_vi,chuc_vu_cong_khai,khoa,hien_thi_cong_khai) VALUES (?,?,?,'TS.','Giảng viên','Khoa mẫu',?)");$s->execute([$i,$i,'FACULTY_'.$i,$i%2]);}
$db->exec("UPDATE giang_vien SET hien_thi_cong_khai=1 WHERE id=1");$db->exec("UPDATE giang_vien SET hien_thi_cong_khai=0 WHERE id=2");$db->exec("UPDATE nguoi_dung SET trang_thai='inactive' WHERE id=200");$db->exec("UPDATE giang_vien SET hien_thi_cong_khai=1 WHERE id=200");
foreach(['nguoi_dung','giang_vien'] as $table)file_put_contents(__DIR__.'/'.$table.'-before.json',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));
$hashes=[];foreach(['nguoi_dung','sinh_vien','giang_vien','lanh_dao','cai_dat','de_tai','dang_ky_de_tai','thong_bao','lich_su_duyet_de_tai'] as $table)$hashes[$table]=hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll()));file_put_contents(__DIR__.'/protected-db.json',json_encode($hashes));
