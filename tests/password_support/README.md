# Kiểm thử hỗ trợ quên mật khẩu

Yêu cầu XAMPP MariaDB local, PHP `E:/xampp/php/php.exe`, Node.js 24, PowerShell; Edge nếu kiểm tra trình duyệt.

```powershell
./tests/password_support/run.ps1 -Browser
```

Lần đầu tạo CSDL tổng hợp cố định `qldt_password_test` từ schema/seed; từ chối ghi đè CSDL đã tồn tại, không tự xóa DB. Bộ kiểm thử thay mật khẩu, cờ bắt buộc và kênh hỗ trợ chỉ trong DB này.

Chạy lại HTTP/browser trên fixture hiện có:

```powershell
./tests/password_support/run.ps1 -ReuseTestDatabase -Browser
```

Chế độ reuse không chạy lại nhóm model. HTTP chuẩn hóa tài khoản thử bằng luồng cấp lại/đổi mật khẩu thật, rồi tạo lại trạng thái cần kiểm tra; có thể chạy lại sau khi browser đã thay mật khẩu thử.

PHP chỉ nghe `127.0.0.1:8092`, Edge debug loopback cổng 9225; tiến trình do runner tạo được dừng khi xong. Endpoint environment yêu cầu đúng DB, cờ PASSWORD_SUPPORT_TEST_MODE và loopback. Log/ảnh/profile Edge trong `storage/baseline/`, không commit.

Kết quả: 16 model + 29 HTTP + 11 browser = 56 kiểm tra. Không dùng tài khoản/dữ liệu demo hoặc thật làm đối tượng reset trong các bài thử.
