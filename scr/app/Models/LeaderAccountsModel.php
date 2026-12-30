<?php
namespace App\Models;
final class LeaderAccountsModel extends \BaseModel
{
    private const JOINS=' FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id LEFT JOIN sinh_vien sv ON sv.nguoi_dung_id=nd.id LEFT JOIN giang_vien gv ON gv.nguoi_dung_id=nd.id LEFT JOIN lanh_dao ld ON ld.nguoi_dung_id=nd.id ';
    private const CODE="CASE vt.ma_vai_tro WHEN 'sinh_vien' THEN sv.ma_sinh_vien WHEN 'giang_vien' THEN gv.ma_giang_vien WHEN 'lanh_dao' THEN ld.ma_lanh_dao ELSE NULL END";
    private function scope(array $f): array {$w='1=1';$p=[];foreach(['role'=>'vt.ma_vai_tro','status'=>'nd.trang_thai'] as $k=>$col)if($f[$k]!==''){$w.=' AND '.$col.'=?';$p[]=$f[$k];}if($f['search']!==''){$w.=' AND (LOCATE(?,nd.ho_ten)>0 OR LOCATE(?,nd.email)>0 OR LOCATE(?,'.self::CODE.')>0)';array_push($p,...array_fill(0,3,$f['search']));}return [$w,$p];}
    public function total(array $f): int {[$w,$p]=$this->scope($f);return (int)$this->queryOne('SELECT COUNT(*) n'.self::JOINS.'WHERE '.$w,$p)['n'];}
    public function page(array $f,int $offset): array {[$w,$p]=$this->scope($f);return $this->query('SELECT nd.id,nd.email,nd.ho_ten,nd.vai_tro_id,nd.trang_thai,nd.mat_khau,nd.bat_buoc_doi_mat_khau,nd.created_at,vt.ma_vai_tro,'.self::CODE.' AS code'.self::JOINS.'WHERE '.$w.' ORDER BY nd.id DESC LIMIT 10 OFFSET '.max(0,$offset),$p);}
    public function target(int $id,bool $lock=false): ?array {return $this->queryOne('SELECT nd.*,vt.ma_vai_tro,'.self::CODE.' AS code'.self::JOINS.'WHERE nd.id=?'.($lock?' FOR UPDATE':''),[$id])?:null;}
    public function counts(): array {$out=[''=>0,'sinh_vien'=>0,'giang_vien'=>0,'lanh_dao'=>0];foreach($this->query('SELECT vt.ma_vai_tro,COUNT(*) n FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id GROUP BY vt.ma_vai_tro') as $r){$out['']+=(int)$r['n'];if(isset($out[$r['ma_vai_tro']]))$out[$r['ma_vai_tro']]=(int)$r['n'];}return $out;}
    public function lockLeaders(): array {return $this->query("SELECT nd.id FROM nguoi_dung nd JOIN vai_tro vt ON vt.id=nd.vai_tro_id WHERE vt.ma_vai_tro='lanh_dao' AND nd.trang_thai='active' ORDER BY nd.id FOR UPDATE");}
}
