# Hai cơ chế đăng ký đề tài do Lãnh đạo cấu hình

Ngày: 22/11/2026. Đã triển khai và kiểm thử, chờ người dùng dùng thử demo. Chưa commit/push đợt này.

## Mục tiêu và phạm vi

Giữ kiến trúc PHP hiện tại. Lãnh đạo chọn riêng cho Cơ sở ngành và Chuyên ngành một trong hai cơ chế:

| Giá trị cấu hình | Tên hiển thị | Trạng thái đăng ký mới hợp lệ |
|---|---|---|
| `direct` | Đăng ký trực tiếp | `da_duyet`, xác nhận ngay |
| `manual` | Chờ Giảng viên duyệt | `cho_duyet`, chưa chiếm chỗ |

Mặc định hai hệ đều direct để giữ hành vi hiện tại. Mỗi đề tài xác nhận tối đa một sinh viên; kiểm tra sức chứa và giới hạn hướng dẫn vẫn thực hiện phía máy chủ. Giới hạn tổng sinh viên của Giảng viên được tính bằng số đã được xác nhận, không tính yêu cầu đang chờ.

## Cấu hình và chuyển cơ chế

Vào **Lãnh đạo → Cài đặt thông số → Đăng ký đề tài → Cơ chế đăng ký đề tài**. Form cơ chế tách khỏi form lịch/giới hạn quan tâm; có hai danh sách chọn và ô xác nhận bắt buộc.

Chỉ đổi cơ chế cho một hệ khi hệ đó đang đóng theo lịch thực tế hoặc đã tạm đóng, đồng thời không còn bất kỳ yêu cầu `cho_duyet` nào của hệ đó. Chỉ đóng ngày nhận yêu cầu không tự xóa/từ chối các yêu cầu tồn đọng.

Trình tự: tạm đóng/lưu lịch trước → Giảng viên xử lý hoặc Sinh viên rút yêu cầu còn chờ → chọn cơ chế mới và xác nhận → lưu → mở lại lịch khi cần. Các đề tài đã được xác nhận giữ nguyên. Không tự chuyển hàng loạt yêu cầu chờ sang được duyệt khi đổi cơ chế.

Kiểm tra điều kiện trong transaction, không chỉ bằng giao diện. Form gửi kèm cơ chế cũ để phát hiện trang cấu hình đã lỗi thời; nếu người khác đã đổi cấu hình, yêu cầu tải lại trang. Cần Lãnh đạo + POST + CSRF. Nếu một hệ không thỏa điều kiện, toàn bộ lần lưu cơ chế được rollback.

## Luồng Sinh viên

### Đăng ký trực tiếp

Nút **Đăng ký ngay**. Kiểm tra lịch, quyền sở hữu hồ sơ, đề tài công khai/được duyệt, chưa có đề tài xác nhận cùng hệ, chưa có yêu cầu đang chờ cùng hệ và giới hạn Giảng viên. Hợp lệ thì xác nhận ngay; đề tài hết chỗ biến khỏi danh sách có thể đăng ký như trước.

### Chờ Giảng viên duyệt

Nút **Gửi yêu cầu đăng ký**. Nhiều Sinh viên có thể cùng yêu cầu một đề tài chưa có người được nhận. Mỗi Sinh viên chỉ có một yêu cầu chờ trong mỗi hệ, kể cả gửi đến các Giảng viên khác nhau; vẫn có thể có yêu cầu của hệ còn lại.

Yêu cầu đang chờ không tăng số lượng đăng ký, không giữ chỗ, không làm đề tài biến khỏi danh sách của Sinh viên khác. Đề tài của tôi hiển thị trạng thái chờ và nút **Rút yêu cầu**. Chỉ chủ yêu cầu được rút khi vẫn đang chờ; có thể rút cả sau khi hết thời gian nhận yêu cầu, nhưng chỉ gửi lại khi lịch cho đăng ký.

Rút là xóa bản ghi yêu cầu chờ, giữ dấu vết hành động trong audit; chưa bổ sung trạng thái `da_rut` hoặc bảng lưu toàn bộ lịch sử yêu cầu. Không được rút đăng ký đã được xác nhận. Rút/duyệt chạy đồng thời chỉ một thao tác thắng.

Yêu cầu đã bị từ chối có thể gửi lại khi còn đủ điều kiện và trong thời gian nhận đăng ký. Với cùng đề tài, dùng lại bản ghi bị từ chối và xóa trạng thái/lý do xử lý cũ, không tạo trùng khóa Sinh viên–đề tài. Đề tài đã được nhận bởi người khác vẫn không thể đăng ký lại. Đây không phải cơ chế lưu nhiều lần nộp như các bản lịch sử riêng.

## Luồng Giảng viên

Menu Duyệt sinh viên hiện khi có ít nhất một hệ chờ duyệt hoặc còn tồn đọng yêu cầu cũ; chế độ trực tiếp không phát sinh yêu cầu chờ mới. Giữ trang duyệt cũ và các thao tác duyệt/từ chối/hàng loạt, bổ sung nhãn cơ chế, không thay đổi vai trò tài khoản.

Giảng viên chỉ xử lý đề tài của mình; quyền xử lý của Lãnh đạo theo cơ chế phân quyền đã có vẫn được giữ. Có thể xét duyệt sau khi thời gian gửi yêu cầu kết thúc. Mỗi lần duyệt kiểm tra lại sức chứa, đề tài còn được duyệt/công khai, hạn mức Giảng viên và Sinh viên chưa có đề tài xác nhận cùng hệ.

Khi duyệt một người:

1. Xác nhận yêu cầu đó và cập nhật bộ đếm.
2. Tự từ chối các yêu cầu còn chờ của đề tài, ghi lý do **Đề tài đã được duyệt cho sinh viên khác.**
3. Nếu dữ liệu cũ có các yêu cầu chờ khác cùng hệ của người vừa được nhận, tự từ chối chúng với lý do đã có đề tài được duyệt cùng hệ.
4. Thông báo cho người được duyệt và những người bị từ chối, cùng transaction với quyết định. Duyệt lại bản ghi đã duyệt không tăng bộ đếm hoặc gửi lại thông báo.

Từ chối thủ công yêu cầu lý do. Duyệt hàng loạt có thể nhận một người trong nhóm cạnh tranh, tự xử lý những người còn lại và không báo chúng là lỗi bất ngờ. Các yêu cầu ở đề tài khác chưa đủ điều kiện vì hạn mức Giảng viên vẫn chờ để Giảng viên từ chối hoặc Sinh viên rút, không tự chuyển sang được nhận.

Thông báo gửi Giảng viên khi nộp yêu cầu phân biệt rõ yêu cầu cần duyệt với đăng ký đã xác nhận. Thông báo đăng ký trực tiếp dẫn về Sinh viên của tôi thay vì màn hình xét duyệt. Thông báo tiếp nhận yêu cầu/đăng ký mới vẫn là bước phụ sau khi đăng ký được lưu; lỗi gửi thông báo không hủy yêu cầu đã lưu.

## Đề tài quan tâm và chi tiết đề tài

Trạng thái chờ duyệt riêng với đã đăng ký. Mục đã lưu không bị xóa khi gửi yêu cầu; có nhãn chờ và liên kết Đề tài của tôi. Có yêu cầu khác cùng hệ thì không gửi thêm, nhưng vẫn được thêm/bỏ quan tâm vì chưa được xác nhận. Khi được nhận, quy tắc khóa thêm quan tâm cùng hệ giữ nguyên như trước. Nếu người khác được nhận, mục quan tâm vẫn giữ với nhãn đã có Sinh viên đăng ký và nút đăng ký bị khóa.

Danh sách, trang chi tiết và trang quan tâm dùng nhãn thao tác phù hợp cơ chế. Bỏ nhánh cũ tự sửa trạng thái hàng loạt khi chỉ GET trang Đề tài của tôi; các thay đổi trạng thái nay nằm trong thao tác đăng ký/duyệt/từ chối/rút có kiểm tra quyền và transaction.

## CSDL và đồng thời

Migration `005_co_che_dang_ky.sql` thêm `dang_ky_de_tai.co_che_dang_ky` (VARCHAR(20), mặc định direct) để lưu cơ chế tại thời điểm nộp; thêm hai khóa `dang_ky_csn_co_che`, `dang_ky_cn_co_che` trong bảng `cai_dat`. Các bản ghi chờ cũ được phân loại manual nhưng vẫn giữ nguyên trạng thái chờ; cấu hình mặc định không tự chuyển sang manual. Chạy lại migration không ghi đè cấu hình đã lưu hoặc tự duyệt/xóa dữ liệu.

Đã cập nhật schema/seed cài mới và CLI `database/apply_005.php`. Chỉ áp dụng trên **qldt_demo**, chưa áp dụng **qldt_database** thật. Demo được xác nhận cả hai hệ vẫn direct và không có yêu cầu chờ thử nghiệm. Khi triển khai nơi khác cần áp dụng các migration trước và 005 theo thứ tự.

Các luồng đăng ký, quyết định, rút và thay đổi cấu hình đều khóa hai hàng cơ chế theo một thứ tự trước, sau đó khóa Giảng viên/Sinh viên/đề tài và bản ghi yêu cầu. Đọc số lượng sau chờ khóa dùng READ COMMITTED. Cách này chủ động tuần tự hóa các quyết định/cấu hình ở quy mô ứng dụng hiện tại để giữ nhất quán; nếu cần tải lớn hơn phải đánh giá lại mức chia nhỏ phạm vi khóa.

## Tập tin chính

- `helpers/RegistrationPolicy.php`, `bootstrap.php`: đọc cơ chế, khóa và điều kiện chuyển.
- `lanh_dao/includes/cai_dat_dang_ky.php`, `lanh_dao/xu_ly_co_che_dang_ky.php`, `lanh_dao/xu_ly_cai_dat_dang_ky.php`: giao diện và lưu cơ chế/lịch.
- `models/RegistrationWorkflow.php`: nộp, duyệt/từ chối, tự xử lý cạnh tranh, rút và hàng loạt.
- `models/DeTaiModel.php`, `models/DeTaiQuanTamModel.php`, `helpers/DeTaiQuanTamService.php`: khả dụng và ngữ cảnh chờ/đã xác nhận.
- Các trang đăng ký, danh sách, chi tiết, Đề tài của tôi, Đề tài quan tâm và `sinh_vien/rut_yeu_cau.php`.
- Menu Giảng viên, màn hình/handler duyệt, `models/ThongBaoModel.php`, khối lịch công khai.
- Migration/schema/seed, `tests/registration_modes/`; cập nhật kiểm thử bảo mật để bấm form POST thay cho liên kết GET cũ đã bỏ.

## Kết quả kiểm thử

**82 kiểm tra riêng đạt:** 32 model, 28 HTTP, 6 tương tranh bằng tiến trình PHP độc lập, 3 hàng loạt và 13 Edge headless. CSDL tổng hợp cố định **qldt_modes_test**, không dùng tài khoản/dữ liệu demo hoặc thật để thử đăng ký.

Phạm vi: mặc định và độc lập hai hệ, chặn đổi khi đang mở/còn chờ/thiếu xác nhận/form cũ, giữ bản đã duyệt, chưa chiếm chỗ khi chờ, nhiều người cùng yêu cầu, một yêu cầu mỗi hệ, quyền, CSRF, rút và đăng ký lại, retry từ chối, xét duyệt sau đóng, tự từ chối, thông báo một lần, số lượng đúng, menu/nút/nhãn và wishlist.

Tương tranh: cùng Sinh viên gửi hai Giảng viên chỉ một yêu cầu tồn tại; hai quyết định duyệt cùng đề tài chỉ một người được nhận; duyệt cùng lúc với rút chỉ một thao tác thành công và bộ đếm khớp dữ liệu. Trình duyệt kiểm tra quy trình nộp/rút/nộp lại/duyệt, trạng thái người thắng/người còn lại, form cấu hình thực sự hiện sau chuyển tab, dropdown từng hệ và xác nhận bắt buộc; không có ngoại lệ JavaScript.

Hồi quy **112/112 bảo mật** và **64/64 Đề tài quan tâm** đạt trên `qldt_security_test`/`qldt_follow_test`. Hai ca trình duyệt của bộ bảo mật ban đầu còn chọn liên kết GET cũ nên không chạy được thao tác; đã cập nhật chọn form POST thật, kiểm tra cả CSRF lẫn request POST và chạy lại đạt toàn bộ. Không bỏ bớt kiểm tra bảo mật.

Log/ảnh nằm ở `storage/baseline/registration-modes-*` và `registration_modes-*`, bị Git bỏ qua. PHP lint và diff check được rà trước bàn giao. Đã xem ảnh cấu hình và Đề tài của tôi trên điện thoại. Chưa commit/push các thay đổi đợt này.

## Dùng thử demo

1. Vào tab Đăng ký đề tài, tạm đóng đăng ký và lưu lịch.
2. Chọn Chờ Giảng viên duyệt cho Cơ sở ngành, giữ Chuyên ngành trực tiếp, xác nhận và lưu cơ chế.
3. Mở lại đăng ký với lịch phù hợp. Dùng hai tài khoản Sinh viên gửi yêu cầu cùng một đề tài; mỗi người có thể thử rút khi còn chờ.
4. Đăng nhập Giảng viên sở hữu đề tài, mở Duyệt sinh viên và duyệt một người. Kiểm tra người đó được xác nhận, người còn lại có lý do từ chối, wishlist không mất.
5. Muốn quay lại trực tiếp: đóng nhận đăng ký, xử lý hết các yêu cầu chờ của hệ đó rồi đổi cơ chế; các đề tài đã nhận giữ nguyên.
