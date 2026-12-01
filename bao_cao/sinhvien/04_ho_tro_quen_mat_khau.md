# Hỗ trợ quên mật khẩu và bắt buộc đổi mật khẩu được cấp lại

Ngày: 22/11/2026. Đã triển khai và kiểm thử, chờ dùng thử demo. Chưa commit/push đợt này.

## Quy tắc đã thống nhất

Hệ thống dùng tài khoản do trường cấp. Sinh viên quên mật khẩu liên hệ bộ phận phụ trách/Lãnh đạo để được xác minh danh tính và cấp mật khẩu tạm bằng chức năng quản lý tài khoản hiện có. Không mở luồng tự khôi phục qua OTP hoặc email, không tạo hộp nhận yêu cầu trực tuyến.

Người dùng đồng ý trước mắt để hướng dẫn liên hệ trực tiếp; chưa cung cấp email/số điện thoại chính thức. Không tự điền kênh liên hệ giả. Lãnh đạo có thể bổ sung sau trên giao diện.

## Luồng sử dụng

1. Trang đăng nhập có **Quên mật khẩu?**, mở `auth/ho_tro_mat_khau.php` không cần đăng nhập.
2. Trang hướng dẫn cung cấp mã sinh viên và email trường; Giảng viên dùng mã giảng viên. Không gửi mật khẩu cũ/mới cho người hỗ trợ.
3. Lãnh đạo xác minh danh tính qua kênh chính thức, chọn đúng tài khoản trong **Quản lý tài khoản → Cấp lại mật khẩu**, nhập mật khẩu tạm và mật khẩu hiện tại của Lãnh đạo để xác nhận.
4. Cấp lại thành công làm mất hiệu lực phiên cũ và bật cờ bắt buộc đổi mật khẩu. Tài khoản bị khóa vẫn bị khóa; cấp lại không tự mở khóa.
5. Người nhận đăng nhập bằng mật khẩu tạm, chuyển ngay đến trang đổi mật khẩu. Nhập mật khẩu tạm vào ô mật khẩu hiện tại và chọn mật khẩu riêng khác mật khẩu đó.
6. Đổi thành công bỏ cờ bắt buộc, xóa token khôi phục cũ, vô hiệu hóa các phiên liên quan và quay về đăng nhập. Đăng nhập bằng mật khẩu riêng mới để sử dụng bình thường.

Áp dụng cờ bắt buộc cho mọi vai trò được Lãnh đạo cấp lại mật khẩu (Sinh viên/Giảng viên/Lãnh đạo), không chỉ riêng Sinh viên. Tài khoản đã có và tài khoản mới không tự bị ép đổi nếu chưa qua thao tác cấp lại này. Không ép toàn bộ tài khoản hiện tại đổi mật khẩu khi chạy migration.

## Kênh hỗ trợ do Lãnh đạo cấu hình

Thêm khối **Kênh hỗ trợ quên mật khẩu** trong **Cài đặt thông số**, gồm email, điện thoại và hướng dẫn liên hệ. Có liên kết xem trang hướng dẫn công khai. Dữ liệu dùng bảng `cai_dat` sẵn có:

- `ho_tro_mat_khau_email`
- `ho_tro_mat_khau_dien_thoai`
- `ho_tro_mat_khau_huong_dan`

Email và điện thoại có thể để trống; hướng dẫn trống dùng câu mặc định liên hệ bộ phận phụ trách của Khoa. Chỉ hiển thị liên kết mailto/tel khi dữ liệu hợp lệ; escape nội dung hướng dẫn. Lưu cấu hình cần Lãnh đạo + POST + CSRF, kiểm tra kiểu/độ dài/định dạng và lưu trong transaction.

Trang hướng dẫn không truy vấn tài khoản theo email/mã sinh viên, không tiết lộ tài khoản nào tồn tại, không gửi email hoặc SMS. Các endpoint quên mật khẩu tự phục vụ cũ vẫn bị vô hiệu hóa.

## CSDL và bảo vệ luồng đổi mật khẩu

Migration `database/migrations/004_bat_buoc_doi_mat_khau.sql` thêm `nguoi_dung.bat_buoc_doi_mat_khau` TINYINT(1), NOT NULL, mặc định 0. Đã bổ sung schema cài mới và CLI `database/apply_004.php`. Dùng cú pháp MariaDB `ADD COLUMN IF NOT EXISTS`, chạy lại không reset trạng thái.

Đã áp dụng migration trên **qldt_demo**, chưa áp dụng **qldt_database** thật. Demo vẫn có 5 tài khoản, 0 tài khoản bị bắt buộc đổi, không thay mật khẩu các tài khoản demo. Phải áp dụng migration trước khi chạy mã mới trên CSDL khác.

Cờ được đọc từ CSDL khi kiểm tra phiên mỗi request; không tin tham số URL hoặc chỉ dựa vào biến giao diện. Khi cờ bật, GET tới chức năng PHP khác chuyển về trang đổi mật khẩu; POST tới chức năng khác bị chặn 403. Chỉ cho phép trang đổi mật khẩu và đăng xuất đúng phương thức/CSRF. Giao diện bắt buộc ẩn sidebar chức năng, có lời giải thích và nút đăng xuất riêng; hỗ trợ cuộn trên điện thoại.

Đổi mật khẩu khóa hàng tài khoản trong transaction, kiểm tra tài khoản active, fingerprint phiên còn hợp lệ, mật khẩu hiện tại, độ dài mới 8–72 byte, không trùng mật khẩu hiện tại; xác nhận mật khẩu ở form. Cờ chỉ bị xóa khi thay đổi thành công. Sai mật khẩu, xác nhận không khớp, quá độ dài hoặc thiếu CSRF không bỏ cờ.

Mật khẩu được hash, không lưu bản rõ trong báo cáo/log. Ghi audit loại hành động và ID, không ghi giá trị mật khẩu. Đổi mật khẩu chủ động bình thường cũng yêu cầu đăng nhập lại sau khi thành công. Cơ chế vô hiệu hóa phiên tiếp tục dùng fingerprint và phiên bản phiên của đợt bảo mật trước.

## Tập tin chính

- `auth/login.php`, `auth/ho_tro_mat_khau.php`: liên kết và hướng dẫn công khai.
- `helpers/PasswordSupport.php`, `bootstrap.php`: đọc và kiểm tra cấu hình hỗ trợ.
- `lanh_dao/includes/password_support_settings.php`, `lanh_dao/xu_ly_ho_tro_mat_khau.php`, `lanh_dao/cai_dat_thong_so.php`: cấu hình kênh hỗ trợ.
- `lanh_dao/xu_ly_tai_khoan.php`, `lanh_dao/includes/account_security_form.php`: mật khẩu cấp lại là mật khẩu tạm và hướng dẫn xác minh.
- `models/NguoiDungModel.php`, `helpers/security.php`, `helpers/functions.php`, `change_password.php`: trạng thái đăng nhập, chặn truy cập, đổi mật khẩu và phiên.
- Migration 004, schema, CLI apply và `tests/password_support/`.

## Kết quả kiểm thử

**56/56 kiểm tra riêng đạt**: 16 model, 29 HTTP, 11 Edge headless trên CSDL tổng hợp **qldt_password_test**. Không dùng CSDL demo/thật để reset tài khoản trong bài thử.

Kiểm tra mặc định không bắt đổi, cờ đăng nhập, sai/trùng/quá dài mật khẩu, không đổi tài khoản người khác, giữ cờ sau lỗi, hash và xóa cờ sau thành công, vô hiệu hóa phiên cũ, cấu hình hỗ trợ hợp lệ/sai định dạng/escape, quyền và CSRF, mật khẩu tạm chuyển đúng trang, chặn dashboard/profile/chức năng trực tiếp và POST trước khi đổi, giới hạn theo byte, nhiều phiên tạm, cấp lại lần sau tiếp tục bắt đổi và trường hợp Giảng viên.

Trình duyệt kiểm tra liên kết, trang hướng dẫn mobile không tràn ngang, giải thích đổi bắt buộc, sidebar ẩn, các ô password được che, form có CSRF, điều hướng không vượt rào, đổi xong đăng nhập lại và vào dashboard bằng mật khẩu riêng. Không có ngoại lệ JavaScript; đã xem ảnh hướng dẫn và form bắt buộc trên điện thoại.

Chạy lại **112/112 kiểm tra hồi quy bảo mật đạt** trên `qldt_security_test`, gồm đăng nhập, quyền, CSRF, khóa/cấp lại mật khẩu, import và đăng ký cạnh tranh. PHP lint hợp lệ; không phát hiện Warning/Fatal/Notice trong log HTTP riêng của chức năng. Ảnh/log ở `storage/baseline/password-support-*` và `password_support-*`, bị Git bỏ qua.

## Dùng thử demo

1. Mở trang đăng nhập và bấm Quên mật khẩu để xem hướng dẫn mặc định.
2. Lãnh đạo vào Cài đặt thông số, phần Kênh hỗ trợ quên mật khẩu; chỉ điền email/điện thoại khi có thông tin chính thức.
3. Khi muốn thử toàn bộ quy trình, chọn một tài khoản Sinh viên thử nghiệm, cấp mật khẩu tạm qua Quản lý tài khoản.
4. Đăng nhập tài khoản đó trong cửa sổ riêng, thử truy cập danh sách đề tài trước khi đổi (phải quay về đổi mật khẩu), rồi đổi sang mật khẩu riêng và đăng nhập lại.

Giới hạn: xác minh danh tính và chuyển mật khẩu tạm vẫn là công việc trực tiếp của bộ phận phụ trách; chưa có phiếu hỗ trợ, gửi email/SMS, OTP hoặc thời hạn tự hết hiệu lực riêng cho mật khẩu tạm. Mật khẩu tạm bị hạn chế chức năng cho đến khi đổi, không phải mật khẩu chỉ đăng nhập được đúng một lần. Giữ kiến trúc PHP hiện tại; chưa chuyển MVC.
