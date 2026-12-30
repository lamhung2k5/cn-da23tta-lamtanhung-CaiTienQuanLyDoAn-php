# Website Quản lý Đồ án

Hệ thống web hỗ trợ đăng ký, duyệt, hướng dẫn và theo dõi đề tài đồ án Cơ sở ngành và Chuyên ngành, với ba vai trò: Sinh viên, Giảng viên và Lãnh đạo.

## Thông tin đồ án

| Mục | Nội dung |
|---|---|
| Tên đề tài | [Điền tên đề tài chính thức] |
| Sinh viên thực hiện | [Họ tên] |
| Mã số sinh viên | [MSSV] |
| Lớp | [Lớp] |
| Giảng viên hướng dẫn | [Học hàm, học vị, họ tên] |
| Email liên hệ | [Email] |
| Điện thoại | [Số điện thoại] |

## Chức năng chính

- **Trang công khai:** trang chủ, giới thiệu giảng viên, danh sách đề tài, thông báo, kế hoạch đồ án.
- **Sinh viên:** tìm kiếm và lọc đề tài, lưu đề tài quan tâm, đăng ký theo từng hệ, theo dõi trạng thái và mốc đồ án.
- **Giảng viên:** tạo và quản lý đề tài, duyệt yêu cầu đăng ký, theo dõi sinh viên hướng dẫn.
- **Lãnh đạo:** duyệt đề tài, phân công giảng viên chấm, quản lý tài khoản (nhập danh sách), thông báo, lịch và giới hạn đăng ký, xuất danh sách.

## Công nghệ

PHP (tổ chức MVC trong `scr/app/`), MariaDB, HTML/CSS/JavaScript thuần với bộ giao diện riêng, PHPMailer, Docker.

## Cấu trúc thư mục

| Thư mục | Nội dung |
|---|---|
| `setup/` | Hướng dẫn cài đặt, sơ đồ triển khai, dữ liệu thử |
| `scr/` | Mã nguồn, cấu trúc cơ sở dữ liệu, kiểm thử |
| `docker/` | Tập tin triển khai bằng Docker |
| `progress-report/` | Báo cáo tiến độ |
| `thesis/` | Tài liệu đồ án (`doc`, `pdf`, `html`, `abs`, `refs`) |
| `soft/` | Phần mềm sử dụng |

## Chạy nhanh bằng Docker

```bash
docker compose -f docker/docker-compose.yml up -d --build
```

Mở <http://localhost:8080>. Chi tiết, cách cài bằng XAMPP và xử lý lỗi: [setup/HUONG_DAN_CAI_DAT.md](setup/HUONG_DAN_CAI_DAT.md).

## Tài khoản dùng thử

Mật khẩu chung: `BaselineDemo!2026` (chỉ dùng cho dữ liệu thử trên máy cá nhân).

| Vai trò | Email |
|---|---|
| Sinh viên | `sv1@example.test` |
| Giảng viên | `gv1@example.test` |
| Lãnh đạo | `ld1@example.test` |
