<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * DANH SÁCH ĐỀ TÀI - PHIÊN BẢN CÔNG KHAI
 * Hiển thị tất cả đề tài đã duyệt của tất cả giảng viên
 */



$pageTitle = 'Danh sách đề tài - Khoa CNTT';

// Lấy các tham số lọc
$heDaoTao = isset($_GET['he_dao_tao']) ? trim($_GET['he_dao_tao']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$giangVienFilter = isset($_GET['giang_vien']) ? trim($_GET['giang_vien']) : '';
$sortBy = isset($_GET['sort']) ? trim($_GET['sort']) : 'created_at_desc';

// Kết nối database
$pdo = Database::getInstance()->getConnection();

// Lấy danh sách giảng viên cho bộ lọc
$sqlGiangVien = "SELECT gv.id, nd.ho_ten, nd.email 
                 FROM giang_vien gv 
                 JOIN nguoi_dung nd ON gv.nguoi_dung_id = nd.id 
                 ORDER BY nd.ho_ten ASC";
$stmtGV = $pdo->query($sqlGiangVien);
$danhSachGiangVien = $stmtGV->fetchAll(PDO::FETCH_ASSOC);

// Xây dựng câu truy vấn
$sql = "SELECT dt.*, 
               gv.ma_giang_vien,
               nd.ho_ten as ten_giang_vien,
               nd.email as email_giang_vien,
               (dt.so_luong_sv - dt.so_luong_da_dang_ky) as con_lai
        FROM de_tai dt
        JOIN giang_vien gv ON dt.giang_vien_id = gv.id
        JOIN nguoi_dung nd ON gv.nguoi_dung_id = nd.id
        WHERE dt.trang_thai = 'da_duyet'
        AND dt.so_luong_da_dang_ky < dt.so_luong_sv";

$params = [];

if ($heDaoTao !== '' && in_array($heDaoTao, ['co_so_nganh', 'chuyen_nganh'])) {
    $sql .= " AND dt.he_dao_tao = :he_dao_tao";
    $params['he_dao_tao'] = $heDaoTao;
}

if ($giangVienFilter !== '') {
    $sql .= " AND gv.id = :giang_vien_id";
    $params['giang_vien_id'] = $giangVienFilter;
}

if ($search !== '') {
    $searchValue = '%' . $search . '%';
    $sql .= " AND (dt.tieu_de LIKE :search1 OR dt.mo_ta LIKE :search2 OR nd.ho_ten LIKE :search3)";
    $params['search1'] = $searchValue;
    $params['search2'] = $searchValue;
    $params['search3'] = $searchValue;
}

// Sắp xếp
switch ($sortBy) {
    case 'name_asc':
        $sql .= " ORDER BY dt.tieu_de ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY dt.tieu_de DESC";
        break;
    case 'slots_desc':
        $sql .= " ORDER BY con_lai DESC";
        break;
    case 'slots_asc':
        $sql .= " ORDER BY con_lai ASC";
        break;
    case 'created_at_asc':
        $sql .= " ORDER BY dt.created_at ASC";
        break;
    default:
        $sql .= " ORDER BY dt.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$danhSachDeTai = $stmt->fetchAll(PDO::FETCH_ASSOC);

