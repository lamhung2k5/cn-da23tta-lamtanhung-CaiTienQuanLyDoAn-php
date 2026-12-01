# Hiển thị lỗi xác nhận mật khẩu và hết phiên trong quản lý tài khoản

Ngày: 24/11/2026. Người dùng báo `lanh_dao/xu_ly_tai_khoan.php` chỉ hiện một dòng văn bản khi xác nhận sai mật khẩu hoặc gửi form lúc phiên hết hạn.

## Nguyên nhân

Handler gọi trực tiếp `securityDeny(403, ...)` khi xác nhận sai. Lớp kiểm tra phiên cũng trả 401 dạng văn bản cho POST từ phiên cũ. Đây là phản hồi kỹ thuật đúng việc từ chối nhưng không đưa người dùng trở về giao diện thao tác.

## Thay đổi

- Chỉ với POST form HTML của handler quản lý tài khoản: sai mật khẩu xác nhận trở về Quản lý tài khoản, hiển thị flash lỗi, giữ lựa chọn tài khoản/thao tác/trạng thái hợp lệ. Không giữ hoặc điền lại mật khẩu nào.
- Phiên hết hạn, bị vô hiệu hóa hoặc không còn cookie: chuyển về đăng nhập với lý do rõ ràng. Phiên cũ được loại bỏ, tạo phiên ẩn danh mới để chứa thông báo; không gửi lại thao tác sau khi đăng nhập.
- Token CSRF không hợp lệ khi vẫn có phiên: trở về màn hình quản lý với lời nhắc kiểm tra biểu mẫu và nhập lại mật khẩu xác nhận. Không thực hiện cập nhật.
- Form lỗi dùng chuyển hướng 303 để trình duyệt tải trang GET, không gửi lại mật khẩu/form trên trang đích.
- Nhận diện theo đúng đường dẫn handler, phương thức POST và Accept HTML; request fetch/API không yêu cầu HTML vẫn nhận các mã từ chối hiện có 401/403. Các endpoint khác không đổi cơ chế phản hồi.
- Không bỏ kiểm tra quyền Lãnh đạo, CSRF, xác nhận mật khẩu, bảo vệ Lãnh đạo cuối cùng hoặc cơ chế mật khẩu tạm. Không sửa dữ liệu thật khi kiểm tra.

Tập tin: `helpers/security.php`, `lanh_dao/xu_ly_tai_khoan.php`, `lanh_dao/includes/account_security_form.php`.

## Kiểm tra và dùng thử

Bộ `tests/account_ui/run.ps1` đạt 15/15 kiểm tra HTTP với CSDL tổng hợp `qldt_account_ui_test`. Session của máy chủ thử đặt riêng trong `storage/baseline/account-ui-sessions`, kiểm tra hết thời gian bằng script CLI chỉ tác động thư mục này.

Các ca gồm sai mật khẩu HTML/API, giữ lựa chọn/không giữ mật khẩu, CSRF cũ, phiên hết hạn thực sự theo login_time, không có phiên, phản hồi 401 kỹ thuật và thao tác hợp lệ. Sau lỗi xác nhận/CSRF/phiên, tài khoản đích vẫn đăng nhập được, chứng minh không bị khóa do request lỗi. Không ghi mật khẩu vào báo cáo.

Dùng thử: mở Quản lý tài khoản bằng LD, chọn tài khoản thử, nhập sai mật khẩu xác nhận rồi gửi; phải trở về trang có thông báo lỗi. Để phiên hết hạn hoặc mở form cũ sau đăng xuất, gửi lại thì phải về đăng nhập có lý do; thao tác cũ không tự chạy sau đăng nhập.

Hồi quy bảo mật `tests/security/run.ps1 -ResetTestDatabase -Browser` đạt 112/112 trên CSDL tổng hợp `qldt_security_test`. PHP lint các file thay đổi hợp lệ, không có Warning/Fatal/Notice trong log của bộ kiểm thử lỗi form. Chưa commit/push đợt sửa này.
