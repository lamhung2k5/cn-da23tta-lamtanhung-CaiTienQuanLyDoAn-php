<?php

namespace App\Services;

/**
 * Ảnh đầu trang chủ. Danh sách (thứ tự, mô tả, liên kết, ẩn/hiện) lưu dạng JSON trong bảng cai_dat,
 * file nằm ở uploads/banners/. Ảnh đầu tiên đang hiện là ảnh người xem thấy trước.
 */
final class HomeBannerService
{
    public const MAX_ITEMS = 6;
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const DEFAULT_ALT = 'Khuôn viên Trường Đại học Trà Vinh';
    /** Số giây mỗi ảnh; 0 là không tự chuyển. */
    public const INTERVALS = [4, 6, 8, 10, 0];
    public const DEFAULT_INTERVAL = 6;
    private const KEY = 'anh_trang_chu';
    private const INTERVAL_KEY = 'anh_trang_chu_thoi_gian';
    private const DIR = 'uploads/banners/';
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Ảnh hiển thị cho mọi người: bỏ ảnh đang ẩn và ảnh không còn file. */
    public static function slides(): array
    {
        try {
            $items = self::read();
        } catch (\Throwable $error) {
            \safeError($error);
            return [];
        }
        return array_values(array_filter($items, static fn ($item) => !$item['hidden']));
    }

    public static function interval(): int
    {
        try {
            $value = (new \CaiDatModel())->getByKey(self::INTERVAL_KEY)['value'] ?? null;
        } catch (\Throwable $error) {
            \safeError($error);
            return self::DEFAULT_INTERVAL;
        }
        return is_numeric($value) && in_array((int) $value, self::INTERVALS, true) ? (int) $value : self::DEFAULT_INTERVAL;
    }

    public function setInterval(mixed $seconds): void
    {
        $this->authorize();
        if (!is_string($seconds) || !ctype_digit($seconds) || !in_array((int) $seconds, self::INTERVALS, true)) {
            throw new TopicManagementException('Thời gian chuyển ảnh không hợp lệ.', 422);
        }
        if (!(new \CaiDatModel())->setValue(self::INTERVAL_KEY, (string) (int) $seconds)) {
            throw new \RuntimeException('Cannot save banner interval.');
        }
    }

    public function items(): array
    {
        $this->authorize();
        return self::read();
    }

    public function upload(mixed $file): void
    {
        $this->authorize();
        $items = self::read();
        if (count($items) >= self::MAX_ITEMS) {
            throw new TopicManagementException('Tối đa ' . self::MAX_ITEMS . ' ảnh. Hãy xóa bớt trước khi thêm.', 422);
        }
        $error = is_array($file) && is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($error === UPLOAD_ERR_OK && $file['size'] > self::MAX_BYTES)) {
            throw new TopicManagementException('Ảnh quá lớn. Chọn ảnh tối đa 5 MB.', 422);
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new TopicManagementException('Chưa nhận được ảnh. Vui lòng chọn lại.', 422);
        }
        // Xét nội dung file, không tin đuôi file hay kiểu do trình duyệt gửi lên.
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || getimagesize($file['tmp_name']) === false) {
            throw new TopicManagementException('Chỉ nhận ảnh JPG, PNG hoặc WebP.', 422);
        }
        $directory = ROOT_PATH . self::DIR;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Banner directory unavailable.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . $name)) {
            throw new \RuntimeException('Cannot store banner.');
        }
        $items[] = ['file' => $name, 'alt' => '', 'link' => '', 'hidden' => false];
        try {
            $this->write($items);
        } catch (\Throwable $exception) {
            @unlink($directory . $name);
            throw $exception;
        }
    }

    public function update(mixed $id, mixed $alt, mixed $link): void
    {
        $this->authorize();
        [$items, $index] = $this->find($id);
        $alt = is_string($alt) ? trim($alt) : '';
        $link = is_string($link) ? trim($link) : '';
        if (mb_strlen($alt, 'UTF-8') > 150) {
            throw new TopicManagementException('Mô tả ảnh tối đa 150 ký tự.', 422);
        }
        if ($link !== '' && (mb_strlen($link, 'UTF-8') > 2048 || !filter_var($link, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string) parse_url($link, PHP_URL_SCHEME)), ['http', 'https'], true))) {
            throw new TopicManagementException('Liên kết phải bắt đầu bằng http:// hoặc https://.', 422);
        }
        $items[$index]['alt'] = $alt;
        $items[$index]['link'] = $link;
        $this->write($items);
    }

    public function toggle(mixed $id): bool
    {
        $this->authorize();
        [$items, $index] = $this->find($id);
        $items[$index]['hidden'] = !$items[$index]['hidden'];
        $this->write($items);
        return $items[$index]['hidden'];
    }

    public function reorder(mixed $order): void
    {
        $this->authorize();
        $byId = array_column(self::read(), null, 'file');
        $order = is_array($order) ? array_values(array_filter($order, 'is_string')) : [];
        if (count($order) !== count($byId) || count(array_unique($order)) !== count($order) || array_diff($order, array_keys($byId))) {
            throw new TopicManagementException('Danh sách ảnh đã thay đổi. Vui lòng tải lại trang.', 409);
        }
        $this->write(array_map(static fn ($id) => $byId[$id], $order));
    }

    public function delete(mixed $id): void
    {
        $this->authorize();
        [$items, $index] = $this->find($id);
        $name = $items[$index]['file'];
        array_splice($items, $index, 1);
        $this->write($items);
        if (is_file(ROOT_PATH . self::DIR . $name)) {
            unlink(ROOT_PATH . self::DIR . $name);
        }
    }

    public static function src(array $item): string
    {
        return BASE_URL . self::DIR . $item['file'];
    }

    private function authorize(): void
    {
        if ((\getCurrentUser()['vai_tro'] ?? '') !== ROLE_LANH_DAO) {
            throw new TopicManagementException('Bạn không có quyền truy cập.', 403);
        }
    }

    private function find(mixed $id): array
    {
        $items = self::read();
        foreach ($items as $index => $item) {
            if ($item['file'] === $id) {
                return [$items, $index];
            }
        }
        throw new TopicManagementException('Ảnh này không còn nữa. Vui lòng tải lại trang.', 404);
    }

    private static function read(): array
    {
        $row = (new \CaiDatModel())->getByKey(self::KEY);
        $items = [];
        foreach ((array) json_decode((string) ($row['value'] ?? ''), true) as $item) {
            $name = $item['file'] ?? '';
            // Tên do hệ thống sinh: mọi giá trị khác đều bị bỏ qua.
            if (is_string($name) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) && is_file(ROOT_PATH . self::DIR . $name)) {
                $items[] = ['file' => $name, 'alt' => (string) ($item['alt'] ?? ''), 'link' => (string) ($item['link'] ?? ''), 'hidden' => !empty($item['hidden'])];
            }
        }
        return $items;
    }

    private function write(array $items): void
    {
        if (!(new \CaiDatModel())->setValue(self::KEY, json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))) {
            throw new \RuntimeException('Cannot save banner list.');
        }
    }
}
