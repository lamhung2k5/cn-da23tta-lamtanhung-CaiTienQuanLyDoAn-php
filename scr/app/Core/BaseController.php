<?php

namespace App\Core;

use Throwable;

/**
 * Phần nền chung của Controller: response và lớp bọc mỏng quanh helper global.
 * Không chứa nghiệp vụ. Hành vi của helper được giữ nguyên.
 */
abstract class BaseController
{
    /** In ra một view (thường là layout). Cần chuỗi HTML của partial thì gọi View::render. */
    protected function render(string $template, array $data = []): void
    {
        echo View::render($template, $data);
    }

    /** Gửi JSON, không dừng script: gọi xong phải return. */
    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Gửi header Location, không dừng script: gọi xong phải return.
     * $path phải là URL đầy đủ do ứng dụng tạo (ViewModel::url() hoặc BASE_URL . '...').
     * Khác helper redirect(): helper tự ghép BASE_URL, dùng 302 và exit.
     */
    protected function redirect(string $path, int $status = 303): void
    {
        header('Location: ' . $path, true, $status);
    }

    protected function requireRole(string $role): void
    {
        \requireRole($role);
    }

    protected function currentUser(): ?array
    {
        return \getCurrentUser();
    }

    protected function validateCsrf(mixed $token): bool
    {
        return \validateCSRF($token);
    }

    /** Lưu thông báo một lần cho request kế tiếp ($key: 'success', 'error'...). */
    protected function flash(string $key, string $message): void
    {
        \setFlashMessage($key, $message);
    }

    /** Từ chối request và dừng script. */
    protected function deny(int $status = 403): never
    {
        \securityDeny($status);
        exit;
    }

    protected function wantsJson(): bool
    {
        return \securityWantsJson();
    }

    /** Ghi lỗi ngoài dự kiến vào log, không đưa chi tiết ra người dùng. */
    protected function logError(Throwable $error): void
    {
        \safeError($error);
    }
}
