<?php

namespace App\Controllers;

use App\Core\View;
use App\Services\TopicManagementService as Service;
use App\Services\TopicManagementException as Failure;
use App\ViewModels\TopicManagementViewModel as VM;

final class TopicManagementController
{
    private function auth(): void
    {
        \requireLogin();
        if (!in_array(\getCurrentUser()['vai_tro'], [ROLE_GIANG_VIEN, ROLE_LANH_DAO], true)) \securityDeny(403);
        header('Cache-Control: no-store');
    }
    private function id($id): int
    {
        if (!is_scalar($id) || !filter_var($id, FILTER_VALIDATE_INT) || (int)$id < 1) throw new Failure('Đề tài không hợp lệ.');
        return (int)$id;
    }
    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    private function base(): array
    {
        return ['title' => 'Quản lý đề tài — Giảng viên', 'article' => true, 'listing' => false, 'workspace' => true, 'lecturerWorkspace' => true, 'topicManagement' => true, 'page' => 'topics', 'links' => \getMenuLinks(), 'serverNow' => date(DATE_ATOM), 'schedules' => [], 'documents' => [], 'success' => \getFlashMessage('success'), 'error' => \getFlashMessage('error'), 'retryHref' => BASE_URL . 'giang_vien/danh_sach_de_tai.php'];
    }
    private function listPayload(Service $service, array $q): array
    {
        $vm = $service->listing($q);
        return ['success' => true, 'html' => View::render('lecturers/tm/listing', $vm), 'filters' => $vm['filters'], 'total' => $vm['total'], 'counts' => $vm['counts'], 'stateCounts' => $vm['stateCounts'], 'notificationCount' => \App\Services\WorkspaceNavigationService::unreadCount(), 'visible' => isset($q['changed']) ? $service->visible($this->id($q['changed']), $vm['filters']) : null];
    }
    public function show(): void
    {
        $this->auth();
        $api = is_string($_GET['api'] ?? null) ? $_GET['api'] : '';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            \securityDeny(405);
        }
        try {
            $service = new Service();
            if ($method === 'POST') {
                if (!\validateCSRF($_POST['csrf_token'] ?? null)) \securityDeny(403);
                $op = $_POST['op'] ?? '';
                if (!is_string($op)) throw new Failure('Thao tác không hợp lệ.');
                $this->json(['success' => true, 'result' => $service->mutate($op, $_POST)]);
                return;
            }
            if ($api === 'list') {
                $this->json($this->listPayload($service, $_GET));
                return;
            }
            if ($api === 'students') {
                $id = $this->id($_GET['id'] ?? null);
                $this->json(['success' => true, 'html' => View::render('lecturers/tm/students', ['students' => $service->students($id)])]);
                return;
            }
            if ($api === 'panel') {
                $mode = $_GET['mode'] ?? '';
                if (!is_string($mode) || !in_array($mode, ['detail', 'create', 'edit'], true)) throw new Failure('Không thể mở nội dung này.');
                if ($mode === 'detail') {
                    $t = VM::topic($service->owned($this->id($_GET['id'] ?? null)));
                    $this->json(['success' => true, 'html' => View::render('lecturers/tm/detail', ['topic' => $t, 'studentCount' => count($service->students($t['id']))]), 'footer' => View::render('lecturers/tm/detail-actions', ['topic' => $t]), 'topic' => $t, 'mode' => $mode]);
                    return;
                }
                $f = VM::filters($_GET);
                $form = $service->form($mode === 'edit' ? $this->id($_GET['id'] ?? null) : null, $f['loai']);
                $this->json(['success' => true, 'html' => View::render('lecturers/tm/form', $form), 'footer' => View::render('lecturers/tm/form-actions', $form), 'mode' => $mode, 'id' => $form['id']]);
                return;
            }
            if ($api !== '') throw new Failure('Yêu cầu không hợp lệ.');
            $vm = $this->base() + $service->listing($_GET);
            $open = is_string($_GET['drawer'] ?? null) && in_array($_GET['drawer'], ['detail', 'create', 'edit'], true) ? $_GET['drawer'] : null;
            $id = 0;
            if ($open === 'edit' || $open === 'detail') {
                $id = $this->id($_GET['id'] ?? null);
                if ($open === 'edit') $service->form($id);
                else $service->owned($id);
            }
            $vm['initial'] = ['filters' => $vm['filters'], 'open' => $open, 'id' => $id, 'endpoint' => BASE_URL . 'giang_vien/danh_sach_de_tai.php', 'counts' => $vm['counts']];
            $vm['content'] = View::render('lecturers/tm/index', $vm);
            echo View::render('layouts/workspace', $vm);
        } catch (\Throwable $error) {
            $this->error($error, $api !== '' || $method === 'POST');
        }
    }
    private function error(\Throwable $error, bool $json): void
    {
        $status = $error instanceof Failure ? $error->status : 503;
        $message = $error instanceof Failure ? $error->getMessage() : 'Không thể hoàn tất yêu cầu. Vui lòng thử lại.';
        if (!($error instanceof Failure)) \safeError($error);
        if ($json) {
            $this->json(['success' => false, 'message' => $message, 'fields' => $error instanceof Failure ? $error->fields : []], $status);
            return;
        }
        http_response_code($status);
        $vm = $this->base();
        $vm['lecturerWorkspace'] = false;
        $vm['message'] = $message;
        $vm['backHref'] = BASE_URL . (\hasRole(ROLE_LANH_DAO) ? 'lanh_dao/dashboard.php' : 'index.php?view=public');
        $vm['content'] = View::render('lecturers/tm/error', $vm);
        echo View::render('layouts/workspace', $vm);
    }
    public function legacy(string $mode): void
    {
        $this->auth();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            \securityDeny(405);
        }
        try {
            $service = new Service();
            $f = VM::filters(array_replace($_GET, $_POST));
            $id = 0;
            if ($method === 'GET') {
                $drawer = in_array($mode, ['create', 'pick'], true) ? 'create' : ($mode === 'edit' ? 'edit' : 'detail');
                if ($drawer !== 'create') {
                    $id = $this->id($_GET['id'] ?? null);
                    $service->owned($id);
                    if ($drawer === 'edit') $service->form($id);
                }
                header('Location: ' . VM::url($f, array_filter(['drawer' => $drawer, 'id' => $id])), true, 302);
                return;
            }
            if (!\validateCSRF($_POST['csrf_token'] ?? null)) \securityDeny(403);
            $input = $_POST;
            if ($mode === 'create') {
                $op = 'create';
                $input['he_dao_tao'] = $input['he_dao_tao'] ?? $f['loai'];
            } elseif ($mode === 'edit') {
                $op = 'edit';
                $input['id'] = $this->id($_GET['id'] ?? $_POST['id'] ?? null);
                $input['intent'] = ($_POST['action'] ?? 'save_submit') === 'save_submit' ? 'save_submit' : 'save';
            } elseif ($mode === 'submit') {
                $op = isset($_POST['bulk_approval']) ? 'bulk' : 'submit';
            } elseif ($mode === 'delete') $op = 'delete';
            else throw new Failure('Thao tác không hợp lệ.');
            $result = $service->mutate($op, $input);
            \setFlashMessage(!empty($result['partial']) ? 'error' : 'success', $result['message']);
            if (\securityWantsJson()) {
                $this->json(['success' => true, 'result' => $result, 'redirect' => VM::url($f)]);
                return;
            }
            header('Location: ' . VM::url($f), true, 303);
        } catch (\Throwable $error) {
            if ($method === 'POST' && !\securityWantsJson()) {
                \setFlashMessage('error', $error instanceof Failure ? $error->getMessage() : 'Không thể hoàn tất yêu cầu.');
                if (!($error instanceof Failure)) \safeError($error);
                header('Location: ' . VM::url(VM::filters(array_replace($_GET, $_POST))), true, 303);
            } else $this->error($error, \securityWantsJson());
        }
    }
}
