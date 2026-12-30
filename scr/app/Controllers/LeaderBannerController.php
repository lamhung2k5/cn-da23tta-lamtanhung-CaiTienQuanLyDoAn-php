<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\View;
use App\Services\HomeBannerService;
use App\Services\TopicManagementException;
use App\ViewModels\LeaderApprovedViewModel;

final class LeaderBannerController extends BaseController
{
    public function show(): void
    {
        $this->requireRole(ROLE_LANH_DAO);
        header('Cache-Control: no-store');
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            $this->deny(405);
        }
        if ($method === 'POST') {
            $this->handle();
            return;
        }
        $vm = LeaderApprovedViewModel::base();
        unset($vm['leaderApproved']);
        $url = BASE_URL . 'lanh_dao/anh_trang_chu.php';
        $vm = array_replace($vm, ['title' => 'Ảnh trang chủ — Lãnh đạo', 'leaderBanners' => true, 'page' => 'banners', 'retryHref' => $url, 'action' => $url]);
        try {
            $vm['items'] = (new HomeBannerService())->items();
            $vm['interval'] = HomeBannerService::interval();
            $vm['content'] = View::render('leaders/banners/index', $vm);
        } catch (\Throwable $error) {
            $this->logError($error);
            http_response_code(503);
            $vm['message'] = 'Chưa thể đọc danh sách ảnh. Vui lòng thử lại.';
            $vm['backHref'] = BASE_URL . 'lanh_dao/dashboard.php';
            $vm['content'] = View::render('lecturers/tm/error', $vm);
        }
        $this->render('layouts/workspace', $vm);
    }

    private function handle(): void
    {
        // Vượt post_max_size thì PHP bỏ trống toàn bộ $_POST: báo đúng lỗi thay vì lỗi phiên làm việc.
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->json(['success' => false, 'message' => 'Ảnh quá lớn. Chọn ảnh tối đa 5 MB.'], 413);
            return;
        }
        if (!$this->validateCsrf($_POST['csrf_token'] ?? null)) {
            $this->deny(403);
        }
        try {
            $service = new HomeBannerService();
            $id = $_POST['id'] ?? null;
            switch ($_POST['op'] ?? '') {
                case 'upload':
                    $service->upload($_FILES['image'] ?? null);
                    $message = 'Đã thêm ảnh.';
                    break;
                case 'update':
                    $service->update($id, $_POST['alt'] ?? '', $_POST['link'] ?? '');
                    $message = 'Đã lưu thông tin ảnh.';
                    break;
                case 'toggle':
                    $message = $service->toggle($id) ? 'Đã ẩn ảnh khỏi trang chủ.' : 'Đã hiện ảnh trên trang chủ.';
                    break;
                case 'order':
                    $service->reorder($_POST['order'] ?? null);
                    $message = 'Đã đổi thứ tự ảnh.';
                    break;
                case 'interval':
                    $service->setInterval($_POST['seconds'] ?? null);
                    $message = 'Đã lưu thời gian chuyển ảnh.';
                    break;
                case 'delete':
                    $service->delete($id);
                    $message = 'Đã xóa ảnh.';
                    break;
                default:
                    throw new TopicManagementException('Thao tác không hợp lệ.', 400);
            }
            $items = $service->items();
            $this->json(['success' => true, 'message' => $message, 'count' => count($items),
                'html' => View::render('leaders/banners/list', ['items' => $items])]);
        } catch (TopicManagementException $error) {
            $this->json(['success' => false, 'message' => $error->getMessage()], $error->status);
        } catch (\Throwable $error) {
            $this->logError($error);
            $this->json(['success' => false, 'message' => 'Chưa thể lưu thay đổi. Vui lòng thử lại.'], 503);
        }
    }
}
