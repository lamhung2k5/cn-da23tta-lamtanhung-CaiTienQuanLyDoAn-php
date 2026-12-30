# Kiểm thử phản hồi lỗi quản lý tài khoản

```powershell
./tests/account_ui/run.ps1
```

Tạo mới CSDL tổng hợp `qldt_account_ui_test`, từ chối ghi đè CSDL đã có. Chạy lại với `-ReuseTestDatabase` để dùng lại fixture; ca thành công cuối cùng mở lại tài khoản thử đã khóa.

Máy chủ PHP loopback cổng 8094, session riêng `storage/baseline/account-ui-sessions`. Script `expire.php` chỉ chạy CLI, chỉ mở session trong thư mục thử đó để mô phỏng hết thời gian. Không sửa session thật, không thay đổi tài khoản/CSDL ứng dụng. Log và session thử bị Git bỏ qua.

15 kiểm tra HTTP: form HTML quay về giao diện có lỗi, các request kỹ thuật vẫn có mã từ chối, giữ lựa chọn không giữ mật khẩu, thiếu/sai CSRF, phiên hết hạn/không có phiên và thao tác thành công.
