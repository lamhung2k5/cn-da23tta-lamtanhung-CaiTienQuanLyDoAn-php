<?php
namespace App\Models;

/** Preserve the legacy detail visibility independently of catalog capacity and filters. */
final class StudentTopicDetailModel extends \BaseModel
{
    public function visible(int $studentId,int $topicId): ?array
    {
        return $this->queryOne("SELECT dt.*,gv.ma_giang_vien,gv.gioi_han_sv_csn,gv.gioi_han_sv_cn,nd.ho_ten AS ten_giang_vien,
            dk.id AS registration_id,dk.trang_thai AS registration_status,dk.ngay_dang_ky,dk.ly_do_tu_choi AS registration_reason,
            (SELECT COUNT(DISTINCT r.sinh_vien_id) FROM dang_ky_de_tai r JOIN de_tai x ON x.id=r.de_tai_id WHERE x.giang_vien_id=dt.giang_vien_id AND x.he_dao_tao=dt.he_dao_tao AND r.trang_thai='da_duyet') AS so_sv_gv,
            (LEAST(1,dt.so_luong_sv)-(SELECT COUNT(*) FROM dang_ky_de_tai r WHERE r.de_tai_id=dt.id AND r.trang_thai='da_duyet')) AS con_lai
            FROM de_tai dt JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id
            LEFT JOIN dang_ky_de_tai dk ON dk.de_tai_id=dt.id AND dk.sinh_vien_id=?
            WHERE dt.id=? AND (dt.trang_thai='da_duyet' OR dk.id IS NOT NULL)",[$studentId,$topicId])?:null;
    }
}
