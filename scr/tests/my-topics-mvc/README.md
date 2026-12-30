# Đề tài của tôi — MVC checks

Chạy từ E:/Docker-Web với Docker mở, Edge CDP9243. Browser dùng adapter hiện hữu, không chạy hai suite browser đồng thời.

```powershell
node WebsiteQuanLyDoAn/tools/build-tvu-assets.mjs
docker compose exec -T web php tests/my-topics-mvc/service-check.php
docker compose exec -T web php tests/my-topics-mvc/view-check.php
docker compose exec -T web php tests/my-topics-mvc/parity.php
docker compose exec -T --user www-data web php tests/student-mvc/prepare-session.php | Set-Content .recovery/student-mvc-session.json -Encoding UTF8
node WebsiteQuanLyDoAn/tests/my-topics-mvc/browser-check.mjs
docker compose exec -T web php tests/my-topics-mvc/render-fixtures.php
node WebsiteQuanLyDoAn/tests/my-topics-mvc/interactions.mjs
node WebsiteQuanLyDoAn/tests/my-topics-mvc/boundary-check.mjs
```

Không đổi DB/account/password khi prepare-session; dùng phiên riêng của www-data và lưu cookie ngoài webroot. Các file PHP test CLI-only; thư mục tests bị Apache chặn. Rendered fixtures chỉ để đọc bằng Node rồi gắn vào test frame. ID đăng ký trong fixture là0; native submit/fetch được thay trong đúng test frame, không gửi rút/xóa thật. Không expose fixture bằng tham số GET trong Controller.

[Gallery](index.html) · Bàn giao. Protected-source không rebase để bỏ qua thay đổi policy.
