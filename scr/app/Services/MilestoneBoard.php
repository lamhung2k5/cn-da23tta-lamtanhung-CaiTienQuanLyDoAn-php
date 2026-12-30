<?php

namespace App\Services;

use App\ViewModels\SessionNavigationViewModel;

/**
 * Dữ liệu cho thẻ đếm ngược: lịch đăng ký cộng các mốc Lãnh đạo đã lưu. Chỉ đọc, không ghi gì.
 */
final class MilestoneBoard
{
    private const SHORT = [
        'dang_ky' => 'Đăng ký', 'de_cuong' => 'Đề cương', 'thuc_hien' => 'Thực hiện', 'bao_cao' => 'Nộp báo cáo',
        'nhan_quyen' => 'Nhận quyển', 'cham' => 'Chấm', 'gui_phieu' => 'Gửi phiếu',
    ];

    /** @return array<string, array|null> co_so_nganh, chuyen_nganh và (khi $shared) chung; null nếu chưa có mốc nào. */
    public static function build(bool $shared = false, ?int $now = null): array
    {
        $now = $now ?? time();
        $settings = [];
        foreach ((new \CaiDatModel())->getAllSettings() as $key => $row) {
            $settings[$key] = (string) $row['value'];
        }
        $window = new \DangKyThoiGian();
        $cards = [];
        foreach (['co_so_nganh' => ['csn', 'Cơ sở ngành'], 'chuyen_nganh' => ['cn', 'Chuyên ngành']] as $type => [$group, $name]) {
            $registration = $window->status($type, $now);
            $steps = [];
            if (isset($registration['starts_at'], $registration['ends_at'])) {
                $steps[] = self::step('dang_ky', 'Đăng ký đề tài', $registration['starts_at'], $registration['ends_at'], '', $now);
            }
            $milestones = self::milestones($group, $settings, $now);
            $card = self::card($type, $name, array_merge($steps, $milestones), $now);
            if ($card) {
                $card['hasMilestones'] = (bool) $milestones;
                $card['paused'] = $registration['state'] === 'paused';
                $card['canRegister'] = $registration['can_register'];
                $card['loginUrl'] = SessionNavigationViewModel::registrationHref($type);
            }
            $cards[$type] = $card;
        }
        if ($shared) {
            $cards['chung'] = self::card('chung', 'Mốc chung cả hai hệ', self::milestones('chung', $settings, $now), $now);
        }
        return $cards;
    }

    /** Đủ mọi giai đoạn của một thẻ theo đúng thứ tự; mốc chưa đặt lịch có state 'unset'. Chỉ để hiển thị. */
    public static function timeline(array $card): array
    {
        $group = ['co_so_nganh' => 'csn', 'chuyen_nganh' => 'cn', 'chung' => 'chung'][$card['category']];
        $ids = array_merge($group === 'chung' ? [] : ['dang_ky'], Milestones::GROUPS[$group]);
        $steps = array_column($card['steps'], null, 'id');
        return array_map(static fn ($id) => $steps[$id] ?? ['id' => $id, 'short' => self::SHORT[$id], 'state' => 'unset'], $ids);
    }

    /** Các mốc (không gồm đăng ký) để đánh dấu trên lịch trang chủ. */
    public static function events(array $cards): array
    {
        $events = [];
        foreach ($cards as $card) {
            foreach ($card['steps'] ?? [] as $step) {
                if ($step['id'] !== 'dang_ky') {
                    $events[] = ['category' => $card['category'], 'name' => $card['name'], 'label' => $step['label'],
                        'room' => $step['room'], 'from' => $step['from'], 'to' => $step['to'], 'dateOnly' => $step['dateOnly']];
                }
            }
        }
        return $events;
    }

    private static function milestones(string $group, array $settings, int $now): array
    {
        $steps = [];
        foreach (Milestones::GROUPS[$group] as $item) {
            $start = $settings[Milestones::key($group, $item, 'bat_dau')] ?? '';
            $end = $settings[Milestones::key($group, $item, 'ket_thuc')] ?? '';
            $room = Milestones::ITEMS[$item]['room'] ? ($settings[Milestones::key($group, $item, 'phong')] ?? '') : '';
            $step = self::step($item, Milestones::ITEMS[$item]['label'], $start, $end, $room, $now);
            if ($step) {
                $steps[] = $step;
            }
        }
        return $steps;
    }

    private static function step(string $id, string $label, string $start, string $end, string $room, int $now): ?array
    {
        if ($start === '' || $end === '') {
            return null;
        }
        $zone = new \DateTimeZone('Asia/Ho_Chi_Minh');
        $dateOnly = strlen($end) === 10;
        try {
            $from = new \DateTimeImmutable($start, $zone);
            $to = new \DateTimeImmutable($dateOnly ? $end . ' 23:59:59' : $end, $zone);
        } catch (\Exception $error) {
            return null;
        }
        $format = $dateOnly ? 'd/m/Y' : 'H:i d/m/Y';
        return [
            'id' => $id, 'label' => $label, 'short' => self::SHORT[$id], 'room' => $room,
            'state' => Milestones::state($start, $end, $now), 'dateOnly' => $dateOnly,
            'from' => $from->getTimestamp(), 'to' => $to->getTimestamp(),
            'fromText' => $from->format($format), 'toText' => $to->format($format),
        ];
    }

    /** Mốc được đếm: mốc đang diễn ra sắp hết hạn nhất, nếu không thì mốc sắp tới gần nhất. */
    private static function card(string $type, string $name, array $steps, int $now): ?array
    {
        if (!$steps) {
            return null;
        }
        $current = array_values(array_filter($steps, static fn ($s) => $s['state'] === 'current'));
        $upcoming = array_values(array_filter($steps, static fn ($s) => $s['state'] === 'upcoming'));
        usort($current, static fn ($a, $b) => $a['to'] <=> $b['to']);
        usort($upcoming, static fn ($a, $b) => $a['from'] <=> $b['from']);
        $focus = $current[0] ?? $upcoming[0] ?? null;
        return [
            'category' => $type, 'name' => $name, 'steps' => $steps, 'focus' => $focus,
            'state' => $current ? 'current' : ($upcoming ? 'upcoming' : 'done'),
            'target' => $focus ? ($current ? $focus['to'] : $focus['from']) : null,
            'now' => $now,
        ];
    }
}
