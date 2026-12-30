# Hướng dẫn cài đặt

## Sơ đồ triển khai

```mermaid
flowchart LR
    U[Trình duyệt] -->|HTTP cổng 8080| W[web<br/>Apache + PHP 8.3]
    U -->|HTTP cổng 8081| P[phpMyAdmin]
    W -->|cổng 3306| D[(db<br/>MariaDB 10.11)]
    P --> D
    S[scr/ - mã nguồn] -.gắn vào.-> W
    I[schema.sql, seed.sql,<br/>du_lieu_thu.sql] -.nạp lần đầu.-> D
```

## Cách 1: Docker (khuyến nghị)

Yêu cầu: Docker Desktop (hoặc Docker Engine có Compose), có Internet ở lần dựng đầu tiên.

Từ thư mục gốc của repo:

```bash
docker compose -f docker/docker-compose.yml up -d --build
```

- Website: <http://localhost:8080>
- phpMyAdmin: <http://localhost:8081> (người dùng `qldt_app`, mật khẩu `qldt_local_only`)

Lần chạy đầu, cơ sở dữ liệu được tạo và nạp dữ liệu thử tự động, mất khoảng một phút.

Đổi cổng khi bị trùng (PowerShell):

```powershell
$env:WEB_PORT=8090; $env:PMA_PORT=8091; docker compose -f docker/docker-compose.yml up -d
```

Dừng hệ thống: `docker compose -f docker/docker-compose.yml down`.
Nạp lại dữ liệu thử từ đầu (**xóa toàn bộ dữ liệu của bản cài này**): thêm `-v` vào lệnh `down`, rồi chạy lại lệnh `up`.

## Cách 2: XAMPP trên Windows

Yêu cầu: XAMPP (PHP 8.2 trở lên, MariaDB), Composer. Bật các extension `pdo_mysql`, `mbstring`, `zip`, `gd`, `curl`.

1. Chép **nội dung** thư mục `scr/` vào `C:\xampp\htdocs\WebsiteQuanLyDeTai\` (giữ đúng tên thư mục này).
2. Trong thư mục vừa chép, chạy `composer install`.
3. Trong phpMyAdmin, tạo cơ sở dữ liệu `qldt_database` (bảng mã `utf8mb4_unicode_ci`).
4. Import lần lượt: `scr/database/schema.sql`, `scr/database/seed.sql`, `setup/du_lieu_thu.sql`.
5. Nếu MariaDB có mật khẩu hoặc dùng tên khác: chép `config/local.example.php` thành `config/local.php` và sửa.
6. Bật Apache và MySQL, mở <http://localhost/WebsiteQuanLyDeTai/>.

## Dữ liệu thử

`du_lieu_thu.sql` chứa dữ liệu hư cấu dùng cho các hình trong báo cáo, gồm nhiều sinh viên, giảng viên, đề tài, yêu cầu đăng ký, thông báo và mốc thời gian. Chỉ import **một lần** trên cơ sở dữ liệu vừa tạo bằng `schema.sql` và `seed.sql`.

- Mật khẩu chung: `BaselineDemo!2026`.
- Sinh viên `sv1`–`sv9`, Giảng viên `gv1`–`gv6`, Lãnh đạo `ld1` (đuôi `@example.test`). Tài khoản `sv9` bị yêu cầu đổi mật khẩu khi đăng nhập.
- Thời gian đăng ký đề tài trong dữ liệu thử kết thúc vào tháng 01/2027. Sau thời điểm đó, đăng nhập Lãnh đạo và gia hạn trong phần cài đặt để thử chức năng đăng ký.

## Lưu ý

- Gửi email cần cấu hình SMTP riêng (xem `scr/config/config.php`); không cấu hình thì các chức năng khác vẫn chạy.
- Ảnh trang chủ do Lãnh đạo tải lên không nằm trong repo.
