# Student MVC — Tổng quan và Danh sách đề tài

Hai entrypoint cũ giữ nguyên URL. Không ghi vào database hiện có trong kiểm thử. Các yêu cầu mutation dừng ở CSRF/phương thức/ID không hợp lệ; C13 chỉ mở rồi hủy.

Chạy từ `E:/Docker-Web`, Docker đang mở:

```powershell
node WebsiteQuanLyDoAn/tools/build-tvu-assets.mjs
docker compose exec -T --user www-data web php tests/student-mvc/prepare-session.php | Set-Content .recovery/student-mvc-session.json -Encoding UTF8
docker compose exec -T web php tests/student-mvc/check.php
docker compose exec -T web php tests/student-mvc/lint.php
node WebsiteQuanLyDoAn/tests/student-mvc/browser-check.mjs
node WebsiteQuanLyDoAn/tests/student-mvc/boundary-check.mjs
node WebsiteQuanLyDoAn/tests/student-mvc/interactions.mjs
```

Browser: Edge CDP9243, dùng adapter sẵn có. Prepare-session là CLI-only, dùng tài khoản đang tồn tại và không đổi dữ liệu/mật khẩu. Phải chạy dưới www-data để Apache đọc được session. Cookie tạm chỉ lưu ngoài webroot, không đưa vào báo cáo. Thư mục tests bị Apache chặn truy cập. Ảnh/báo cáo mở trực tiếp trên máy.

Danh sách nguồn được bảo vệ nằm trong protected-source.json. Không rebase danh sách để bỏ qua thay đổi policy. Các báo cáo là bằng chứng cho lần kiểm tra hiện hành; thay code cần chạy lại.

Xem bàn giao và [ảnh](index.html). Chưa thử transaction đăng ký/xóa hợp lệ trên DB hiện có hoặc thiết bị thật/screen reader. Đề tài của tôi đã chuyển tiếp tại bàn giao riêng. Đề tài quan tâm và Hồ sơ vẫn giữ màn hiện hành.
