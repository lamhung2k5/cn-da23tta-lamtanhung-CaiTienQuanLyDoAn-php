<?php
namespace App\Models;
/** Read-only joins for the new dashboard. Mutation policy stays in existing Models. */
final class StudentTopicModel extends \BaseModel
{
    public function registrations(int $studentId): array
    {
        return $this->query("SELECT dt.*,dk.id AS registration_id,dk.trang_thai AS registration_status,dk.ngay_dang_ky,dk.ly_do_tu_choi AS registration_reason,
            nd.ho_ten AS ten_giang_vien,
            (LEAST(1,dt.so_luong_sv)-(SELECT COUNT(*) FROM dang_ky_de_tai r WHERE r.de_tai_id=dt.id AND r.trang_thai='da_duyet')) AS con_lai
            FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id
            JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id
            WHERE dk.sinh_vien_id=? ORDER BY dk.ngay_dang_ky DESC,dk.id DESC",[$studentId]);
    }
}
