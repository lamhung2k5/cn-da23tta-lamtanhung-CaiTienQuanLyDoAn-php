<?php
namespace App\Models;

final class LeaderDashboardModel extends \BaseModel
{
    private const TOPIC = 'SELECT dt.*,gv.ma_giang_vien,nd.ho_ten AS ten_giang_vien,nd.email AS email_giang_vien,0 AS con_lai FROM de_tai dt JOIN giang_vien gv ON gv.id=dt.giang_vien_id JOIN nguoi_dung nd ON nd.id=gv.nguoi_dung_id ';

    public function counts(): array
    {
        $counts = ['co_so_nganh'=>0,'chuyen_nganh'=>0];
        foreach ($this->query("SELECT he_dao_tao,COUNT(*) AS n FROM de_tai WHERE trang_thai='cho_duyet' GROUP BY he_dao_tao") as $row) {
            $counts[$row['he_dao_tao']] = (int)$row['n'];
        }
        return $counts;
    }

    public function recent(string $type): array
    {
        return $this->query(self::TOPIC."WHERE dt.trang_thai='cho_duyet' AND dt.he_dao_tao=? ORDER BY dt.created_at DESC,dt.id DESC LIMIT 20",[$type]);
    }

    public function topic(int $id, bool $lock = false): ?array
    {
        return $this->queryOne(self::TOPIC.'WHERE dt.id=?'.($lock?' FOR UPDATE':''),[$id]) ?: null;
    }

    public function history(int $topic, int $actor, string $status, ?string $reason): void
    {
        $statement = $this->db->prepare("INSERT INTO lich_su_duyet_de_tai (de_tai_id,nguoi_duyet_id,trang_thai_cu,trang_thai_moi,ly_do) VALUES (?,?,'cho_duyet',?,?)");
        $statement->execute([$topic,$actor,$status,$reason]);
    }
}
