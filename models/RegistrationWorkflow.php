<?php

trait RegistrationWorkflow {
    private function beginRegistrationWorkflow() {
        // Counts after waiting for a lock must observe the preceding commit.
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->db->beginTransaction();
        RegistrationPolicy::lock($this->db);
    }
    private function lockRegistrationScope($studentId, $topicId) {
        $topic = $this->queryOne('SELECT giang_vien_id FROM de_tai WHERE id=?', [$topicId]);
        if (!$topic) { throw new DomainException('Đề tài không tồn tại.'); }
        // Every registration/decision uses the same lock order.
        $lecturer = $this->queryOne('SELECT * FROM giang_vien WHERE id=? FOR UPDATE', [$topic['giang_vien_id']]);
        $student = $this->queryOne('SELECT * FROM sinh_vien WHERE id=? FOR UPDATE', [$studentId]);
        $topic = $this->queryOne('SELECT * FROM de_tai WHERE id=? FOR UPDATE', [$topicId]);
        if (!$lecturer || !$student || !$topic) { throw new DomainException('Hồ sơ không hợp lệ.'); }
        if ((int)$topic['giang_vien_id'] !== (int)$lecturer['id']) { throw new DomainException('Giảng viên của đề tài đã thay đổi. Vui lòng thử lại.'); }
        return [$topic, $lecturer, $student];
    }

    private function checkRegistrationCapacity($studentId, $topic, $lecturer) {
        if ($topic['trang_thai'] !== STATUS_DA_DUYET) { throw new DomainException('Đề tài chưa được duyệt.'); }
        $sameType = $this->queryOne("SELECT COUNT(*) AS total FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dk.sinh_vien_id=? AND dt.he_dao_tao=? AND dk.trang_thai='da_duyet'", [$studentId, $topic['he_dao_tao']]);
        if ($sameType['total'] > 0) { throw new DomainException('Sinh viên đã có đề tài được duyệt cùng hệ đào tạo.'); }
        $occupied = $this->queryOne("SELECT COUNT(*) AS total FROM dang_ky_de_tai WHERE de_tai_id=? AND trang_thai='da_duyet'", [$topic['id']]);
        if ($occupied['total'] >= min(1, (int)$topic['so_luong_sv'])) { throw new DomainException('Đề tài đã có sinh viên đăng ký.'); }
        $used = $this->queryOne("SELECT COUNT(DISTINCT dk.sinh_vien_id) AS total FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dt.giang_vien_id=? AND dt.he_dao_tao=? AND dk.trang_thai='da_duyet'", [$lecturer['id'], $topic['he_dao_tao']]);
        $column = $topic['he_dao_tao'] === 'co_so_nganh' ? 'gioi_han_sv_csn' : 'gioi_han_sv_cn';
        if ($used['total'] >= (int)$lecturer[$column]) { throw new DomainException('Giảng viên đã đủ số lượng sinh viên hướng dẫn.'); }
    }

    private function synchronizeRegistrationCount($topicId) {
        $stmt = $this->db->prepare("UPDATE de_tai SET so_luong_da_dang_ky=(SELECT COUNT(*) FROM dang_ky_de_tai WHERE de_tai_id=? AND trang_thai='da_duyet') WHERE id=?");
        $stmt->execute([$topicId, $topicId]);
    }

    private function registrationError($error) {
        if ($this->db->inTransaction()) { $this->db->rollBack(); }
        return ['success' => false, 'message' => $error instanceof DomainException ? $error->getMessage() : safeError($error)];
    }

    public function dangKyDeTai($sinhVienId, $deTaiId) {
        try {
            $this->beginRegistrationWorkflow();
            [$topic, $lecturer, $student] = $this->lockRegistrationScope($sinhVienId, $deTaiId);
            if (!hasRole(ROLE_SINH_VIEN) || (int)$student['nguoi_dung_id'] !== (int)($_SESSION['user_id'] ?? 0)) {
                throw new DomainException('Bạn không có quyền đăng ký cho sinh viên này.');
            }
            $registrationSetting = (new CaiDatModel())->getByKey('cho_phep_dang_ky');
            if ($registrationSetting && $registrationSetting['value'] === '0') { throw new DomainException('Đợt đăng ký đang đóng.'); }
            $window = (new DangKyThoiGian())->status($topic['he_dao_tao']);
            if (!$window['can_register']) { throw new DomainException($window['label'] . '. ' . $window['description']); }
            $this->checkRegistrationCapacity($sinhVienId, $topic, $lecturer);
            $pending = $this->queryOne("SELECT dk.id FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dk.sinh_vien_id=? AND dt.he_dao_tao=? AND dk.trang_thai='cho_duyet' LIMIT 1", [$sinhVienId, $topic['he_dao_tao']]);
            if ($pending) { throw new DomainException('Bạn đang có một yêu cầu chờ duyệt cùng hệ. Hãy rút hoặc chờ xử lý trước khi đăng ký tiếp.'); }
            $existing = $this->findOneBy(['sinh_vien_id'=>$sinhVienId, 'de_tai_id'=>$deTaiId]);
            if ($existing && $existing['trang_thai'] !== STATUS_TU_CHOI) { throw new DomainException('Bạn đã đăng ký đề tài này.'); }
            $mode = RegistrationPolicy::mode($topic['he_dao_tao']);
            $data = ['sinh_vien_id'=>$sinhVienId, 'de_tai_id'=>$deTaiId, 'co_che_dang_ky'=>$mode,
                'trang_thai'=>$mode === 'manual' ? STATUS_CHO_DUYET : STATUS_DA_DUYET,
                'ngay_dang_ky'=>date('Y-m-d H:i:s'), 'ngay_duyet'=>$mode === 'manual' ? null : date('Y-m-d H:i:s'),
                'nguoi_duyet_id'=>null, 'ly_do_tu_choi'=>null, 'giang_vien_cham_id'=>null, 'ngay_phan_cong_cham'=>null];
            if ($existing) { $this->update($existing['id'], $data); $registrationId = $existing['id']; } else { $registrationId = $this->insert($data); }
            $this->synchronizeRegistrationCount($deTaiId);
            auditSecurity($mode === 'manual' ? 'registration.requested' : 'registration.confirmed', (int)$registrationId);
            $this->db->commit();
            return ['success'=>true, 'pending'=>$mode === 'manual', 'message'=>$mode === 'manual' ? 'Đã gửi yêu cầu đăng ký. Vui lòng chờ Giảng viên duyệt.' : 'Đăng ký đề tài thành công.'];
        } catch (Throwable $error) { return $this->registrationError($error); }
    }

    private function decideRegistration($id, $status, $reason = null) {
        try {
            $this->beginRegistrationWorkflow();
            $registration = $this->findById($id);
            if (!$registration) { throw new DomainException('Đăng ký không tồn tại.'); }
            [$topic, $lecturer] = $this->lockRegistrationScope($registration['sinh_vien_id'], $registration['de_tai_id']);
            if (!hasRole(ROLE_LANH_DAO) && (!hasRole(ROLE_GIANG_VIEN) || (int)$lecturer['nguoi_dung_id'] !== (int)($_SESSION['user_id'] ?? 0))) {
                throw new DomainException('Bạn không có quyền xử lý đăng ký này.');
            }
            $registration = $this->queryOne('SELECT * FROM dang_ky_de_tai WHERE id=? FOR UPDATE', [$id]);
            if (!$registration) { throw new DomainException('Đăng ký không tồn tại.'); }
            if ($registration['trang_thai'] === $status) {
                $this->synchronizeRegistrationCount($topic['id']);
                $this->db->commit();
                return ['success' => true, 'changed' => false, 'message' => 'Đăng ký đã ở trạng thái này.'];
            }
            if ($registration['trang_thai'] !== STATUS_CHO_DUYET) { throw new DomainException('Chỉ xử lý đăng ký đang chờ duyệt.'); }
            if ($status === STATUS_DA_DUYET) {
                $this->checkRegistrationCapacity($registration['sinh_vien_id'], $topic, $lecturer);
            } else { $reason = ThongBaoPolicy::text($reason ?? '', 'Lý do từ chối', 1000, true); }
            $this->update($id, ['trang_thai' => $status, 'ly_do_tu_choi' => $reason,
                'nguoi_duyet_id' => $_SESSION['user_id'], 'ngay_duyet' => date('Y-m-d H:i:s')]);
            $notifications = new ThongBaoModel();
            if ($status === STATUS_DA_DUYET) {
                $notifications->thongBaoSinhVienDuocDuyet($registration['sinh_vien_id'], $topic['tieu_de']);
                // Reject competing requests only after a place has actually been awarded.
                $others = $this->query("SELECT dk.*,dt.tieu_de FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id
                    WHERE dk.trang_thai='cho_duyet' AND (dk.de_tai_id=? OR (dk.sinh_vien_id=? AND dt.he_dao_tao=?)) ORDER BY dk.id FOR UPDATE",
                    [$topic['id'], $registration['sinh_vien_id'], $topic['he_dao_tao']]);
                foreach ($others as $other) {
                    $autoReason = (int)$other['de_tai_id'] === (int)$topic['id'] ? 'Đề tài đã được duyệt cho sinh viên khác.' : 'Sinh viên đã có đề tài được duyệt cùng hệ.';
                    $this->update($other['id'], ['trang_thai'=>STATUS_TU_CHOI, 'ly_do_tu_choi'=>$autoReason, 'nguoi_duyet_id'=>$_SESSION['user_id'], 'ngay_duyet'=>date('Y-m-d H:i:s')]);
                    $notifications->thongBaoSinhVienBiTuChoi($other['sinh_vien_id'], $other['tieu_de'], $autoReason);
                }
            } else { $notifications->thongBaoSinhVienBiTuChoi($registration['sinh_vien_id'], $topic['tieu_de'], $reason); }
            $this->synchronizeRegistrationCount($topic['id']);
            auditSecurity('registration.' . $status, (int)$id);
            $this->db->commit();
            return ['success' => true, 'changed' => true, 'message' => 'Đã cập nhật đăng ký.'];
        } catch (Throwable $error) { return $this->registrationError($error); }
    }

    public function duyetSinhVien($dangKyId, $nguoiDuyetId) {
        if ((int)$nguoiDuyetId !== (int)($_SESSION['user_id'] ?? 0)) { return ['success' => false, 'message' => 'Người duyệt không hợp lệ.']; }
        return $this->decideRegistration($dangKyId, STATUS_DA_DUYET);
    }

    public function tuChoiSinhVien($dangKyId, $lyDo) {
        return $this->decideRegistration($dangKyId, STATUS_TU_CHOI, $lyDo);
    }

    public function xoaDangKyAnToan($id, $student = false, $redundantOnly = false, $withdraw = false) {
        try {
            $this->beginRegistrationWorkflow();
            $registration = $this->findById($id);
            if (!$registration) { throw new DomainException('Đăng ký không tồn tại.'); }
            [$topic, $lecturer, $profile] = $this->lockRegistrationScope($registration['sinh_vien_id'], $registration['de_tai_id']);
            $registration = $this->queryOne('SELECT * FROM dang_ky_de_tai WHERE id=? FOR UPDATE', [$id]);
            if (!$registration) { throw new DomainException('Đăng ký không tồn tại.'); }
            if ($student) {
                if (!hasRole(ROLE_SINH_VIEN) || (int)$profile['nguoi_dung_id'] !== (int)($_SESSION['user_id'] ?? 0)) { throw new DomainException('Bạn không có quyền xóa đăng ký này.'); }
            } elseif (!hasRole(ROLE_LANH_DAO) && (!hasRole(ROLE_GIANG_VIEN) || (int)$lecturer['nguoi_dung_id'] !== (int)($_SESSION['user_id'] ?? 0))) { throw new DomainException('Bạn không có quyền xóa đăng ký này.'); }
            if ($withdraw && (!$student || $registration['trang_thai'] !== STATUS_CHO_DUYET)) { throw new DomainException('Chỉ được rút yêu cầu đang chờ duyệt của chính bạn.'); }
            if (!$withdraw && $registration['trang_thai'] !== STATUS_TU_CHOI) {
                $other = $this->queryOne("SELECT COUNT(*) AS total FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dk.sinh_vien_id=? AND dt.he_dao_tao=? AND dk.trang_thai='da_duyet' AND dk.id<>?", [$registration['sinh_vien_id'], $topic['he_dao_tao'], $id]);
                if (!$redundantOnly || $student || $registration['trang_thai'] === STATUS_DA_DUYET || !$other['total']) { throw new DomainException('Chỉ được xóa đăng ký bị từ chối hoặc đăng ký chờ đã dư.'); }
            }
            $this->delete($id);
            $this->synchronizeRegistrationCount($topic['id']);
            auditSecurity($withdraw ? 'registration.withdrawn' : 'registration.deleted', (int)$id);
            $this->db->commit();
            return ['success'=>true, 'message'=>$withdraw ? 'Đã rút yêu cầu đăng ký.' : 'Xóa đăng ký thành công.'];
        } catch (Throwable $error) { return $this->registrationError($error); }
    }

    public function duyetHangLoat($ids, $actorId) {
        return $this->decideMany($ids, null, $actorId);
    }

    public function tuChoiHangLoat($ids, $reason) {
        return $this->decideMany($ids, $reason, $_SESSION['user_id'] ?? 0);
    }

    private function decideMany($ids, $reason, $actorId) {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || count($ids) > 500) { return ['success' => false, 'message' => 'Danh sách không hợp lệ.']; }
        // Preflight the whole set before changing any record.
        $initialPending = [];
        foreach ($ids as $id) { requireRegistrationOwner($id); $row = $this->findById($id); $initialPending[$id] = $row && $row['trang_thai'] === STATUS_CHO_DUYET; }
        $changed = 0;
        $failed = 0;
        $resolved = 0;
        foreach ($ids as $id) {
            $result = $reason === null ? $this->duyetSinhVien($id, $actorId) : $this->tuChoiSinhVien($id, $reason);
            if (!$result['success']) {
                $row = $this->findById($id);
                if ($reason === null && $initialPending[$id] && $row && $row['trang_thai'] === STATUS_TU_CHOI && in_array($row['ly_do_tu_choi'], ['Đề tài đã được duyệt cho sinh viên khác.','Sinh viên đã có đề tài được duyệt cùng hệ.'], true)) { $resolved++; }
                else { $failed++; }
            }
            elseif (!empty($result['changed'])) { $changed++; }
        }
        return ['success' => $failed === 0, 'so_duyet' => $changed, 'so_tu_choi' => $changed,
            'message' => "Đã cập nhật $changed đăng ký; $resolved yêu cầu đã tự từ chối theo kết quả duyệt; $failed đăng ký không đủ điều kiện."];
    }

    public function duyetTuDongThongMinh($lecturerId, $csn, $cn) {
        $lecturer = $this->queryOne('SELECT nguoi_dung_id FROM giang_vien WHERE id=?', [$lecturerId]);
        if (!$lecturer || (!hasRole(ROLE_LANH_DAO) && (int)$lecturer['nguoi_dung_id'] !== (int)($_SESSION['user_id'] ?? 0))) { return ['success' => false, 'message' => 'Không có quyền duyệt.']; }
        $rows = $this->query("SELECT dk.id, dt.he_dao_tao FROM dang_ky_de_tai dk JOIN de_tai dt ON dt.id=dk.de_tai_id WHERE dt.giang_vien_id=? AND dk.trang_thai='cho_duyet' ORDER BY dk.ngay_dang_ky, dk.id", [$lecturerId]);
        $count = 0;
        foreach ($rows as $row) {
            if (($row['he_dao_tao'] === 'co_so_nganh' && !$csn) || ($row['he_dao_tao'] === 'chuyen_nganh' && !$cn)) { continue; }
            $result = $this->duyetSinhVien($row['id'], $_SESSION['user_id']);
            if ($result['success'] && !empty($result['changed'])) { $count++; }
        }
        return ['success' => true, 'so_duyet' => $count, 'so_tu_choi' => 0, 'message' => 'Giữ chờ các đăng ký chưa đủ điều kiện.'];
    }
}
