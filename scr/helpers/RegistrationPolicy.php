<?php
class RegistrationPolicy {
    public const MODES = ['direct'=>'Đăng ký trực tiếp', 'manual'=>'Chờ Giảng viên duyệt'];
    public const KEYS = ['co_so_nganh'=>'dang_ky_csn_co_che', 'chuyen_nganh'=>'dang_ky_cn_co_che'];

    public static function mode($type) {
        if (!isset(self::KEYS[$type])) { throw new DomainException('Hệ đào tạo không hợp lệ.'); }
        $row = (new CaiDatModel())->getByKey(self::KEYS[$type]);
        $mode = $row ? $row['value'] : 'direct';
        if (!isset(self::MODES[$mode])) { throw new DomainException('Cơ chế đăng ký chưa được cấu hình hợp lệ.'); }
        return $mode;
    }

    // All registrations, decisions, withdrawals and settings use this lock first.
    // Serializes policy changes and cross-student decisions for this application's scale.
    public static function lock($db) {
        $rows = $db->query("SELECT key_name,value FROM cai_dat WHERE key_name IN ('dang_ky_csn_co_che','dang_ky_cn_co_che') ORDER BY key_name FOR UPDATE")->fetchAll();
        if (count($rows) !== 2) { throw new DomainException('Cần áp dụng migration 005 trước khi đăng ký hoặc đổi cấu hình.'); }
    }

    public static function needsReview() {
        foreach (array_keys(self::KEYS) as $type) { if (self::mode($type) === 'manual') { return true; } }
        return (bool)Database::getInstance()->getConnection()->query("SELECT 1 FROM dang_ky_de_tai WHERE trang_thai='cho_duyet' LIMIT 1")->fetchColumn();
    }

    public static function changeModes(array $input) {
        $db = Database::getInstance()->getConnection();
        $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $db->beginTransaction();
        try {
            self::lock($db);
            if (($input['xac_nhan'] ?? '') !== '1') { throw new DomainException('Vui lòng xác nhận việc chuyển cơ chế đăng ký.'); }
            $window = new DangKyThoiGian();
            foreach (self::KEYS as $type=>$key) {
                $current = self::mode($type);
                $mode = $input[$key] ?? '';
                if (!is_string($mode) || !isset(self::MODES[$mode])) { throw new DomainException('Cơ chế đăng ký không hợp lệ.'); }
                if (($input['cu_' . $key] ?? '') !== $current) { throw new DomainException('Cấu hình đã thay đổi. Hãy tải lại trang trước khi lưu.'); }
                if ($mode === $current) { continue; }
                if ($window->status($type)['can_register']) { throw new DomainException('Hãy đóng đăng ký ' . getHeDaoTaoLabel($type) . ' trước khi chuyển cơ chế.'); }
                $stmt = $db->prepare("SELECT COUNT(*) FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dt.he_dao_tao=? AND dk.trang_thai='cho_duyet'");
                $stmt->execute([$type]);
                if ($stmt->fetchColumn() > 0) { throw new DomainException('Còn yêu cầu chờ duyệt của hệ ' . getHeDaoTaoLabel($type) . '. Hãy xử lý trước khi chuyển.'); }
                (new CaiDatModel())->setValue($key, $mode);
            }
            auditSecurity('settings.registration_modes');
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) { $db->rollBack(); }
            throw $error;
        }
    }
}
