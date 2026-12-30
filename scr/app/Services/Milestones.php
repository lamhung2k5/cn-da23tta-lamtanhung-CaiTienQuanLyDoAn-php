<?php

namespace App\Services;

/**
 * Các mốc thời gian của một đợt đồ án, ngoài lịch đăng ký (khoá dang_ky_* trong bảng cai_dat).
 * Đây là nơi duy nhất khai báo tên, thứ tự và kiểu của từng mốc.
 */
final class Milestones
{
    public const ITEMS = [
        'de_cuong'   => ['label' => 'Nộp đề cương chi tiết', 'type' => 'datetime', 'room' => true],
        'thuc_hien'  => ['label' => 'Thực hiện đồ án', 'type' => 'date', 'room' => false],
        'bao_cao'    => ['label' => 'Nộp quyển báo cáo', 'type' => 'datetime', 'room' => true],
        'nhan_quyen' => ['label' => 'Giảng viên nhận quyển', 'type' => 'datetime', 'room' => true],
        'cham'       => ['label' => 'Chấm báo cáo', 'type' => 'datetime', 'room' => false],
        'gui_phieu'  => ['label' => 'Gửi phiếu chấm về Khoa', 'type' => 'datetime', 'room' => false],
    ];

    /** Thứ tự trong mỗi nhóm cũng là thứ tự diễn ra thực tế. */
    public const GROUPS = [
        'csn'   => ['de_cuong', 'thuc_hien', 'bao_cao'],
        'cn'    => ['de_cuong', 'thuc_hien', 'bao_cao'],
        'chung' => ['nhan_quyen', 'cham', 'gui_phieu'],
    ];

    public static function key(string $group, string $item, string $field): string
    {
        return 'moc_' . $group . '_' . $item . '_' . $field;
    }

    public static function keys(string $group): array
    {
        $keys = [];
        foreach (self::GROUPS[$group] as $item) {
            $keys[] = self::key($group, $item, 'bat_dau');
            $keys[] = self::key($group, $item, 'ket_thuc');
            if (self::ITEMS[$item]['room']) {
                $keys[] = self::key($group, $item, 'phong');
            }
        }
        return $keys;
    }

    /** unset | upcoming | current | done. Mốc chỉ có ngày được tính đến hết ngày kết thúc. */
    public static function state(string $start, string $end, ?int $now = null): string
    {
        if ($start === '' || $end === '') {
            return 'unset';
        }
        $zone = new \DateTimeZone('Asia/Ho_Chi_Minh');
        $from = new \DateTimeImmutable($start, $zone);
        $to = new \DateTimeImmutable(strlen($end) === 10 ? $end . ' 23:59:59' : $end, $zone);
        $now = $now ?? time();
        return $now < $from->getTimestamp() ? 'upcoming' : ($now > $to->getTimestamp() ? 'done' : 'current');
    }
}
