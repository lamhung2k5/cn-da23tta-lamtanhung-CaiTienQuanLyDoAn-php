# Chi tiết thông báo — MVC

Giao diện Institutional Editorial Detail C+ được người dùng duyệt và tích hợp ngày 09/12/2026. Route tương thích: `chi_tiet_thong_bao.php?id=...`.

Luồng: entry point → `AnnouncementController::show()` → `ThongBaoModel::getPublicAnnouncement()` → `AnnouncementDetailViewModel` → view `announcements/detail` → layout `public`.

Controller giữ GET-only, ID nguyên dương, leadership preview và `Cache-Control: no-store`. Model/policy không đổi: chỉ thông báo có `nguoi_nhan_id IS NULL`; public chỉ active; preview chỉ Lãnh đạo. Thiếu/không khả dụng trả cùng trang HTTP 404 trung tính. Middleware CSRF có thể từ chối POST bằng 403 trước khi đến GET-only 405 của controller.

View dùng Header/Footer chung, không có nhãn dữ liệu mẫu hoặc Test Controls. Nội dung escape bằng `e()` đúng một lần, giữ dòng với `pre-wrap`, không `nl2br`, không parse HTML/Markdown. CSS article và JS public được build qua manifest; trang chi tiết không tải calendar hoặc fixture. `public.js` được sinh từ hành vi shell production để menu/theme không bị phân nhánh triển khai riêng. Không thay đổi schema, dữ liệu, thông báo cá nhân hoặc trang quản lý.

## Build và kiểm tra

```powershell
node tools/build-tvu-assets.mjs
docker exec qldt-local-web-1 php tests/editorial-detail/render.php
# Edge headless CDP 9243 và Docker localhost:8082 đang chạy:
node tests/editorial-detail/browser.mjs
```

Kết quả: 95 kiểm tra controller/view cô lập và 64 kiểm tra HTTP/browser đạt. Kiểm tra PHP lint đạt cho controller, view-model, view và layout. Ma trận 1920/1440/1366/1280/1024/768/390/320px, light/dark; không tràn ngang, metadata và điều hướng đúng, theme/menu hoạt động, không lỗi JavaScript hoặc asset. Landing và danh sách thông báo vẫn hoạt động. Đã rà ảnh desktop/mobile sáng/tối.

Ảnh và kết quả local: `storage/baseline/editorial-detail/` (không đưa dữ liệu thật vào Git). Test browser chọn ID đang công khai từ danh sách, không hardcode dữ liệu mẫu và không ghi database. Kiểm tra preview được mô phỏng ở biên model/controller, chưa chạy bằng tài khoản Lãnh đạo thật; không tuyên bố đã kiểm tra phiên đăng nhập đó. Bản HTML đã kiểm tra nội dung dài/chuỗi liền/HTML ở bước duyệt; bộ test PHP bổ sung giữ nguyên văn bản và escape.

Các file chính: `app/Controllers/AnnouncementController.php`, `app/ViewModels/AnnouncementDetailViewModel.php`, `app/Views/announcements/detail.php`. Layout chung thêm nhánh asset dành cho article; `app/Core/View.php` thêm template vào allowlist. `tools/build-tvu-assets.mjs` thêm `article.css` và sinh `public.js` theo hash. Không sửa phần comment người dùng đang có trong `index.php`.
