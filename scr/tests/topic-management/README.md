# Chạy kiểm thử TM4.1+ RC1

Chỉ dùng DB/container thử, không chạy POST bằng tài khoản thật hoặc trên cổng 8082.

1. Dùng Docker image đã có `mariadb:10.11`, `qldt-local-web`, network `qldt-local_default`. Tạo `qldt-tm-db-test`, label `tvu.task=topic-management`, không host port. DB thử có root rỗng, không dùng credentials thật.
2. `docker exec qldt-local-web-1 php tests/topic-management/prepare.php` tạo **mới** `qldt_tm_test`; từ chối ghi đè DB đã tồn tại. Load schema/seed/migrations + fixture riêng. Không chạy file prepare của dashboard vì đó là bộ fixture khác.
3. Container `qldt-tm-web-test` dùng source bind `/var/www/html`, volume vendor chỉ đọc như main, cổng loopback8090; biến `LOCAL_DB_HOST=qldt-tm-db-test`, `LOCAL_DB_NAME=qldt_tm_test`, `LOCAL_DB_USER=root`, `LOCAL_DB_PASS=` và `APP_BASE_PATH=/`.
4. Chạy `prepare-sessions.php` dưới www-data trong test web; lưu stdout riêng vào workspace `.recovery/tm-test-sessions.json`. Không in hoặc commit session.
5. Chạy `check.php` **một lần** với fixture ban đầu; script ghi thay đổi có chủ đích chỉ trong DB thử. Các assert tiếp theo dựa trạng thái sau script này.
6. Browser Edge CDP9244 với profile thử riêng, `--disable-extensions`. Từ workspace root chạy tuần tự `node WebsiteQuanLyDoAn/tests/topic-management/browser.mjs`, `http.mjs`, `edges.mjs`, `actions.mjs`, `regression.mjs`, `unload.mjs`, `final-review.mjs`. Các script cùng trình duyệt không chạy song song. Browser/HTTP actions chỉ nhắm cổng8090.
7. Chạy `protected.php` để kiểm tra lại tài khoản/hồ sơ/cấu hình/nguồn/counter và dữ liệu người khác. Các JSON kết quả/ảnh là bằng chứng cho lần chạy ghi trong báo cáo, không phải baseline để tự cập nhật khi thất bại.
8. Kiểm tra label/name trước khi dừng/xóa **chỉ hai container thử**. Không xóa container, volume hoặc DB chính.

`protected-source.json` chụp trước tích hợp, không cập nhật để làm test qua. `protected-db.json` chụp tài khoản/hồ sơ/cấu hình sau chuẩn bị fixture. Kiểm thử service lỗi thông báo dùng trigger có finally gỡ; không thay schema ứng dụng thật. Các bộ browser có mô phỏng lỗi fetch để kiểm tra feedback, được phân biệt với server tests trong báo cáo.

Lần triển khai RC1 đã kết thúc 7 phiên tạm, xác nhận 8 bảng dữ liệu chính giữ nguyên hash và đã xóa đúng hai container thử có label topic-management (kèm volume ẩn danh của DB thử). App chính tiếp tục chạy ở8082. Để chạy lại bộ service từ đầu cần tạo mới fixture.
