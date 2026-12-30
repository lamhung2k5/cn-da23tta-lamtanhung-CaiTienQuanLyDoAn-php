<?php
namespace App\ViewModels;
final class LeaderFacultyViewModel
{
    public const VISIBILITY=[''=>'Tất cả','shown'=>'Đang hiển thị','hidden'=>'Đang ẩn','blocked'=>'Đã bật, tài khoản khóa'];
    public const POSITIONS=['Giảng viên','Trưởng khoa','Phó Trưởng khoa'];
    public const FIELDS=['hoc_ham_hoc_vi'=>['Học hàm/học vị',50],'so_noi_bo'=>['Số nội bộ',30],'khoa'=>['Khoa',255],'chuyen_mon'=>['Chuyên môn',255],'so_dien_thoai'=>['Điện thoại công khai',20]];
    public static function filters(array $q): array {$f=LecturerStudentsViewModel::filters($q);unset($f['loai']);$f['visibility']=is_string($q['visibility']??null)&&isset(self::VISIBILITY[$q['visibility']])?$q['visibility']:'';$f['position']=is_string($q['position']??null)&&in_array($q['position'],self::POSITIONS,true)?$q['position']:'';$f['account_state']=in_array($q['account_state']??null,['active','inactive'],true)?$q['account_state']:'';return $f;}
    public static function url(array $f=[],array $changes=[]): string {return BASE_URL.'lanh_dao/gioi_thieu_giang_vien.php?'.http_build_query(array_filter(array_replace(self::filters($f),$changes),static fn($v)=>$v!==''&&$v!==0));}
    public static function base(): array {$v=LeaderApprovedViewModel::base();unset($v['leaderApproved']);return array_replace($v,['title'=>'Hồ sơ công khai giảng viên — Lãnh đạo','leaderFaculty'=>true,'page'=>'lecturers','retryHref'=>self::url()]);}
    public static function revision(array $r): string {$keys=array_merge(['id','nguoi_dung_id','ma_giang_vien','ho_ten','email','trang_thai','ma_vai_tro','chuc_vu_cong_khai','hien_thi_cong_khai'],array_keys(self::FIELDS));return hash('sha256',json_encode(array_map(static fn($k)=>(string)($r[$k]??''),$keys)));}
    public static function publication(array $r): string {return !(int)$r['hien_thi_cong_khai']?'hidden':($r['trang_thai']==='active'?'shown':'blocked');}
    public static function values(array $r): array {$out=[];foreach(array_merge(['chuc_vu_cong_khai','hien_thi_cong_khai'],array_keys(self::FIELDS)) as $key)$out[$key]=(string)($r[$key]??'');return $out;}
}
