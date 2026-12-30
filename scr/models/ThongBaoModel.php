<?php
/**
 * THÔNG BÁO MODEL
 */

require_once 'BaseModel.php';

class ThongBaoModel extends BaseModel {
    protected $table = 'thong_bao';

    public function countPublicAnnouncements(): int {
        return (int)$this->queryOne("SELECT COUNT(*) AS total FROM thong_bao WHERE nguoi_nhan_id IS NULL
            AND trang_thai='mo' AND (ngay_bat_dau IS NULL OR ngay_bat_dau<=?)
            AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc>=?)", [date('Y-m-d'), date('Y-m-d')])['total'];
    }

    public function publicAnnouncementsPage(int $limit, int $offset = 0): array {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        return $this->query("SELECT * FROM thong_bao WHERE nguoi_nhan_id IS NULL
            AND trang_thai='mo' AND (ngay_bat_dau IS NULL OR ngay_bat_dau<=?)
            AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc>=?)
            ORDER BY created_at DESC,id DESC LIMIT $limit OFFSET $offset", [date('Y-m-d'), date('Y-m-d')]);
    }

    public function getPublicAnnouncement($id, $preview = false) {
        $row = $this->queryOne('SELECT * FROM thong_bao WHERE id=? AND nguoi_nhan_id IS NULL', [$id]);
        return $row && ($preview || ThongBaoPolicy::state($row) === 'active') ? $row : null;
    }

    public function listPublicForManagement($search = '', $state = '') {
        $rows = $this->query('SELECT * FROM thong_bao WHERE nguoi_nhan_id IS NULL ORDER BY created_at DESC,id DESC');
        return array_values(array_filter($rows, static function ($row) use ($search, $state) {
            return ($state === '' || ThongBaoPolicy::state($row) === $state)
                && ($search === '' || mb_stripos($row['tieu_de'] . ' ' . $row['noi_dung'], $search, 0, 'UTF-8') !== false);
        }));
    }

    public function savePublicAnnouncement($id, array $input) {
        $data = ['tieu_de'=>ThongBaoPolicy::text($input['tieu_de'] ?? '', 'Tiêu đề', 500, true),
            'noi_dung'=>ThongBaoPolicy::text($input['noi_dung'] ?? '', 'Nội dung', 15000, true),
            'trang_thai'=>ThongBaoPolicy::visibility($input['trang_thai'] ?? 'khoa'), 'loai_thong_bao'=>'thong_bao', 'link'=>null];
        $data += ThongBaoPolicy::dates($input);
        $data['loai'] = $input['loai'] ?? 'info';
        if (!in_array($data['loai'], ['info','success','warning','danger'], true)) { throw new DomainException('Loại thông báo không hợp lệ.'); }
        if ($id !== null) {
            $id = ThongBaoPolicy::positiveId($id);
            if (!$this->getPublicAnnouncement($id, true)) { throw new DomainException('Không tìm thấy thông báo công khai.'); }
            $this->update($id, $data);
            return $id;
        }
        return $this->insert($data + ['nguoi_nhan_id'=>null]);
    }

    public function changePublicAnnouncement($id, $action) {
        $id = ThongBaoPolicy::positiveId($id);
        $row = $this->getPublicAnnouncement($id, true);
        if (!$row) { throw new DomainException('Không tìm thấy thông báo công khai.'); }
        if ($action === 'delete') { return $this->delete($id); }
        if ($action === 'toggle_status') { return $this->update($id, ['trang_thai'=>$row['trang_thai'] === 'mo' ? 'khoa' : 'mo']); }
        throw new DomainException('Thao tác không hợp lệ.');
    }

    /**
     * Tạo thông báo mới
     */
    public function taoThongBao($nguoiNhanId, $tieuDe, $noiDung, $loai = 'info', $link = null) {
        return $this->insert([
            'nguoi_nhan_id' => $nguoiNhanId,
            'tieu_de' => $tieuDe,
            'noi_dung' => $noiDung,
            'loai' => $loai,
            'link' => $link,
            'da_doc' => 0
        ]);
    }

    /**
     * Lấy thông báo của người dùng
     */
    public function getThongBaoByNguoiDung($nguoiDungId, $limit = 10) {
        $sql = "SELECT * FROM {$this->table}
                WHERE nguoi_nhan_id = :nguoi_nhan_id
                ORDER BY created_at DESC,id DESC
                LIMIT {$limit}";

        return $this->query($sql, ['nguoi_nhan_id' => $nguoiDungId]);
    }

    /**
     * Đếm thông báo chưa đọc
     */
    public function countChuaDoc($nguoiDungId) {
        return $this->count([
            'nguoi_nhan_id' => $nguoiDungId,
            'da_doc' => 0
        ]);
    }

    /**
     * Đánh dấu đã đọc
     */
    public function danhDauDaDoc($thongBaoId) {
        return $this->update($thongBaoId, ['da_doc' => 1]);
    }

    /**
     * Đánh dấu tất cả đã đọc
     */
    public function danhDauTatCaDaDoc($nguoiDungId) {
        $sql = "UPDATE {$this->table} SET da_doc = 1 WHERE nguoi_nhan_id = :nguoi_nhan_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['nguoi_nhan_id' => $nguoiDungId]);
    }

    /**
     * Gửi thông báo khi đề tài được duyệt
     */
    public function thongBaoDeTaiDuocDuyet($giangVienId, $tenDeTai) {
        // Lấy nguoi_dung_id từ giang_vien_id
        $sql = "SELECT nguoi_dung_id FROM giang_vien WHERE id = :id";
        $gv = $this->queryOne($sql, ['id' => $giangVienId]);

        if ($gv) {
            return $this->taoThongBao(
                $gv['nguoi_dung_id'],
                'Đề tài được duyệt',
                "Đề tài \"{$tenDeTai}\" của bạn đã được lãnh đạo phê duyệt.",
                'success',
                'giang_vien/danh_sach_de_tai.php'
            );
        }
        return false;
    }

    /**
     * Gửi thông báo khi đề tài bị từ chối
     */
    public function thongBaoDeTaiBiTuChoi($giangVienId, $tenDeTai, $lyDo) {
        $sql = "SELECT nguoi_dung_id FROM giang_vien WHERE id = :id";
        $gv = $this->queryOne($sql, ['id' => $giangVienId]);

        if ($gv) {
            return $this->taoThongBao(
                $gv['nguoi_dung_id'],
                'Đề tài bị từ chối',
                "Đề tài \"{$tenDeTai}\" của bạn đã bị từ chối. Lý do: {$lyDo}",
                'danger',
                'giang_vien/danh_sach_de_tai.php'
            );
        }
        return false;
    }

    /**
     * Gửi thông báo khi sinh viên đăng ký đề tài
     */
    public function thongBaoSinhVienDangKy($giangVienId, $tenSinhVien, $tenDeTai, $pending = false) {
        $sql = "SELECT nguoi_dung_id FROM giang_vien WHERE id = :id";
        $gv = $this->queryOne($sql, ['id' => $giangVienId]);

        if ($gv) {
            return $this->taoThongBao(
                $gv['nguoi_dung_id'],
                $pending ? 'Có yêu cầu đăng ký cần duyệt' : 'Có sinh viên đăng ký đề tài',
                $pending ? "Sinh viên {$tenSinhVien} gửi yêu cầu đăng ký đề tài \"{$tenDeTai}\". Vui lòng xét duyệt." : "Sinh viên {$tenSinhVien} đã đăng ký đề tài \"{$tenDeTai}\" của bạn.",
                'info',
                $pending ? 'giang_vien/duyet_sinh_vien.php' : 'giang_vien/danh_sach_sinh_vien.php'
            );
        }
        return false;
    }

    /**
     * Gửi thông báo khi giảng viên duyệt sinh viên
     */
    public function thongBaoSinhVienDuocDuyet($sinhVienId, $tenDeTai) {
        $sql = "SELECT nguoi_dung_id FROM sinh_vien WHERE id = :id";
        $sv = $this->queryOne($sql, ['id' => $sinhVienId]);

        if ($sv) {
            return $this->taoThongBao(
                $sv['nguoi_dung_id'],
                'Đăng ký đề tài được duyệt',
                "Đăng ký đề tài \"{$tenDeTai}\" của bạn đã được giảng viên phê duyệt.",
                'success',
                'sinh_vien/de_tai_cua_toi.php'
            );
        }
        return false;
    }

    /**
     * Gửi thông báo khi giảng viên từ chối sinh viên
     */
    public function thongBaoSinhVienBiTuChoi($sinhVienId, $tenDeTai, $lyDo) {
        $sql = "SELECT nguoi_dung_id FROM sinh_vien WHERE id = :id";
        $sv = $this->queryOne($sql, ['id' => $sinhVienId]);

        if ($sv) {
            return $this->taoThongBao(
                $sv['nguoi_dung_id'],
                'Đăng ký đề tài bị từ chối',
                "Đăng ký đề tài \"{$tenDeTai}\" của bạn đã bị từ chối. Lý do: {$lyDo}",
                'warning',
                'sinh_vien/danh_sach_de_tai.php'
            );
        }
        return false;
    }

    /**
     * Lấy thông báo công khai (cho trang chủ)
     * Chỉ lấy thông báo đang trong khoảng thời gian hiệu lực
     */
    public function getThongBaoCongKhai($limit = 5) {
        $today = date('Y-m-d');
        $sql = "SELECT * FROM {$this->table}
                WHERE nguoi_nhan_id IS NULL
                AND trang_thai = 'mo'
                AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= '{$today}')
                AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc >= '{$today}')
                ORDER BY created_at DESC,id DESC
                LIMIT {$limit}";

        return $this->query($sql);
    }

    /**
     * Lấy TẤT CẢ thông báo công khai (cho trang quản lý - không lọc theo ngày)
     */
    public function getAllThongBaoCongKhai($limit = 50) {
        $sql = "SELECT * FROM {$this->table}
                WHERE nguoi_nhan_id IS NULL
                ORDER BY created_at DESC,id DESC
                LIMIT {$limit}";

        return $this->query($sql);
    }

    /**
     * Tạo thông báo công khai
     */
    public function taoThongBaoCongKhai($tieuDe, $noiDung, $loai = 'info', $link = null, $loaiThongBao = 'thong_bao', $ngayBatDau = null, $ngayKetThuc = null, $trangThai = 'mo') {
        // Use NULL for public announcements
        $pdo = $this->db->prepare("INSERT INTO {$this->table} (nguoi_nhan_id, tieu_de, noi_dung, loai, link, da_doc, loai_thong_bao, ngay_bat_dau, ngay_ket_thuc, trang_thai) VALUES (NULL, ?, ?, ?, ?, 0, ?, ?, ?, ?)");
        return $pdo->execute([$tieuDe, $noiDung, $loai, $link, $loaiThongBao, $ngayBatDau, $ngayKetThuc, $trangThai]);
    }

    /**
     * Lấy thông báo đồ án đang hoạt động (theo ngày và trạng thái)
     */
    public function getThongBaoDoAnActive($limit = 5) {
        $today = date('Y-m-d');
        $sql = "SELECT * FROM {$this->table}
                WHERE nguoi_nhan_id IS NULL
                AND loai_thong_bao = 'thong_bao_do_an'
                AND trang_thai = 'mo'
                AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= '{$today}')
                AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc >= '{$today}')
                ORDER BY created_at DESC,id DESC
                LIMIT {$limit}";

        return $this->query($sql);
    }

    /**
     * Lấy thông báo đồ án
     */
    public function getThongBaoDoAn($limit = 5) {
        $sql = "SELECT * FROM {$this->table}
                WHERE nguoi_nhan_id IS NULL AND loai_thong_bao = 'thong_bao_do_an'
                ORDER BY created_at DESC,id DESC
                LIMIT {$limit}";

        return $this->query($sql);
    }

    /**
     * Cập nhật thông báo
     */
    public function capNhatThongBao($id, $tieuDe, $noiDung, $loai = 'info', $link = null, $loaiThongBao = 'thong_bao', $ngayBatDau = null, $ngayKetThuc = null, $trangThai = 'mo') {
        $sql = "UPDATE {$this->table} SET tieu_de = ?, noi_dung = ?, loai = ?, link = ?, loai_thong_bao = ?, ngay_bat_dau = ?, ngay_ket_thuc = ?, trang_thai = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$tieuDe, $noiDung, $loai, $link, $loaiThongBao, $ngayBatDau, $ngayKetThuc, $trangThai, $id]);
    }

    /**
     * Khóa/Mở thông báo
     */
    public function toggleTrangThai($id) {
        $tb = $this->findById($id);
        if ($tb) {
            $newStatus = $tb['trang_thai'] === 'mo' ? 'khoa' : 'mo';
            return $this->update($id, ['trang_thai' => $newStatus]);
        }
        return false;
    }

    /**
     * Kiểm tra trang thái của trang thông báo đồ án
     * Trả về true nếu đang mở, false nếu đang khóa
     */
    public function kiemTraTrangThaiThongBaoDoAn() {
        $today = date('Y-m-d');
        $sql = "SELECT COUNT(*) as dem FROM {$this->table}
                WHERE nguoi_nhan_id IS NULL
                AND loai_thong_bao = 'thong_bao_do_an'
                AND trang_thai = 'mo'
                AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= '{$today}')
                AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc >= '{$today}')";

        $result = $this->queryOne($sql);
        return ($result['dem'] ?? 0) > 0;
    }
}
