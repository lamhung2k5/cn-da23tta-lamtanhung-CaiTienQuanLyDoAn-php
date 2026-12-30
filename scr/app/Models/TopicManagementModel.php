<?php
namespace App\Models;
final class TopicManagementModel extends \BaseModel
{
    private function where(int $teacher,array $f): array
    {
        $sql='dt.giang_vien_id=?';$params=[$teacher];
        if($f['loai']!==''){$sql.=' AND dt.he_dao_tao=?';$params[]=$f['loai'];}
        if($f['trang_thai']!==''){$sql.=' AND dt.trang_thai=?';$params[]=$f['trang_thai'];}
        if($f['search']!==''){$sql.=" AND LOCATE(?,dt.tieu_de)>0";$params[]=$f['search'];}
        return [$sql,$params];
    }
    public function countFiltered(int $teacher,array $f): int {[$where,$p]=$this->where($teacher,$f);return (int)$this->queryOne('SELECT COUNT(*) AS n FROM de_tai dt WHERE '.$where,$p)['n'];}
    public function page(int $teacher,array $f,int $offset): array
    {
        [$where,$p]=$this->where($teacher,$f);$offset=max(0,$offset);
        return $this->query("SELECT dt.*,(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet') AS accepted FROM de_tai dt WHERE $where ORDER BY dt.created_at DESC,dt.id DESC LIMIT 10 OFFSET $offset",$p);
    }
    public function owned(int $teacher,int $id,bool $lock=false): ?array
    {
        $row=$this->queryOne('SELECT * FROM de_tai WHERE giang_vien_id=? AND id=?'.($lock?' FOR UPDATE':''),[$teacher,$id]);
        if(!$row)return null;$row['accepted']=(int)$this->queryOne("SELECT COUNT(*) AS n FROM dang_ky_de_tai WHERE de_tai_id=? AND trang_thai='da_duyet'",[$id])['n'];return $row;
    }
    public function counts(int $teacher): array
    {
        $counts=['co_so_nganh'=>0,'chuyen_nganh'=>0];foreach($this->query('SELECT he_dao_tao,COUNT(*) AS n FROM de_tai WHERE giang_vien_id=? GROUP BY he_dao_tao',[$teacher]) as $row)$counts[$row['he_dao_tao']]=(int)$row['n'];return $counts;
    }
    public function students(int $teacher,int $id): array
    {
        return $this->query('SELECT nd.ho_ten,nd.email,sv.ma_sinh_vien,sv.lop,dk.ngay_dang_ky,dk.trang_thai FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN sinh_vien sv ON sv.id=dk.sinh_vien_id JOIN nguoi_dung nd ON nd.id=sv.nguoi_dung_id WHERE dt.giang_vien_id=? AND dt.id=? ORDER BY dk.ngay_dang_ky DESC,dk.id DESC',[$teacher,$id]);
    }
    public function lockTeacher(int $teacher,int $user): bool{return (bool)$this->queryOne('SELECT id FROM giang_vien WHERE id=? AND nguoi_dung_id=? FOR UPDATE',[$teacher,$user]);}
    public function matches(int $teacher,int $id,array $f): bool{[$where,$p]=$this->where($teacher,$f);$p[]=$id;return (bool)$this->queryOne('SELECT dt.id FROM de_tai dt WHERE '.$where.' AND dt.id=?',$p);}
}
