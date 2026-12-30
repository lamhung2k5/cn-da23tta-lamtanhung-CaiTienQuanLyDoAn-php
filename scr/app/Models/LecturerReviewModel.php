<?php
namespace App\Models;

final class LecturerReviewModel extends \BaseModel
{
    private const JOINS = ' FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN sinh_vien sv ON sv.id=dk.sinh_vien_id JOIN nguoi_dung nd ON nd.id=sv.nguoi_dung_id ';

    private function scope(int $teacher, array $f): array
    {
        $where = "dt.giang_vien_id=? AND dk.trang_thai='cho_duyet' AND NOT EXISTS (SELECT 1 FROM dang_ky_de_tai accepted JOIN de_tai accepted_topic ON accepted_topic.id=accepted.de_tai_id WHERE accepted.sinh_vien_id=dk.sinh_vien_id AND accepted.trang_thai='da_duyet' AND accepted_topic.he_dao_tao=dt.he_dao_tao)";
        $params = [$teacher];
        if ($f['loai'] !== '') { $where .= ' AND dt.he_dao_tao=?'; $params[] = $f['loai']; }
        if ($f['xem']) { $where .= ' AND dt.id=?'; $params[] = $f['xem']; }
        if ($f['search'] !== '') {
            $where .= ' AND (LOCATE(?,sv.ma_sinh_vien)>0 OR LOCATE(?,nd.ho_ten)>0 OR LOCATE(?,sv.lop)>0 OR LOCATE(?,dt.tieu_de)>0)';
            array_push($params, ...array_fill(0,4,$f['search']));
        }
        foreach (['search_mssv'=>'sv.ma_sinh_vien','search_ten'=>'nd.ho_ten','search_lop'=>'sv.lop'] as $key=>$column) {
            if ($f[$key] !== '') { $where .= ' AND LOCATE(?,'.$column.')>0'; $params[] = $f[$key]; }
        }
        return [$where,$params];
    }

    public function total(int $teacher, array $f): int
    {
        [$where,$params] = $this->scope($teacher,$f);
        return (int)$this->queryOne('SELECT COUNT(*) AS n'.self::JOINS.'WHERE '.$where,$params)['n'];
    }

    public function page(int $teacher, array $f, int $offset): array
    {
        [$where,$params] = $this->scope($teacher,$f);
        $offset = max(0,$offset);
        return $this->query("SELECT dt.*, dk.id, dk.de_tai_id, dk.ngay_dang_ky, sv.ma_sinh_vien, sv.lop, nd.ho_ten AS ten_sinh_vien, nd.email AS email_sinh_vien, dt.trang_thai AS topic_status, 0 AS con_lai, (SELECT COUNT(*) FROM dang_ky_de_tai occupied WHERE occupied.de_tai_id=dt.id AND occupied.trang_thai='da_duyet') AS occupied".self::JOINS.'WHERE '.$where.' ORDER BY dk.ngay_dang_ky DESC,dk.id DESC LIMIT 10 OFFSET '.$offset,$params);
    }

    public function ownedRegistration(int $teacher,int $id): ?array
    {
        return $this->queryOne('SELECT dk.* FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dt.giang_vien_id=? AND dk.id=?',[$teacher,$id]) ?: null;
    }

    public function ownedTopic(int $teacher,int $id): ?array
    {
        return $this->queryOne('SELECT dt.*,0 AS con_lai FROM de_tai dt WHERE dt.giang_vien_id=? AND dt.id=?',[$teacher,$id]) ?: null;
    }
}
