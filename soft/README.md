# Phần mềm sử dụng

| Phần mềm | Phiên bản dùng khi phát triển | Trang tải |
|---|---|---|
| Docker Desktop | Docker 29.8, Compose 5.5 | https://www.docker.com/products/docker-desktop/ |
| PHP (trong Docker) | 8.3 | https://www.php.net/ |
| XAMPP | PHP 8.2 | https://www.apachefriends.org/ |
| MariaDB (trong Docker) | 10.11 | https://mariadb.org/download/ |
| Composer | 2 | https://getcomposer.org/ |
| Node.js (đóng gói giao diện) | 24 | https://nodejs.org/ |

Bộ giao diện được đóng gói lại bằng `node tools/build-tvu-assets.mjs` (chạy trong `scr/`). Chỉ cần khi sửa CSS/JavaScript nguồn.

## Công cụ kiểm thử bảo mật

| Công cụ | Phiên bản | Trang tải |
|---|---|---|
| OWASP ZAP (DAST) | 2.17.1 | https://www.zaproxy.org/download/ |
| Semgrep OSS (SAST) | — | https://semgrep.dev/docs/getting-started/ |

Bộ cài ZAP không lưu trong repo vì vượt giới hạn 100 MB mỗi file của GitHub.
