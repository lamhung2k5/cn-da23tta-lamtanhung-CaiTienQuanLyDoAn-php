<?php
namespace App\Models;
final class LecturerDashboardModel extends \BaseModel
{
    public function pending(int $lecturerId): array
    {
        return $this->query("SELECT dk.id,dk.de_tai_id,dk.ngay_dang_ky,sv.ma_sinh_vien,sv.lop,nd.ho_ten AS ten_sinh_vien,nd.email AS email_sinh_vien,
          dt.tieu_de,dt.he_dao_tao,dt.trang_thai AS topic_status,dt.so_luong_sv,
          (SELECT COUNT(*) FROM dang_ky_de_tai occupied WHERE occupied.de_tai_id=dt.id AND occupied.trang_thai='da_duyet') AS occupied
          FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id JOIN sinh_vien sv ON sv.id=dk.sinh_vien_id JOIN nguoi_dung nd ON nd.id=sv.nguoi_dung_id
          WHERE dt.giang_vien_id=? AND dk.trang_thai='cho_duyet' AND NOT EXISTS (
            SELECT 1 FROM dang_ky_de_tai accepted JOIN de_tai accepted_topic ON accepted_topic.id=accepted.de_tai_id
            WHERE accepted.sinh_vien_id=dk.sinh_vien_id AND accepted.trang_thai='da_duyet' AND accepted_topic.he_dao_tao=dt.he_dao_tao)
          ORDER BY dk.ngay_dang_ky DESC,dk.id DESC",[$lecturerId]);
    }
    public function guidance(int $lecturerId): array
    {
        $counts=['co_so_nganh'=>0,'chuyen_nganh'=>0];
        foreach($this->query("SELECT dt.he_dao_tao,COUNT(DISTINCT dk.sinh_vien_id) AS total FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dt.giang_vien_id=? AND dk.trang_thai='da_duyet' GROUP BY dt.he_dao_tao",[$lecturerId]) as $row)$counts[$row['he_dao_tao']]=(int)$row['total'];
        return $counts;
    }
    public function recent(int $lecturerId): array
    {
        return $this->query("SELECT dt.*,(LEAST(1,dt.so_luong_sv)-(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet')) AS con_lai FROM de_tai dt WHERE dt.giang_vien_id=? ORDER BY dt.created_at DESC,dt.id DESC LIMIT 5",[$lecturerId]);
    }
}
