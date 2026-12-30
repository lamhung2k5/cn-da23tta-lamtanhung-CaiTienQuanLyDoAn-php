<?php

namespace App\ViewModels;

final class AnnouncementDetailViewModel
{
    public static function fromRow(?array $row, bool $preview): array
    {
        $messages = [
            'hidden' => 'Thông báo đang được ẩn khỏi giao diện công khai.',
            'scheduled' => 'Thông báo chưa đến ngày hiển thị công khai.',
            'expired' => 'Thông báo đã hết thời gian hiển thị công khai.',
            'active' => 'Thông báo đang được hiển thị công khai.',
        ];
        $date = $row ? new \DateTimeImmutable($row['created_at']) : null;
        return [
            'article' => true,
            'listing' => true,
            'links' => \getMenuLinks(),
            'title' => $row ? (string)$row['tieu_de'] : 'Không tìm thấy thông báo',
            'missing' => $row === null,
            'preview' => $row !== null && $preview,
            'previewMessage' => $row && $preview ? $messages[\ThongBaoPolicy::state($row)] : '',
            'text' => $row ? (string)$row['noi_dung'] : '',
            'date' => $date ? $date->format('d/m/Y') : '',
            'datetime' => $date ? $date->format(DATE_ATOM) : '',
            'backUrl' => BASE_URL . ($preview ? 'lanh_dao/quan_ly_thong_bao.php' : 'thong_bao_cong_khai.php'),
            'backLabel' => $preview ? 'Quay lại quản lý' : 'Quay lại thông báo',
        ];
    }
}
