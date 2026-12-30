<?php
namespace App\Models;

final class LeaderReviewModel extends \BaseModel
{
    private const JOINS = ' FROM de_tai dt JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id ';

    private function scope(array $f): array
    {
        $where = "dt.trang_thai='cho_duyet'";
        $params = [];
        if ($f['loai']!=='') { $where.=' AND dt.he_dao_tao=?'; $params[]=$f['loai']; }
        if ($f['giang_vien']) { $where.=' AND gv.id=?'; $params[]=$f['giang_vien']; }
        if ($f['search']!=='') {
            $where.=' AND (LOCATE(?,dt.tieu_de)>0 OR LOCATE(?,nd.ho_ten)>0 OR LOCATE(?,gv.ma_giang_vien)>0)';
            array_push($params,...array_fill(0,3,$f['search']));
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
        return $this->query('SELECT dt.*,gv.ma_giang_vien,nd.ho_ten AS ten_giang_vien,nd.email AS email_giang_vien,0 AS con_lai'.self::JOINS.'WHERE '.$where.' ORDER BY dt.created_at DESC,dt.id DESC LIMIT 10 OFFSET '.max(0,$offset),$params);
    }

    public function lecturer(int $id): ?array
    {
        return $this->queryOne('SELECT gv.id FROM giang_vien gv WHERE gv.id=?',[$id]) ?: null;
    }

    public function lecturers(string $type,int $selected): array
    {
        $typeSql=$type!==''?' AND dt.he_dao_tao=?':'';
        $params=$type!==''?[$type,$selected]:[$selected];
        return $this->query("SELECT gv.id,gv.ma_giang_vien,nd.ho_ten FROM giang_vien gv JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id WHERE EXISTS (SELECT 1 FROM de_tai dt WHERE dt.giang_vien_id=gv.id AND dt.trang_thai='cho_duyet'".$typeSql.') OR gv.id=? ORDER BY nd.ho_ten,gv.id',$params);
    }
}
