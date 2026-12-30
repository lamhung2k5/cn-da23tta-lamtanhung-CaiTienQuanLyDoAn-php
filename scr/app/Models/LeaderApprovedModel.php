<?php
namespace App\Models;

final class LeaderApprovedModel extends \BaseModel
{
    private const JOINS=' FROM de_tai dt JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id ';
    private const ACCEPTED="SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet'";

    private function scope(array $f): array
    {
        $where="dt.trang_thai='da_duyet'";
        $params=[];
        if ($f['loai']!=='') { $where.=' AND dt.he_dao_tao=?'; $params[]=$f['loai']; }
        if ($f['giang_vien']) { $where.=' AND gv.id=?'; $params[]=$f['giang_vien']; }
        if ($f['search']!=='') {
            $where.=' AND (LOCATE(?,dt.tieu_de)>0 OR LOCATE(?,nd.ho_ten)>0 OR LOCATE(?,gv.ma_giang_vien)>0)';
            array_push($params,...array_fill(0,3,$f['search']));
        }
        if ($f['sinh_vien']!=='') {
            $where.=($f['sinh_vien']==='chua_co'?' AND NOT EXISTS (':' AND EXISTS (')."SELECT 1 FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet')";
        }
        return [$where,$params];
    }

    public function total(array $f): int
    {
        [$where,$params]=$this->scope($f);
        return (int)$this->queryOne('SELECT COUNT(*) AS n'.self::JOINS.'WHERE '.$where,$params)['n'];
    }

    public function page(array $f,int $offset): array
    {
        [$where,$params]=$this->scope($f);
        return $this->query('SELECT dt.*,gv.ma_giang_vien,nd.ho_ten AS ten_giang_vien,nd.email AS email_giang_vien,0 AS con_lai,('.self::ACCEPTED.') AS accepted'.self::JOINS.'WHERE '.$where.' ORDER BY dt.created_at DESC,dt.id DESC LIMIT 10 OFFSET '.max(0,$offset),$params);
    }

    public function topic(int $id): ?array
    {
        return $this->queryOne('SELECT dt.*,gv.ma_giang_vien,nd.ho_ten AS ten_giang_vien,nd.email AS email_giang_vien,0 AS con_lai,('.self::ACCEPTED.') AS accepted'.self::JOINS.'WHERE dt.id=?',[$id]) ?: null;
    }

    public function counts(): array
    {
        $counts=[''=>0,'co_so_nganh'=>0,'chuyen_nganh'=>0];
        foreach($this->query("SELECT he_dao_tao,COUNT(*) AS n FROM de_tai WHERE trang_thai='da_duyet' GROUP BY he_dao_tao") as $row) {
            $counts[$row['he_dao_tao']]=(int)$row['n'];$counts['']+=(int)$row['n'];
        }
        return $counts;
    }

    public function lecturers(string $type,int $selected): array
    {
        $where=$type!==''?' AND dt.he_dao_tao=?':'';
        $params=$type!==''?[$type,$selected]:[$selected];
        return $this->query("SELECT gv.id,gv.ma_giang_vien,nd.ho_ten FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id WHERE EXISTS (SELECT 1 FROM de_tai dt WHERE dt.giang_vien_id=gv.id AND dt.trang_thai='da_duyet'".$where.') OR gv.id=? ORDER BY nd.ho_ten,gv.id',$params);
    }

    public function students(int $id): array
    {
        return $this->query("SELECT nd.ho_ten,nd.email,sv.ma_sinh_vien,sv.lop,dk.ngay_duyet,dk.trang_thai FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN sinh_vien sv ON sv.id=dk.sinh_vien_id JOIN nguoi_dung nd ON nd.id=sv.nguoi_dung_id WHERE dt.id=? AND dt.trang_thai='da_duyet' AND dk.trang_thai='da_duyet' ORDER BY dk.ngay_duyet DESC,dk.id DESC",[$id]);
    }
}
