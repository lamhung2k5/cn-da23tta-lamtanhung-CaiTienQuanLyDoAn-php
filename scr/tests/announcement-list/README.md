# Announcement List — MVC integration

Giao diện danh sách đã được duyệt và tích hợp ngày 10/12/2026 tại `thong_bao_cong_khai.php?page=...`.

- `HomeController` giữ GET-only, no-store và HTTP 503/Retry-After khi không tải được dữ liệu; bổ sung cấu hình giao diện danh sách và pagination view-model.
- `LandingPageService` và `ThongBaoModel` không đổi: 10 tin/trang cho danh sách, clamp trang, giữ nguyên policy công khai và thứ tự hiện hành.
- `LandingViewModel::announcement()` bổ sung datetime có offset, giữ nguyên title/summary/date/href đang dùng.
- `PaginationViewModel` chuẩn bị số trang, dấu …, trước/sau và trạng thái hiện tại; partial chỉ render dữ liệu.
- `partials/announcement-item.php`, `partials/pagination.php` đồng bộ markup/class với component đã duyệt trong Design System. CSS dùng trực tiếp nguồn `styles/announcement-list.css`, build qua manifest.
- `home/announcements.php` hiển thị số tin trên trang/tổng số tin, không chú thích dữ liệu mẫu; tách rỗng khỏi lỗi. Không hiển thị bộ đếm giả khi lỗi.
- Layout tải public shell thay cho calendar runtime trên danh sách; không có fixture adapter. Landing giữ nguyên runtime và nội dung.

## Kiểm tra

```powershell
node tools/build-tvu-assets.mjs
docker exec qldt-local-web-1 php tests/announcement-list/render.php
node tests/announcement-list/browser.mjs
```

PHP test đạt 308 điều kiện với controller/service/view thật, model in-memory: 0/7/24/397 tin, đầu/giữa/cuối, trang ngoài phạm vi hoặc không hợp lệ, escape, trạng thái rỗng và HTTP 503 không lộ lỗi nội bộ. Không ghi database. Browser test cần Edge CDP 9243 và Docker 8082, đạt 65 điều kiện trên dữ liệu thật, 8 kích thước từ 320 đến 1920px, sáng/tối; kiểm tra route chi tiết và landing, bộ đếm và không tải mock/calendar.

Ảnh và kết quả local: `storage/baseline/announcement-list/`. Đã rà desktop sáng và mobile tối. Database hiện có một thông báo công khai nên phân trang nhiều trang, empty và unavailable được kiểm tra bằng test cô lập; không tuyên bố đã thử các dataset đó trên database thật. Không đổi schema, policy, dữ liệu hoặc quyền truy cập.
