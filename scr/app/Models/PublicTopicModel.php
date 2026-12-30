<?php
namespace App\Models;

/** Read-only public catalog. Same visibility, filters and ordering as the legacy route. */
final class PublicTopicModel
{
    private \PDO $pdo;
    public function __construct(?\PDO $pdo = null) { $this->pdo = $pdo ?? \Database::getInstance()->getConnection(); }
    public function lecturers(): array
    {
        return $this->pdo->query('SELECT gv.id, nd.ho_ten, nd.email FROM giang_vien gv JOIN nguoi_dung nd ON gv.nguoi_dung_id = nd.id ORDER BY nd.ho_ten ASC')->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function search(array $filters): array
    {
        $sql = "SELECT dt.*, gv.ma_giang_vien, nd.ho_ten as ten_giang_vien, nd.email as email_giang_vien,
            (dt.so_luong_sv - dt.so_luong_da_dang_ky) as con_lai
            FROM de_tai dt JOIN giang_vien gv ON dt.giang_vien_id = gv.id
            JOIN nguoi_dung nd ON gv.nguoi_dung_id = nd.id
            WHERE dt.trang_thai = 'da_duyet' AND dt.so_luong_da_dang_ky < dt.so_luong_sv";
        $params = [];
        if (in_array($filters['he_dao_tao'], ['co_so_nganh', 'chuyen_nganh'], true)) {
            $sql .= ' AND dt.he_dao_tao = :he_dao_tao'; $params['he_dao_tao'] = $filters['he_dao_tao'];
        }
        if ($filters['giang_vien'] !== '') { $sql .= ' AND gv.id = :giang_vien_id'; $params['giang_vien_id'] = $filters['giang_vien']; }
        if ($filters['search'] !== '') {
            $sql .= ' AND (dt.tieu_de LIKE :search1 OR dt.mo_ta LIKE :search2 OR nd.ho_ten LIKE :search3)';
            foreach (['search1','search2','search3'] as $key) $params[$key] = '%' . $filters['search'] . '%';
        }
        $orders = ['name_asc'=>'dt.tieu_de ASC', 'name_desc'=>'dt.tieu_de DESC', 'slots_desc'=>'con_lai DESC',
            'slots_asc'=>'con_lai ASC', 'created_at_asc'=>'dt.created_at ASC'];
        $sql .= ' ORDER BY ' . ($orders[$filters['sort']] ?? 'dt.created_at DESC');
        $stmt = $this->pdo->prepare($sql); $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
