<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\View;
use App\ViewModels\ContactViewModel;
use PasswordSupport;
use Throwable;

/** Trang hướng dẫn tĩnh (trợ giúp, giới thiệu theo vai trò) dùng chung khung giao diện công khai. */
final class InfoPageController extends BaseController
{
    private const GUIDES = [
        'giang_vien' => ['Quy trình quản lý đề tài dành cho giảng viên', 'Dành cho giảng viên', [
            ['Đăng nhập hệ thống', 'Sử dụng tài khoản giảng viên được cấp để đăng nhập vào hệ thống quản lý đề tài.'],
            ['Tạo đề tài mới', 'Truy cập menu "Tạo đề tài" để tạo đề tài. Số đề tài tối đa mỗi hệ đào tạo theo quy định của Khoa.'],
            ['Gửi đề tài chờ duyệt', 'Sau khi tạo đề tài, gửi đề tài chờ lãnh đạo phê duyệt trước khi sinh viên có thể đăng ký.'],
            ['Quản lý sinh viên đăng ký', 'Xem danh sách sinh viên đăng ký đề tài của mình, duyệt hoặc từ chối kèm lý do.'],
            ['Theo dõi tiến độ', 'Theo dõi danh sách sinh viên đã được phê duyệt và các mốc thời gian của đợt đồ án.'],
            ['Cập nhật và quản lý đề tài', 'Chỉnh sửa đề tài đang ở trạng thái nháp hoặc bị từ chối; xóa đề tài chưa có sinh viên đăng ký.'],
        ]],
        'sinh_vien' => ['Quy trình đăng ký đề tài dành cho sinh viên', 'Dành cho sinh viên', [
            ['Đăng nhập vào hệ thống', 'Sử dụng tài khoản sinh viên được cấp để đăng nhập vào hệ thống quản lý đề tài.'],
            ['Tìm kiếm đề tài phù hợp', 'Truy cập menu "Đề tài có thể đăng ký" để xem, lọc theo hệ đào tạo hoặc tìm kiếm đề tài theo tên và giảng viên.'],
            ['Xem chi tiết đề tài', 'Bấm vào đề tài để xem mô tả, yêu cầu, công nghệ sử dụng, số chỗ còn trống và giảng viên hướng dẫn.'],
            ['Đăng ký đề tài', 'Nhấn "Đăng ký" để gửi yêu cầu. Hệ thống kiểm tra bạn chưa đăng ký đề tài cùng hệ và đề tài còn chỗ trống.'],
            ['Chờ giảng viên duyệt', 'Giảng viên xem xét và quyết định phê duyệt hoặc từ chối. Bạn nhận được thông báo kết quả.'],
            ['Theo dõi kết quả', 'Xem trạng thái đăng ký và lý do từ chối trong mục "Đề tài của tôi".'],
        ]],
        'lanh_dao' => ['Quy trình quản lý đề tài dành cho lãnh đạo', 'Dành cho lãnh đạo', [
            ['Đăng nhập hệ thống', 'Sử dụng tài khoản lãnh đạo được cấp để đăng nhập vào hệ thống quản lý đề tài.'],
            ['Xem tổng quan hệ thống', 'Trang Tổng quan cho biết số giảng viên, sinh viên, đề tài và các mốc đồ án.'],
            ['Duyệt đề tài', 'Xem chi tiết từng đề tài chờ duyệt, phê duyệt hoặc từ chối kèm lý do.'],
            ['Phân công chấm', 'Phân công giảng viên chấm và kiểm tra không vượt quá giới hạn quy định.'],
            ['Xuất danh sách', 'Xuất danh sách đề tài, phân công để phục vụ công tác quản lý.'],
            ['Thiết lập đợt đồ án', 'Đặt thời gian đăng ký, các mốc đồ án và quy tắc đăng ký.'],
        ]],
    ];

    private const QUESTIONS = [
        ['Làm sao để đổi mật khẩu?', 'Đăng nhập, bấm vào tên của bạn ở góc trên bên phải và chọn "Đổi mật khẩu".'],
        ['Tôi quên mật khẩu thì phải làm sao?', 'Hệ thống không khôi phục mật khẩu trực tuyến. Vui lòng liên hệ bộ phận phụ trách để được xác minh và cấp lại mật khẩu.'],
        ['Làm sao để xem thông báo?', 'Bấm biểu tượng chuông ở góc trên bên phải sau khi đăng nhập.'],
        ['Sinh viên được đăng ký bao nhiêu đề tài?', 'Mỗi hệ đào tạo (Cơ sở ngành, Chuyên ngành) được đăng ký một đề tài.'],
        ['Thời gian đăng ký đề tài là khi nào?', 'Xem đồng hồ đếm ngược trên trang chủ, trang Kế hoạch và các thông báo của Khoa.'],
        ['Có sửa được đề tài đã gửi duyệt không?', 'Giảng viên sửa được đề tài đang ở trạng thái nháp hoặc bị từ chối. Đề tài đang chờ duyệt hoặc đã duyệt thì không sửa được.'],
    ];

    public function guide(string $role): void
    {
        [$title, , $steps] = self::GUIDES[$role];
        $this->page($title, ['steps' => $steps]);
    }

    public function help(): void
    {
        try {
            $settings = PasswordSupport::settings();
        } catch (Throwable $error) {
            $this->logError($error);
            $settings = [];
        }
        $contacts = [];
        foreach ([['email', 'email', 'Email', 'mail'], ['dien_thoai', 'phone', 'Điện thoại', 'phone']] as [$key, $kind, $label, $icon]) {
            $value = is_scalar($settings[$key] ?? null) ? trim((string) $settings[$key]) : '';
            if ($value !== '') {
                $contacts[] = ['kind' => $kind, 'label' => $label, 'value' => $value, 'icon' => $icon, 'size' => 20, 'href' => ContactViewModel::href($kind, $value)];
            }
        }
        $guides = [];
        foreach (['sinh_vien', 'giang_vien', 'lanh_dao'] as $role) {
            $guides[] = [self::GUIDES[$role][1], BASE_URL . 'gioi_thieu_' . $role . '.php'];
        }
        $this->page('Trợ giúp', ['guides' => $guides, 'questions' => self::QUESTIONS, 'contacts' => $contacts]);
    }

    private function page(string $heading, array $data): void
    {
        $vm = $data + [
            'heading' => $heading, 'title' => $heading . ' — TVU', 'article' => true, 'listing' => false,
            'passwordSupportPage' => true, 'links' => \getMenuLinks(),
        ];
        $vm['content'] = View::render('info/page', $vm);
        $this->render('layouts/public', $vm);
    }
}
