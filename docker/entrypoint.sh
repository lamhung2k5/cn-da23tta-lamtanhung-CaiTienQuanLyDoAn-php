#!/bin/sh
set -e
# Thư mục ứng dụng cần ghi khi chạy
mkdir -p /var/www/html/storage/security /var/www/html/uploads/banners
chown -R www-data:www-data /var/www/html/storage /var/www/html/uploads 2>/dev/null || true
exec docker-php-entrypoint "$@"
