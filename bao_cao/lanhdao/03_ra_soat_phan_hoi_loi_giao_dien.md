# Rà soát các phản hồi lỗi chỉ có chữ hoặc sai định dạng

Ngày: 24/11/2026. Phạm vi: lỗi tương tự form quản lý tài khoản vừa sửa. Đây là kết quả rà soát, chưa sửa thêm luồng ứng dụng trong đợt này.

## Cách kiểm tra

Tìm `securityDeny`, HTTP error, exit/die và các nơi gọi fetch/response.json trong mã ứng dụng. Tái hiện 12 tình huống qua HTTP trên `qldt_account_ui_test`, máy chủ loopback 8094, session riêng trong `storage/baseline/account-ui-sessions`. Chỉ gửi dữ liệu không hợp lệ để kiểm tra từ chối; không tạo tài khoản, lưu liên kết menu hoặc đổi cấu hình thật. Phiên hết hạn được mô phỏng bằng script CLI của bộ account_ui, không sửa phiên thật.

## 1. Tạo tài khoản còn ngắt sang chữ thuần — đã tái hiện

File `lanh_dao/xu_ly_tao_nguoi_dung.php`, các nhánh kiểm tra trước phần xử lý chính:

| Tình huống | Phản hồi thực tế |
|---|---|
| Tạo thêm Lãnh đạo nhưng sai mật khẩu xác nhận | 403 text, không quay về form |
| Vai trò không hợp lệ | 400 text |
| Mật khẩu dài hơn 72 byte | 400 text |

Các lỗi khác như thiếu dữ liệu, email trùng đã dùng flash + redirect, nên cùng màn hình hiện có hai cách phản hồi không nhất quán. Đây không phải việc cho phép vượt kiểm tra: dữ liệu sai vẫn bị chặn, nhưng trải nghiệm lỗi chưa phù hợp.

## 2. Cấu hình liên kết menu còn ngắt trang — đã tái hiện

File `lanh_dao/cau_hinh_menu.php`: nhập URL không phải HTTP/HTTPS dẫn đến `securityDeny(400, ...)`, chỉ hiện câu báo lỗi. Request thử dùng URL không hợp lệ, bị chặn trước bước ghi `config/links_config.json`; không sửa file cấu hình menu.

Nên báo lỗi ngay trong trang, giữ các giá trị không nhạy cảm đã nhập và không ghi khi có liên kết sai.

## 3. Hết phiên khi gửi form khác vẫn trả 401 chữ thuần — đã tái hiện

Nguyên nhân chung trong `helpers/security.php::validateSchoolSession`: nhánh xử lý form HTML hiện chỉ đặc biệt hóa cho `lanh_dao/xu_ly_tai_khoan.php`. Các POST khác từ phiên không hợp lệ vẫn gọi `securityDeny(401, ...)`.

Đã tái hiện trên:

- `lanh_dao/quan_ly_thong_bao.php`.
- `lanh_dao/xu_ly_co_che_dang_ky.php`.
- `giang_vien/tao_de_tai.php`.
- `sinh_vien/dang_ky_de_tai.php`.
- `change_password.php`.

Theo mã nguồn, các form khác cùng qua bootstrap như cập nhật hồ sơ, lưu lịch, cấu hình kênh hỗ trợ, giới thiệu giảng viên, rút yêu cầu và import cũng chịu nhánh chung này khi gửi từ phiên cũ. Chưa tái hiện từng endpoint còn lại nên không ghi là đã thử tất cả.

Nên cho form trình duyệt chuyển đến đăng nhập có thông báo; không tự gửi lại thao tác sau đăng nhập, không lưu mật khẩu để khôi phục form.

## 4. CSRF cũ/sai ở các form khác vẫn trả 403 chữ thuần — đã tái hiện một đại diện

Trong `helpers/security.php::initializeSecurity`, ngoài form tài khoản đã sửa, token sai/hết hiệu lực còn gọi `securityDeny(403, ...)`. Đã tái hiện bằng POST HTML tới `lanh_dao/quan_ly_noi_dung_do_an.php` thiếu token.

Các form khác dùng cùng nhánh có phạm vi ảnh hưởng tương tự. Nên quay về trang nguồn đã xác định an toàn hoặc trang lỗi có giao diện; không chuyển hướng theo Referer tùy ý và không bỏ kiểm tra token.

## 5. AJAX hết phiên nhận sai định dạng — đã tái hiện phản hồi, đối chiếu mã gọi

Đã thử `lanh_dao/xu_ly_cai_dat.php`:

- Lần POST từ phiên vừa hết thời gian: HTTP 401, body chữ thuần.
- POST tiếp theo khi không còn phiên: theo redirect đến trang đăng nhập, nhận HTTP 200 HTML.

Các nơi gọi `.json()` không thể đọc hai phản hồi này như JSON. Đã thấy cách gọi tương tự trong:

- `lanh_dao/danh_sach_phan_cong.php` → `xu_ly_phan_cong.php`, catch báo lỗi kết nối chung.
- `lanh_dao/js_phan_cong_cham.js` → `xu_ly_phan_cong_cham.php`.
- `sinh_vien/dashboard.php` → `xoa_dang_ky.php`, catch có thể hiện lỗi kỹ thuật phân tích JSON.
- Các nhánh cập nhật cài đặt bằng AJAX.

Phản hồi sai định dạng được tái hiện ở endpoint cài đặt; chưa bấm thực tế tất cả các thao tác AJAX khác trong trình duyệt. Cần sửa phối hợp phía máy chủ và JavaScript: trả JSON lỗi có status phù hợp, hiển thị hết phiên/đăng nhập lại rõ ràng, không nhầm thành lỗi kết nối và không tự phát lại request.

## 6. Auto-save kế hoạch có thể ghi nhận thành công dù request lỗi — xác nhận từ mã nguồn

File `lanh_dao/cai_dat_thong_so.php`, nhánh auto-save kế hoạch: fetch `xu_ly_cai_dat.php` rồi `.text()`, sau đó luôn console.log “Đã lưu kế hoạch tự động”. Không kiểm tra `response.ok` hoặc kết quả nghiệp vụ ở nhánh đó.

Do đó 401/403/HTML đăng nhập có thể vẫn đi vào nhánh log thành công. Chưa tái hiện thông báo trực quan trong trình duyệt; kết luận hiện tại là kiểm tra thành công trong mã thiếu điều kiện, không khẳng định giao diện đã hiện một toast lưu thành công.

Nên ưu tiên sửa cùng nhóm AJAX: hiển thị trạng thái lưu thật, báo khi chưa lưu được, tránh để người dùng tưởng thay đổi đã được lưu.

## Các trường hợp không nên gom nhầm

- Endpoint OTP/OAuth/đăng ký công khai cũ trả 404 vì đã chủ động vô hiệu hóa, không phải lỗi cần mở lại.
- JSON hợp lệ từ handler AJAX không phải trang lỗi giao diện.
- GET vào handler chỉ chấp nhận POST cần tiếp tục từ chối, không tự biến thành thao tác ghi.
- Chặn truy cập chéo chủ sở hữu và vai trò sai là yêu cầu bảo mật; có thể bổ sung trang lỗi dễ hiểu nhưng phải giữ việc từ chối.
- Trang chi tiết thông báo/giảng viên không tồn tại đã có HTML 404 tối giản; có thể làm đẹp sau, không cùng loại với response text trần.
- Exception chưa được bắt tại lớp chung vẫn thành text 500. Đây là nhánh lỗi dự phòng theo mã nguồn, chưa cố tình gây lỗi DB thật để tái hiện.

## Thứ tự sửa đề xuất

1. Chuẩn hóa phân biệt điều hướng form HTML và request kỹ thuật ở lớp chung cho hết phiên/CSRF; danh sách trang quay về phải do ứng dụng xác định, không tin URL tùy ý.
2. Sửa tạo tài khoản và cấu hình menu để lỗi nghiệp vụ nằm trong giao diện.
3. Chuẩn hóa JSON lỗi và cách hiển thị lại đăng nhập cho AJAX; sửa auto-save không báo lưu khi request thất bại.
4. Kiểm tra lại đầy đủ quyền, CSRF, phiên, form không chứa mật khẩu cũ và không phát lại thao tác sau đăng nhập.

Chưa commit/push đợt rà soát; không thay đổi nguồn xử lý ứng dụng hoặc dữ liệu thật trong lần này. Script tái hiện tạm và log nằm ở `storage/baseline/error-response-audit.*`, bị Git bỏ qua.
