# Hướng dẫn thêm chức năng mới

Module mẫu là **Phân công chấm** (`LeaderAssignment*`).

## 1. Quy ước tách lớp

```
Entry point (.php) → Controller → Service → Model
                         ↓
                     ViewModel → View / Partial
```

| Lớp | Nằm ở | Làm gì | Không làm |
|---|---|---|---|
| Entry point | `sinh_vien/`, `giang_vien/`, `lanh_dao/`... | Giữ URL; nạp `bootstrap.php`, gọi Controller | Logic, SQL, HTML |
| Controller | `app/Controllers/`, kế thừa `App\Core\BaseController` | Phân quyền, method, CSRF, đọc request, trả response | Nghiệp vụ, SQL |
| Service | `app/Services/` | Kiểm tra dữ liệu, quyền nghiệp vụ, transaction | SQL, `header()`, HTML |
| Model | `app/Models/`, kế thừa `\BaseModel` | SQL dùng prepared statement | Đọc `$_GET`/`$_POST`, quyết định quyền |
| ViewModel | `app/ViewModels/` | Lọc tham số, tạo URL, chuẩn bị dữ liệu hiển thị | Ghi database |
| View / Partial | `app/Views/`, partial chung ở `app/Views/partials/` | HTML, escape bằng `e()` | Truy vấn, nghiệp vụ |

- **Model mới đặt ở `app/Models/`** (namespace `App\Models`, được Composer tự nạp). `models/` ở gốc repo là mã cũ, nạp tay trong `bootstrap.php`: vẫn gọi được, nhưng không thêm file mới vào đó.
- **Không dùng `includes/` cũ** cho trang mới.
- Lỗi nghiệp vụ: ném `App\Services\TopicManagementException($thongBao, $maHttp)`. Lỗi khác: ghi log bằng `$this->logError()`, trả thông báo chung với mã 503.

### `BaseController` có gì

| Hàm | Ghi chú |
|---|---|
| `requireRole($role)`, `currentUser()` | Gọi helper cũ |
| `validateCsrf($token)`, `deny($status)` | `deny` dừng script |
| `render($template, $data)` | **In ra** view; cần chuỗi thì dùng `View::render()` |
| `json($payload, $status)`, `redirect($url, $status = 303)` | **Không dừng script**: phải `return` ngay sau đó. `redirect` nhận URL đầy đủ |
| `flash($key, $message)`, `wantsJson()`, `logError($e)` | Gọi helper cũ |

## 2. Quy trình 5 bước

Ví dụ: trang mới "Biên bản" của Lãnh đạo, mã trang `minutes`.

### Bước 1: Model và Service

- `app/Models/MinutesModel.php`: mỗi truy vấn là một method có tên rõ ràng.
- `app/Services/MinutesService.php`: kiểm tra quyền trong constructor, kiểm tra dữ liệu vào. Khi ghi, mở transaction qua `\Database::getInstance()->getConnection()`; Model dùng chung kết nối này.

Mẫu: `LeaderAssignmentService::save()` và `LeaderAssignmentModel::lockRegistration()`.

### Bước 2: ViewModel, Controller, entry point

- `app/ViewModels/MinutesViewModel.php`: có `base()` (dữ liệu khung trang), `url()`, `filters()`. Trong `base()` đặt cờ riêng (`'leaderMinutes' => true`) và `'page' => 'minutes'`. Xem `LeaderAssignmentViewModel::base()`.
- `app/Controllers/MinutesController.php`: theo `LeaderAssignmentController`.
- Entry point `lanh_dao/bien_ban.php`:

```php
<?php
require_once __DIR__ . '/../bootstrap.php';
(new \App\Controllers\MinutesController())->show();
```

Nếu trang có biểu mẫu POST: thêm `<?= csrf_field() ?>` vào form, và khai báo trang quay về trong `securityFormReturnPage()` (`helpers/security.php`).

### Bước 3: View

- Tạo `app/Views/leaders/minutes.php`. Dữ liệu nằm trong biến `$vm`.
- **Đăng ký tên** `'leaders/minutes'` vào `View::TEMPLATES` trong `app/Core/View.php`. Thiếu bước này sẽ lỗi `Unknown view.`
- Controller ghép trang: `$vm['content'] = View::render('leaders/minutes', $vm);` rồi `$this->render('layouts/workspace', $vm);`. Khu Sinh viên dùng `layouts/student`, trang công khai dùng `layouts/public`.

### Bước 4: Menu

- Thêm một dòng `[id, nhãn, đường dẫn, icon]` vào đúng vai trò trong `app/ViewModels/WorkspaceNavigationViewModel.php`. `id` phải trùng `$vm['page']`. Tên icon lấy từ `StudentPortalViewModel::icon()`.
- Thêm cờ (`leaderMinutes`) vào điều kiện trong `app/Services/WorkspaceNavigationService.php`. Thiếu thì mục menu không sáng khi đang ở trang.

### Bước 5: CSS/JS riêng (nếu có)

1. Tạo `resources/tvu/leader-minutes.css` / `.js`. Ưu tiên token và class có sẵn, không ghi đè Header.
2. Khai báo trong danh sách `inputs` của `tools/build-tvu-assets.mjs`.
3. Nạp trong `app/Views/layouts/workspace.php` bằng điều kiện theo cờ (`!empty($vm['leaderMinutes'])`), dùng `Asset::url('leader-minutes.css')`.
4. Chạy `node tools/build-tvu-assets.mjs`, commit cả nguồn, `assets/tvu/` và `config/tvu-assets.json`.

## 3. Đọc module mẫu

| Lớp | File |
|---|---|
| Entry point | `lanh_dao/danh_sach_phan_cong.php` (URL cũ chỉ nhận POST: `xu_ly_phan_cong.php`, `xu_ly_phan_cong_cham.php`) |
| Controller | `app/Controllers/LeaderAssignmentController.php` |
| Service | `app/Services/LeaderAssignmentService.php` |
| Model | `app/Models/LeaderAssignmentModel.php` |
| ViewModel | `app/ViewModels/LeaderAssignmentViewModel.php` |
| View | `app/Views/leaders/assignment.php` |
| CSS/JS | `resources/tvu/leader-assignment.css`, `leader-assignment.js` |

- Mẫu về **cách trình bày code** là Controller. Service, Model, ViewModel của module này đúng về tách lớp nhưng còn viết dồn dòng; code mới nên theo PSR-12.
- Các Controller khác chưa kế thừa `BaseController`. Chuyển dần khi có việc sửa chúng.

## 4. Kiểm tra trước khi bàn giao

- `php -l <file>` cho mọi file PHP đã tạo hoặc sửa.
- Mở trang bằng đúng vai trò; thử vai trò khác phải bị chặn.
- Thử gửi form sai dữ liệu và kiểm tra thông báo lỗi.
