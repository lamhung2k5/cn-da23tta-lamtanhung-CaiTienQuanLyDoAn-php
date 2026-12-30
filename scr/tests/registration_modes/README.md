# Kiểm thử hai cơ chế đăng ký

Yêu cầu XAMPP PHP/MariaDB local, Node.js 24, PowerShell và Edge nếu chọn browser.

```powershell
./tests/registration_modes/run.ps1 -Browser
```

Lần đầu tạo CSDL tổng hợp `qldt_modes_test`, từ chối ghi đè CSDL đã tồn tại. Không tự xóa DB.

```powershell
./tests/registration_modes/run.ps1 -ReuseTestDatabase -Browser
```

Reuse bỏ qua nhóm model ban đầu. Runner reset bản ghi đăng ký và cấu hình trong DB thử trước các nhóm HTTP/race/bulk/browser; không dùng fixture này làm dữ liệu demo. Fixture/worker chỉ chạy CLI và cố định tên DB thử.

PHP chỉ nghe `127.0.0.1:8093`, Edge debug loopback cổng 9226; tiến trình do runner tạo được dừng khi xong. Endpoint environment yêu cầu đúng DB/cờ REGISTRATION_MODES_TEST_MODE/loopback. Log, JSON kết quả worker và ảnh trong `storage/baseline/`, bị Git bỏ qua.

Kết quả: 32 model + 28 HTTP + 6 race + 3 bulk + 13 browser = 82 kiểm tra. Race dùng tiến trình PHP độc lập cùng thời điểm bắt đầu, không dùng máy chủ PHP đơn luồng để mô phỏng đồng thời.
