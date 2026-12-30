<?php
namespace App\Models;
final class LeaderFacultyModel extends \BaseModel
{
    private const JOINS=' FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id JOIN vai_tro vt ON vt.id=nd.vai_tro_id ';
    private function scope(array $f): array {$w="vt.ma_vai_tro IN ('giang_vien','lanh_dao')";$p=[];if($f['search']!==''){$w.=' AND (LOCATE(?,nd.ho_ten)>0 OR LOCATE(?,nd.email)>0 OR LOCATE(?,gv.ma_giang_vien)>0)';array_push($p,...array_fill(0,3,$f['search']));}foreach(['position'=>'gv.chuc_vu_cong_khai','account_state'=>'nd.trang_thai'] as $key=>$column)if($f[$key]!==''){$w.=' AND '.$column.'=?';$p[]=$f[$key];}if($f['visibility']==='shown')$w.=" AND gv.hien_thi_cong_khai=1 AND nd.trang_thai='active'";elseif($f['visibility']==='hidden')$w.=' AND gv.hien_thi_cong_khai=0';elseif($f['visibility']==='blocked')$w.=" AND gv.hien_thi_cong_khai=1 AND nd.trang_thai<>'active'";return [$w,$p];}
    public function total(array $f): int {[$w,$p]=$this->scope($f);return (int)$this->queryOne('SELECT COUNT(*) n'.self::JOINS.'WHERE '.$w,$p)['n'];}
    public function page(array $f,int $offset): array {[$w,$p]=$this->scope($f);return $this->query('SELECT gv.id,gv.nguoi_dung_id,gv.ma_giang_vien,gv.hoc_ham_hoc_vi,gv.chuc_vu_cong_khai,gv.hien_thi_cong_khai,nd.ho_ten,nd.email,nd.trang_thai,vt.ma_vai_tro'.self::JOINS.'WHERE '.$w.' ORDER BY nd.ho_ten,gv.id LIMIT 10 OFFSET '.max(0,$offset),$p);}
    public function counts(): array {$out=[''=>0,'shown'=>0,'hidden'=>0,'blocked'=>0];foreach($this->query("SELECT gv.hien_thi_cong_khai,nd.trang_thai,COUNT(*) n".self::JOINS."WHERE vt.ma_vai_tro IN ('giang_vien','lanh_dao') GROUP BY gv.hien_thi_cong_khai,nd.trang_thai") as $r){$key=!(int)$r['hien_thi_cong_khai']?'hidden':($r['trang_thai']==='active'?'shown':'blocked');$out[$key]+=(int)$r['n'];$out['']+=(int)$r['n'];}return $out;}
    public function current(int $id): ?array {return $this->queryOne("SELECT gv.*,nd.ho_ten,nd.email,nd.trang_thai,vt.ma_vai_tro".self::JOINS."WHERE gv.id=? AND vt.ma_vai_tro IN ('giang_vien','lanh_dao') FOR UPDATE",[$id])?:null;}
    public function lock(int $id): void
    {
        (new LeaderAccountsModel())->lockLeaders();
        $s=$this->db->prepare('SELECT nguoi_dung_id FROM giang_vien WHERE id=?');$s->execute([$id]);$owner=$s->fetchColumn();
        if(!$owner)return;
        $s=$this->db->prepare('SELECT id FROM nguoi_dung WHERE id=? FOR UPDATE');$s->execute([$owner]);$s->fetchAll();
        $s=$this->db->prepare('SELECT nguoi_dung_id FROM giang_vien WHERE id=? FOR UPDATE');$s->execute([$id]);$current=$s->fetchColumn();
        if($current&&(int)$current!==(int)$owner)throw new \App\Services\TopicManagementException('Liên kết hồ sơ đã thay đổi. Vui lòng tải lại.',409);
    }
}
