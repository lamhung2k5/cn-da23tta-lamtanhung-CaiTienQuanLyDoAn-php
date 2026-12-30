<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\View;
use App\Services\LeaderApprovedService;
use App\Services\LeaderAssignmentService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderAssignmentViewModel as VM;
use App\ViewModels\LeaderDashboardViewModel;
use Throwable;

/**
 * Phân công giảng viên chấm (Lãnh đạo). Controller mẫu của dự án.
 *
 * GET               trang danh sách
 * GET  ?api=topic   chi tiết đề tài (JSON)
 * POST              lưu phân công ($legacy: URL xử lý cũ, chỉ nhận POST và luôn trả JSON)
 */
final class LeaderAssignmentController extends BaseController
{
    public function show(bool $legacy = false): void
    {
        $this->requireRole(ROLE_LANH_DAO);
        header('Cache-Control: no-store');

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $allowed = $legacy ? ['POST'] : ['GET', 'POST'];
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            $this->deny(405);
        }

        $api = is_string($_GET['api'] ?? null) ? $_GET['api'] : '';
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if ($method === 'POST' && !$this->validateCsrf($token)) {
            $this->deny(403);
        }

        try {
            $service = new LeaderAssignmentService();
            if ($method === 'POST') {
                $this->save($service, $legacy);
                return;
            }
            if ($api === 'topic') {
                $this->topic();
                return;
            }
            if ($api !== '') {
                throw new TopicManagementException('Yêu cầu không hợp lệ.');
            }
            $this->index($service);
        } catch (Throwable $error) {
            $this->fail($error, $method, $legacy, $api);
        }
    }

    private function index(LeaderAssignmentService $service): void
    {
        $vm = array_replace(VM::base(), $service->data($_GET));
        $vm['initialId'] = 0;
        $vm['content'] = View::render('leaders/assignment', $vm);
        $this->render('layouts/workspace', $vm);
    }

    private function save(LeaderAssignmentService $service, bool $legacy): void
    {
        $input = $_POST;
        // Biểu mẫu cũ gửi giang_vien_id; chuỗi rỗng nghĩa là hủy phân công.
        if ($legacy && isset($input['giang_vien_id']) && !isset($input['giang_vien_cham_id'])) {
            $input['giang_vien_cham_id'] = $input['giang_vien_id'] === '' ? 0 : $input['giang_vien_id'];
        }

        $result = $service->save($input);
        if ($legacy || $this->wantsJson()) {
            $this->json(['success' => true] + $result);
            return;
        }
        $this->flash('success', $result['message']);
        $this->redirect(VM::url($_POST));
    }

    private function topic(): void
    {
        $id = is_scalar($_GET['id'] ?? null) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
        if (!$id || $id < 1) {
            throw new TopicManagementException('Đề tài không hợp lệ.');
        }

        $topic = LeaderDashboardViewModel::document((new LeaderApprovedService())->approved($id));
        $this->json([
            'success' => true,
            'html' => View::render('topics/partials/document', ['topic' => $topic]),
            'footer' => '',
            'category' => $topic['category'],
            'categoryLabel' => $topic['categoryLabel'],
        ]);
    }

    /** Lỗi nghiệp vụ giữ mã và thông báo riêng; lỗi khác được ghi log và trả 503. */
    private function fail(Throwable $error, string $method, bool $legacy, string $api): void
    {
        $known = $error instanceof TopicManagementException;
        if (!$known) {
            $this->logError($error);
        }
        $status = $known ? $error->status : 503;
        $message = $known ? $error->getMessage() : 'Chưa thể tải hoặc lưu phân công. Vui lòng thử lại.';

        if ($legacy || $api !== '' || ($method === 'POST' && $this->wantsJson())) {
            $this->json(['success' => false, 'message' => $message], $status);
            return;
        }
        if ($method === 'POST') {
            $this->flash('error', $message);
            $this->redirect(VM::url($_POST));
            return;
        }

        http_response_code($status);
        $vm = VM::base();
        $vm['message'] = $message;
        $vm['backHref'] = BASE_URL . 'lanh_dao/dashboard.php';
        $vm['content'] = View::render('lecturers/tm/error', $vm);
        $this->render('layouts/workspace', $vm);
    }
}
