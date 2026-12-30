<?php
namespace App\Models;
final class LeaderExportModel extends \BaseModel
{
    private const JOINS=' FROM dang_ky_de_tai dk JOIN sinh_vien sv ON sv.id=dk.sinh_vien_id JOIN nguoi_dung ns ON ns.id=sv.nguoi_dung_id JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung ng ON ng.id=gv.nguoi_dung_id LEFT JOIN giang_vien gc ON gc.id=dk.giang_vien_cham_id LEFT JOIN nguoi_dung nc ON nc.id=gc.nguoi_dung_id ';
    private function scope(array $f): array
    {
        $w="dk.trang_thai='da_duyet' AND dt.he_dao_tao=?";$p=[$f['loai']];
        foreach(['giang_vien'=>'gv.id','gv_cham'=>'gc.id'] as $key=>$column)if($f[$key]){$w.=' AND '.$column.'=?';$p[]=$f[$key];}
        if($f['search']!==''){$w.=' AND (LOCATE(?,ns.ho_ten)>0 OR LOCATE(?,sv.ma_sinh_vien)>0 OR LOCATE(?,dt.tieu_de)>0)';array_push($p,...array_fill(0,3,$f['search']));}
        if($f['lop']!==''){$w.=' AND LOCATE(?,sv.lop)>0';$p[]=$f['lop'];}
        if($f['phan_cong']!=='')$w.=' AND dk.giang_vien_cham_id IS '.($f['phan_cong']==='da_phan_cong'?'NOT ':'').'NULL';
        return [$w,$p];
    }
    public function total(array $f): int
    {[$w,$p]=$this->scope($f);return (int)$this->queryOne('SELECT COUNT(*) n'.self::JOINS.'WHERE '.$w,$p)['n'];}
    public function rows(array $f,?int $offset=null): array
    {
        [$w,$p]=$this->scope($f);
        $order=$f['mode']===2&&$f['sort']==='gvcham'?'nc.ho_ten,gc.id':'ng.ho_ten,gv.id';
        return $this->query('SELECT dk.id,dk.ghi_chu,sv.ma_sinh_vien,sv.lop,ns.ho_ten AS ten_sinh_vien,dt.id AS topic_id,dt.tieu_de,dt.he_dao_tao,gv.id AS lecturer_id,gv.ma_giang_vien AS ma_huong_dan,gv.hoc_ham_hoc_vi AS hoc_vi_huong_dan,ng.ho_ten AS ten_huong_dan,gc.id AS reviewer_id,gc.ma_giang_vien AS ma_cham,gc.hoc_ham_hoc_vi AS hoc_vi_cham,nc.ho_ten AS ten_cham'.self::JOINS.'WHERE '.$w.' ORDER BY '.$order.',sv.lop,ns.ho_ten,dk.id'.($offset===null?'':' LIMIT 10 OFFSET '.max(0,$offset)),$p);
    }
    public function counts(): array
    {return array_intersect_key((new LeaderAssignmentModel())->counts(),\App\ViewModels\LeaderExportViewModel::TYPES);}
    public function lecturers(): array {return (new LeaderAssignmentModel())->lecturers();}
}
