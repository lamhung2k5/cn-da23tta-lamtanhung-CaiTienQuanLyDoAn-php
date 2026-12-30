<?php
namespace App\ViewModels;

final class LandingViewModel
{
    public static function announcement(array $row): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$row['noi_dung'])) ?? '');
        return ['id' => (int)$row['id'], 'title' => (string)$row['tieu_de'],
            'summary' => mb_strimwidth($text, 0, 240, '…', 'UTF-8'),
            'date' => date('d/m/Y', strtotime($row['created_at'])),
            'datetime' => date(DATE_ATOM, strtotime($row['created_at'])),
            'href' => BASE_URL . 'chi_tiet_thong_bao.php?id=' . (int)$row['id']];
    }

    public static function schedule(string $type, string $name, array $state, string $mode, int $now): array
    {
        $iso = static function ($date) {
            $timestamp = \DangKyThoiGian::timestamp($date);
            return $timestamp === null ? null : date(DATE_ATOM, $timestamp);
        };
        return ['type' => $type, 'name' => $name, 'open' => $iso($state['starts_at'] ?? null),
            'close' => $iso($state['ends_at'] ?? null), 'state' => $state['state'],
            'label' => $state['label'], 'canRegister' => $state['can_register'], 'mode' => $mode,
            'loginUrl' => SessionNavigationViewModel::registrationHref($type), 'serverNow' => date(DATE_ATOM, $now)];
    }
}
