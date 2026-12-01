# Chuẩn hóa phản hồi lỗi giao diện

Ngày thực hiện: 24/11/2026.

## Vấn đề và kết quả

Tiếp nối [báo cáo rà soát](03_ra_soat_phan_hoi_loi_giao_dien.md), các biểu mẫu trước đây có thể trả một dòng chữ khi sai thông tin, hết phiên hoặc sai mã CSRF. Các yêu cầu AJAX còn có thể nhận HTML đăng nhập thay cho JSON, khiến giao diện không giải thích được lỗi.

- Biểu mẫu HTML được đưa về trang phù hợp kèm thông báo. Hết phiên đưa về đăng nhập và giải thích lý do; người dùng tự đăng nhập rồi thực hiện lại thao tác.
- Đường dẫn quay về lấy từ danh sách cố định trong mã, không tin đường dẫn do người gửi yêu cầu cung cấp. Không tự gửi lại thao tác thay đổi dữ liệu.
- AJAX nhận JSON nhất quán, giữ mã HTTP lỗi và cung cấp liên kết đăng nhập/đổi mật khẩu khi cần. Giao diện có thông báo dùng chung khi hết phiên, CSRF không hợp lệ hoặc phản hồi sai định dạng.
- Tạo tài khoản giữ lại các trường thông tin thông thường và mở đúng thẻ sau lỗi. Không lưu hoặc điền lại mật khẩu hay mã CSRF.
- Cấu hình menu hiển thị lỗi ngay trên trang, giữ dữ liệu để sửa; chỉ ghi cấu hình sau khi mọi liên kết hợp lệ.
- Tự động lưu kế hoạch CSN hiển thị đang lưu, đã lưu hoặc lưu thất bại. Chỉ báo thành công sau khi máy chủ xác nhận; số kế hoạch và ngày được kiểm tra và cập nhật trong một giao dịch.
- Các lỗi HTML không có trang biểu mẫu phù hợp dùng trang lỗi có bố cục và liên kết điều hướng, giữ mã trạng thái tương ứng.

## Phạm vi mã nguồn

Xử lý chung tại `helpers/security.php`, `helpers/functions.php`, `assets/js/security.js` và `assets/js/main.js`. Cập nhật nơi đọc phản hồi trong màn hình phân công, cài đặt và dashboard sinh viên; bổ sung phục hồi biểu mẫu tạo tài khoản và xử lý lỗi cấu hình menu.

Giữ kiến trúc PHP hiện tại. Không cần migration hay thay đổi cấu trúc CSDL cho đợt sửa này. Không commit/push trong đợt này.

## Kiểm thử và cách tự kiểm tra

Bộ kiểm thử tại `tests/error_responses/` chạy với CSDL kiểm thử riêng `qldt_account_ui_test`, không ghi dữ liệu thật. Bao gồm phản hồi HTTP, kiểm tra trên trình duyệt, bảo toàn dữ liệu khi lưu lỗi và không phục hồi mật khẩu.

Kết quả: 22 kiểm tra HTTP và 12 kiểm tra trình duyệt đạt; 15 kiểm tra hồi quy quản lý tài khoản đạt; bộ bảo mật 112 kiểm tra đạt. Các tệp PHP liên quan và JavaScript dùng chung vượt kiểm tra cú pháp; nhật ký máy chủ của bộ kiểm thử phản hồi không ghi nhận PHP Warning/Fatal/Notice.

Tự kiểm tra: nhập sai mật khẩu xác nhận khi tạo tài khoản; nhập URL menu không hợp lệ; để phiên hết hạn rồi gửi biểu mẫu hoặc sửa kế hoạch; kiểm tra lỗi hiển thị rõ, không báo lưu thành công và dữ liệu cũ không đổi. Với CSRF không hợp lệ, tải lại trang rồi nhập lại dữ liệu cần thiết trước khi gửi.

Các thay đổi không tự lưu bản nháp cho mọi biểu mẫu: người dùng có thể cần nhập lại sau khi đăng nhập hoặc tải lại trang. Đây là giới hạn hiện tại, không có cơ chế tự gửi lại dữ liệu nhạy cảm.
