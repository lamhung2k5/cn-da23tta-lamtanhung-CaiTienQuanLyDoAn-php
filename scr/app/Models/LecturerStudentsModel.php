<?php
namespace App\Models;

final class LecturerStudentsModel extends \BaseModel
{
    private function scope(int $teacher, array $filters): array
    {
        $where = "dt.giang_vien_id = ? AND dk.trang_thai = 'da_duyet'";
        $params = [$teacher];
        if ($filters['loai'] !== '') {
            $where .= ' AND dt.he_dao_tao = ?';
            $params[] = $filters['loai'];
        }
        if ($filters['search'] !== '') {
            $where .= ' AND (LOCATE(?, nd.ho_ten) > 0 OR LOCATE(?, sv.ma_sinh_vien) > 0 OR LOCATE(?, sv.lop) > 0 OR LOCATE(?, dt.tieu_de) > 0)';
            array_push($params, ...array_fill(0, 4, $filters['search']));
        }
        return [$where, $params];
    }

    private const JOINS = ' FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id = dk.de_tai_id JOIN sinh_vien sv ON sv.id = dk.sinh_vien_id JOIN nguoi_dung nd ON nd.id = sv.nguoi_dung_id ';

    public function total(int $teacher, array $filters): int
    {
        [$where, $params] = $this->scope($teacher, $filters);
        return (int)$this->queryOne('SELECT COUNT(*) AS n'.self::JOINS.'WHERE '.$where, $params)['n'];
    }

    public function page(int $teacher, array $filters, int $offset): array
    {
        [$where, $params] = $this->scope($teacher, $filters);
        $offset = max(0, $offset);
        return $this->query('SELECT dt.*, dk.id AS registration_id, dk.ngay_duyet, sv.ma_sinh_vien, sv.lop, nd.ho_ten AS student_name, nd.email AS student_email, 0 AS con_lai'.self::JOINS.'WHERE '.$where.' ORDER BY dk.ngay_duyet DESC, dk.id DESC LIMIT 10 OFFSET '.$offset, $params);
    }

    public function counts(int $teacher): array
    {
        $counts = [''=>0, 'co_so_nganh'=>0, 'chuyen_nganh'=>0];
        foreach ($this->query("SELECT dt.he_dao_tao, COUNT(*) AS n".self::JOINS."WHERE dt.giang_vien_id = ? AND dk.trang_thai = 'da_duyet' GROUP BY dt.he_dao_tao", [$teacher]) as $row) {
            $counts[$row['he_dao_tao']] = (int)$row['n'];
            $counts[''] += (int)$row['n'];
        }
        return $counts;
    }
}
