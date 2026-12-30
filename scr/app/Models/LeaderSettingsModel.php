<?php
namespace App\Models;
final class LeaderSettingsModel extends \BaseModel
{
    public function settings(): array {return (new \CaiDatModel())->getAllSettings();}
    public function pending(): array {$out=['co_so_nganh'=>0,'chuyen_nganh'=>0];foreach($this->query("SELECT dt.he_dao_tao,COUNT(*) n FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dk.trang_thai='cho_duyet' GROUP BY dt.he_dao_tao") as $r)if(isset($out[$r['he_dao_tao']]))$out[$r['he_dao_tao']]=(int)$r['n'];return $out;}
    /** Giảng viên đang hoạt động, kèm giới hạn và số sinh viên đã nhận ở mỗi hệ. */
    public function lecturers(bool $lock=false): array
    {
        $rows=$this->query("SELECT gv.id,gv.nguoi_dung_id,gv.ma_giang_vien,nd.ho_ten,gv.gioi_han_sv_csn AS csn,gv.gioi_han_sv_cn AS cn FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id WHERE nd.trang_thai='active' ORDER BY nd.ho_ten,gv.id".($lock?' FOR UPDATE':''));
        $used=[];foreach($this->query("SELECT dt.giang_vien_id,dt.he_dao_tao,COUNT(DISTINCT dk.sinh_vien_id) AS total FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dk.trang_thai='da_duyet' GROUP BY dt.giang_vien_id,dt.he_dao_tao") as $r)$used[$r['giang_vien_id']][$r['he_dao_tao']]=(int)$r['total'];
        foreach($rows as &$row){$row['used_csn']=$used[$row['id']]['co_so_nganh']??0;$row['used_cn']=$used[$row['id']]['chuyen_nganh']??0;}unset($row);
        return $rows;
    }
    public function setLimits(int $lecturerId,int $csn,int $cn): void {$this->db->prepare('UPDATE giang_vien SET gioi_han_sv_csn=?,gioi_han_sv_cn=? WHERE id=?')->execute([$csn,$cn,$lecturerId]);}
    public function set(array $values): void {$model=new \CaiDatModel();foreach($values as $key=>$value)$model->setValue($key,$value);}
}
