# Bộ tự kiểm thử thủ công hệ thống quản lý đề tài

Ngày lập: 22/11/2026. Đây là danh sách để người dùng tự thực hiện, **chưa phải kết quả người dùng đã kiểm thử**. Cột kết quả mặc định để trống (`—`); thay bằng Đạt / Lỗi / Chặn / Không áp dụng và ghi chú nếu cần.

Tổng cộng **183 ca**, mỗi ca có mã riêng, thao tác và kết quả mong đợi. Có 9 ca rà soát chức năng cũ chưa bảo trì sâu, được ghi riêng để không nhầm với phạm vi đã kiểm thử tự động.

Phạm vi chính: các chức năng đã bảo trì và bổ sung trong phiên bản hiện tại, cùng luồng tạo đề tài → duyệt → đăng ký → quản lý sinh viên. Không thể coi danh sách hữu hạn này là mọi tổ hợp dữ liệu có thể phát sinh. Các trang cũ chưa bảo trì sâu có nhóm rà soát riêng cuối tài liệu.

## 1. Chuẩn bị và thứ tự chạy

Nên thử trên bản sao CSDL thật hoặc các tài khoản/đề tài thử riêng. Các ca đăng ký, duyệt, xóa, cấp lại mật khẩu và khóa tài khoản thực sự thay đổi dữ liệu. Không chạy runner có `ResetTestDatabase` để tự kiểm thử trên dữ liệu thật; các bộ tự động là việc riêng.

Chuẩn bị trước khi đánh dấu kết quả:

- Sao lưu CSDL sẽ dùng; ghi tên CSDL và thời điểm sao lưu vào nhật ký. Kiểm tra `config/local.php` đang trỏ đúng CSDL, không công khai nội dung file cấu hình.
- CSDL có các migration 002–005. Nếu dùng CSDL cũ chưa nâng cấp, thực hiện theo hướng dẫn database trước; không import schema/seed lên CSDL thật đang có dữ liệu.
- Tài khoản thử phải có hồ sơ đúng vai trò, trạng thái active và mật khẩu bcrypt hợp lệ. Chuỗi hash trong DBeaver không phải mật khẩu dùng để đăng nhập. Không ghi mật khẩu/hash vào kết quả kiểm thử.
- Chuẩn bị LD-A là Lãnh đạo chính, LD-B là Lãnh đạo dự phòng cho ca khóa/quyền; GV-A và GV-B là hai Giảng viên; SV-A/SV-B cho đăng ký trực tiếp, SV-C/SV-D cho chờ duyệt, SV-E cho ca bổ sung. Dùng mã có tiền tố `KT22_` để phân biệt dữ liệu thử với thật.
- Tạo vài đề tài CSN và CN của cả hai Giảng viên: bản nháp, bản chờ Lãnh đạo duyệt, bản đã duyệt còn trống. Mỗi đề tài một chỗ. Có ít nhất 7 đề tài đã duyệt để thử giới hạn quan tâm. Dùng mã đề tài `KT22_CSN_01`, `KT22_CN_01`…
- Điền dữ liệu khác nhau: tiêu đề, Giảng viên; công nghệ ví dụ `PHP, MySQL`, `Java`, `JavaScript`, ` php , Bootstrap`, `C++, .NET`, và một đề tài để trống công nghệ.
- Dùng trình duyệt thường cho LD-A, cửa sổ ẩn danh cho Sinh viên và trình duyệt khác cho Giảng viên. Hai tab cùng một cửa sổ thường dùng chung phiên, không đại diện hai người khác nhau.
- Ghi lại cấu hình ban đầu: giới hạn quan tâm, hạn mức Giảng viên, lịch hai hệ, cơ chế hai hệ, trạng thái công khai/thông báo và kênh hỗ trợ. Khôi phục cấu hình cần thiết khi kết thúc.

Thứ tự khuyến nghị: Môi trường → Đăng nhập → Tài khoản/mật khẩu → Đề tài → Lịch/cấu hình → Tìm kiếm/quan tâm → Trực tiếp bằng SV-A/B → Chờ duyệt bằng SV-C/D → Chuyển cơ chế → Trang công khai/thông báo → Quyền/đồng thời/giao diện. Dùng đề tài và tài khoản mới cho ca bị chặn bởi kết quả ca trước; không cố xóa một đăng ký đã được xác nhận để đặt lại tình huống.

## 2. Môi trường và dữ liệu

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| MT01 | Bật Apache/MySQL; mở `/WebsiteQuanLyDeTai/`. | Trang chủ mở được, không lỗi SQLSTATE/kết nối. | — |
| MT02 | Kiểm tra tên CSDL trong `config/local.php` và kết nối DBeaver/phpMyAdmin. | Đúng CSDL dự định thử; không nhầm demo hoặc DB kiểm thử. | — |
| MT03 | Mở đăng nhập, trang Khoa, danh sách đề tài công khai, thông báo đồ án. | Không lỗi PHP, không trang trắng hoặc lộ thông tin kết nối. | — |
| MT04 | Đăng nhập bằng tài khoản có trong CSDL đang chọn. | Dùng tài khoản đúng nguồn; tài khoản demo không được giả định tồn tại trong DB thật. | — |
| MT05 | Kiểm tra tài khoản thử có vai trò và hồ sơ tương ứng. | Có đủ hồ sơ để vào dashboard; lỗi thiếu hồ sơ được ghi thành vấn đề dữ liệu, không nhầm với lỗi kết nối. | — |

## 3. Đăng nhập, đăng xuất và quyền cơ bản

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| DN01 | Đăng nhập lần lượt SV, GV, LD với mật khẩu đúng. | Vào dashboard đúng vai trò, đúng tên người dùng. | — |
| DN02 | Nhập mật khẩu sai cho tài khoản thử. | Không đăng nhập; báo lỗi chung, không tiết lộ mật khẩu hoặc chi tiết DB. | — |
| DN03 | Nhập email không tồn tại. | Bị từ chối, không tiết lộ chi tiết nội bộ. | — |
| DN04 | Bỏ trống email/mật khẩu hoặc nhập email sai định dạng. | Form hoặc máy chủ từ chối; không đăng nhập. | — |
| DN05 | Thử tài khoản bị khóa. | Không được đăng nhập dù mật khẩu đúng. | — |
| DN06 | Đăng nhập SV rồi nhập URL `/lanh_dao/cai_dat_thong_so.php`. | Không vào nội dung Lãnh đạo; chuyển về khu vực được phép. | — |
| DN07 | Đăng nhập GV rồi nhập URL quản lý tài khoản Lãnh đạo. | Bị chặn, không có thao tác quản trị. | — |
| DN08 | Đăng xuất bằng nút giao diện, rồi mở lại dashboard. | Phải đăng nhập lại; Back/refresh không khôi phục quyền thực hiện thao tác. | — |
| DN09 | Chưa đăng nhập, nhập trực tiếp URL trang SV/GV/LD. | Chuyển về đăng nhập, không hiện dữ liệu riêng. | — |
| DN10 | Thử nhập chuỗi hash `$2y$...` vào ô mật khẩu của tài khoản thử. | Không đăng nhập chỉ nhờ biết hash; phải dùng mật khẩu gốc. | — |
| DN11 | Chỉ trên tài khoản thử: kiểm tra trường hợp mật khẩu lưu rõ/MD5 cũ. | Không được chấp nhận; cần cấp lại/chuyển đúng bcrypt. Không bật lại fallback để vượt ca này. | — |
| DN12 | Trên môi trường thử: đăng nhập sai tài khoản thử 6 lần, thử lại từ cửa sổ riêng. | Hạn chế thử sai vẫn tồn tại, có thông báo đợi; không dùng tài khoản đang cần làm các ca tiếp theo. | — |

## 4. Quên mật khẩu và cấp lại mật khẩu

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| MK01 | Bấm Quên mật khẩu ở trang đăng nhập. | Mở hướng dẫn công khai, không yêu cầu đăng nhập. | — |
| MK02 | Chưa cấu hình email/điện thoại hỗ trợ. | Hướng dẫn liên hệ trực tiếp, không xuất hiện địa chỉ giả. | — |
| MK03 | LD điền email/điện thoại/hướng dẫn trong Cài đặt thông số, lưu và mở hướng dẫn. | Hiện đúng thông tin; liên kết email/điện thoại đúng. | — |
| MK04 | LD nhập email sai hoặc số điện thoại không hợp lệ. | Báo lỗi, không ghi đè cấu hình hợp lệ trước đó. | — |
| MK05 | Xem trang hướng dẫn. | Có yêu cầu mã SV/email trường, xác minh danh tính; không có form tự gửi yêu cầu hoặc hỏi mật khẩu cũ. | — |
| MK06 | LD cấp mật khẩu tạm cho SV-E, nhưng nhập sai mật khẩu xác nhận của LD. | Bị từ chối; tài khoản SV-E không thay đổi. | — |
| MK07 | SV-E đang đăng nhập ở cửa sổ khác; LD cấp lại thành công. | Phiên cũ không còn quyền; mật khẩu cũ không đăng nhập được. | — |
| MK08 | SV-E đăng nhập bằng mật khẩu tạm. | Chuyển đến Đổi mật khẩu; chưa vào dashboard. | — |
| MK09 | Khi đang bắt đổi, nhập URL profile/danh sách đề tài/trang quan tâm. | Quay về Đổi mật khẩu; không vượt rào bằng URL. | — |
| MK10 | Nhập sai mật khẩu hiện tại, xác nhận không khớp hoặc mật khẩu mới trùng mật khẩu tạm. | Báo lỗi; vẫn bị bắt đổi và chưa dùng chức năng khác. | — |
| MK11 | Nhập mật khẩu mới ngắn hơn 8 byte hoặc dài hơn 72 byte. | Bị từ chối; lưu ý chữ có dấu có thể chiếm nhiều byte. | — |
| MK12 | Đổi hợp lệ sang mật khẩu riêng. | Quay về đăng nhập; mật khẩu riêng vào dashboard được, mật khẩu tạm không còn dùng được. | — |
| MK13 | Đăng nhập hai phiên bằng mật khẩu tạm rồi đổi ở một phiên. | Phiên còn lại hết hiệu lực. | — |
| MK14 | Khi đang bắt đổi, bấm Đăng xuất. | Đăng xuất được mà không phải điền xong form mật khẩu. | — |
| MK15 | LD cấp lại lần nữa hoặc thử cấp lại cho một GV thử. | Lần cấp lại mới tiếp tục bắt đổi; áp dụng nhất quán cho vai trò được cấp lại. | — |
| MK16 | Tài khoản bình thường chủ động đổi mật khẩu. | Cần mật khẩu hiện tại; đổi thành công phải đăng nhập lại bằng mật khẩu mới. | — |

## 5. Quản lý tài khoản của Lãnh đạo

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| TK01 | LD tạo một SV thử mới với đủ dữ liệu. | Tạo tài khoản và hồ sơ SV tương ứng; đăng nhập được. | — |
| TK02 | LD tạo một GV thử mới. | Tạo đủ tài khoản/hồ sơ GV, không tự công khai trên trang Khoa. | — |
| TK03 | Tạo lại email/mã đã tồn tại hoặc bỏ dữ liệu bắt buộc. | Báo lỗi, không tạo dữ liệu nửa chừng/trùng. | — |
| TK04 | Tạo LD thử nhưng không xác nhận đúng mật khẩu hiện tại. | Không cấp vai trò Lãnh đạo. | — |
| TK05 | LD-A khóa tài khoản SV-E đang có phiên mở. | SV-E mất phiên, đăng nhập bị chặn. | — |
| TK06 | LD-A mở khóa SV-E. | Đăng nhập được bằng mật khẩu hợp lệ hiện có; không tự đổi mật khẩu. | — |
| TK07 | LD-A tự khóa mình. | Bị chặn. | — |
| TK08 | Chỉ trên bản sao DB: thử khóa LD hoạt động cuối cùng. | Bị chặn; không làm mất tài khoản quản lý cuối cùng. | — |
| TK09 | LD cấp lại mật khẩu cho tài khoản đang khóa. | Mật khẩu thay đổi nhưng tài khoản không tự được mở khóa. | — |

## 6. Giảng viên tạo đề tài và Lãnh đạo duyệt đề tài

Đây là **duyệt đề tài do GV đề xuất**, khác với **duyệt yêu cầu đăng ký của SV**.

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| DT01 | GV-A tạo nháp một CSN và một CN. | Lưu đúng tiêu đề, nội dung, hệ, công nghệ; chưa cho SV đăng ký khi còn nháp. | — |
| DT02 | Tạo/sửa đề tài thiếu trường bắt buộc. | Báo lỗi, không lưu đề tài sai. | — |
| DT03 | GV-A sửa bản nháp của mình. | Dữ liệu cập nhật đúng, không đổi chủ sở hữu. | — |
| DT04 | GV-A gửi đề tài lên Lãnh đạo duyệt. | Chuyển sang chờ duyệt; chưa thành đề tài SV có thể đăng ký. | — |
| DT05 | LD duyệt đề tài chờ. | Chuyển sang đã duyệt; xuất hiện ở danh sách phù hợp của SV. | — |
| DT06 | LD từ chối một đề tài thử với lý do. | GV thấy trạng thái/lý do; đề tài không được đăng ký. | — |
| DT07 | GV-B đổi ID trong URL/form để xem/sửa/gửi duyệt/xóa đề tài GV-A. | Không được thực hiện thao tác riêng tư của người khác. | — |
| DT08 | Xóa một bản nháp thử qua giao diện, rồi refresh. | Xóa đúng bản được phép; không xóa đề tài khác hoặc thực hiện lại thao tác ngoài ý muốn. | — |
| DT09 | Điền công nghệ nhiều mục cách nhau bằng dấu phẩy. | Lưu và hiển thị đúng các mục; không tạo công nghệ như một tài khoản hoặc quyền mới. | — |

## 7. Lịch đăng ký, hạn mức và cấu hình

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| CH01 | LD đặt lịch hai hệ khác nhau và lưu. | Đọc lại giữ đúng ngày/giờ theo Việt Nam, không tự đổi hệ. | — |
| CH02 | Đặt ngày đóng trước hoặc bằng ngày mở. | Từ chối; các trường cấu hình khác trong cùng lần lưu không bị cập nhật một phần. | — |
| CH03 | Đặt mở trong tương lai; SV xem danh sách/chi tiết/quan tâm. | Không đăng ký trước giờ; vẫn thêm/bỏ quan tâm khi đủ điều kiện. | — |
| CH04 | Đặt lịch đang mở. | SV đủ điều kiện thấy thao tác đăng ký phù hợp cơ chế. | — |
| CH05 | Đặt giờ đóng đã qua. | Không nhận đăng ký mới dù SV đã mở trang từ trước và chưa refresh. | — |
| CH06 | Tạm đóng thủ công trong lúc lịch còn mở. | Đăng ký mới bị chặn cả ở giao diện và lúc xử lý; quan tâm vẫn hoạt động. | — |
| CH07 | LD đổi hạn mức hướng dẫn của GV thử; kiểm tra khi đã đạt hạn mức. | Không nhận/xác nhận thêm vượt hạn mức; dữ liệu đã có không tự bị xóa. | — |
| CH08 | SV/GV cố mở trang hoặc gửi thao tác lưu cấu hình của LD. | Bị chặn, cấu hình giữ nguyên. | — |

## 8. Tìm kiếm và bộ lọc Sinh viên

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| TKSV01 | Gõ từ khóa, dừng khoảng 1–2 giây. | Không tự tải lại trang khi đang nhập. | — |
| TKSV02 | Tìm tên đề tài bằng Enter và bằng nút Tìm kiếm. | Hai cách cho kết quả đúng; giữ từ khóa sau tìm. | — |
| TKSV03 | Tìm theo tên GV. | Chỉ hiện đề tài đúng trong hệ đang chọn. | — |
| TKSV04 | Tìm từ chỉ có trong mô tả, không có trong tên đề tài/GV. | Không khớp chỉ vì mô tả; phạm vi hiện tại là tên đề tài và tên GV. | — |
| TKSV05 | Lọc Giảng viên. | Chỉ hiện đề tài của GV đã chọn; danh sách chọn không bị thu hẹp bởi từ khóa hiện tại. | — |
| TKSV06 | Lọc Đã quan tâm/Chưa quan tâm. | Đúng danh sách của chính SV đang đăng nhập, không lấy của người khác. | — |
| TKSV07 | Sắp xếp Mới nhất/Cũ nhất/Tên A–Z. | Thứ tự đúng; không mất các điều kiện lọc khác. | — |
| TKSV08 | Lọc công nghệ PHP với dữ liệu `PHP`, `php`, khoảng trắng. | Nhận đúng các mục PHP, không nhân đôi lựa chọn vì hoa/thường. | — |
| TKSV09 | Lọc Java, rồi JavaScript; thử C++, .NET. | Java không lấy nhầm JavaScript; tên có dấu đặc biệt vẫn lọc được. | — |
| TKSV10 | Chọn đồng thời từ khóa + GV + quan tâm + công nghệ. | Kết quả thỏa tất cả điều kiện, số kết quả đúng. | — |
| TKSV11 | Chuyển tab CSN/CN khi đang lọc. | Giữ từ khóa/quan tâm/sắp xếp; GV/công nghệ không có trong hệ mới được đưa về Tất cả. | — |
| TKSV12 | Tìm chuỗi không tồn tại rồi Xóa bộ lọc. | Có hướng dẫn không tìm thấy; xóa lọc trở về mặc định của tab hiện tại. | — |
| TKSV13 | Hệ đang xem không có dữ liệu công nghệ. | Chỉ có Tất cả công nghệ và hướng dẫn phù hợp; không tự tạo lựa chọn giả. | — |

## 9. Đề tài quan tâm

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| QT01 | SV chưa có đề tài, bấm Quan tâm trên danh sách và chi tiết. | Lưu đúng đề tài, nút và số lượng sidebar cập nhật. | — |
| QT02 | Quan tâm trước thời gian mở đăng ký. | Vẫn lưu được; không cho đăng ký sớm. | — |
| QT03 | Refresh/đăng xuất rồi đăng nhập lại. | Danh sách quan tâm được giữ. | — |
| QT04 | Quan tâm cùng một đề tài từ hai tab hoặc bấm lặp. | Chỉ một mục lưu, không tăng số lượng trùng. | — |
| QT05 | Với giới hạn 6, lưu tổng 6 đề tài CSN/CN rồi thêm mục thứ 7. | Tổng chung hai hệ tối đa 6; mục thứ 7 bị chặn. | — |
| QT06 | Bỏ một mục rồi thêm đề tài khác. | Giải phóng đúng một lượt, thêm được khi còn dưới giới hạn. | — |
| QT07 | LD giảm giới hạn xuống dưới số đã lưu. | Không mất mục cũ; phải bỏ bớt đến dưới giới hạn mới thêm được. | — |
| QT08 | LD nhập giới hạn 0, 51 hoặc số không nguyên. | Không lưu cấu hình sai. | — |
| QT09 | SV-A và SV-B mở trang quan tâm. | Mỗi người chỉ thấy danh sách của mình; đổi tham số URL không xem được của người khác. | — |
| QT10 | Đề tài đã lưu bị ẩn/xóa ở dữ liệu thử. | Hiện không khả dụng bằng thông tin lưu phù hợp; không lộ nội dung nháp và không đăng ký được; vẫn bỏ quan tâm được. | — |
| QT11 | Người khác được nhận đề tài đã lưu. | Mục vẫn còn, nhãn đã có SV đăng ký, nút đăng ký bị khóa. | — |
| QT12 | Chính SV được nhận đề tài đã lưu. | Hiện Đã đăng ký và liên kết Đề tài của tôi; vẫn bỏ quan tâm được. | — |
| QT13 | SV đã có CSN, thử thêm quan tâm CSN khác và CN chưa đăng ký. | Khóa thêm CSN với tooltip phù hợp; CN vẫn được thêm. | — |
| QT14 | Bỏ một mục CSN cũ sau khi đã có CSN, rồi thử thêm lại. | Bỏ được nhưng không thêm lại để vượt điều kiện cùng hệ. | — |
| QT15 | Quan tâm/rút quan tâm một đề tài còn trống. | Không làm tăng/giảm số chỗ đăng ký thật. | — |
| QT16 | Mở trang Đề tài quan tâm. | Không có footer thông tin đã yêu cầu bỏ; các thao tác/script vẫn chạy. | — |

## 10. Đăng ký trực tiếp — dùng SV-A/SV-B và đề tài riêng

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| TT01 | Cả hai hệ direct, không tồn đọng yêu cầu; GV mở dashboard/menu. | Mục Duyệt sinh viên không cần xuất hiện khi không có công việc chờ. | — |
| TT02 | SV-A đăng ký đề tài CSN còn trống trong lịch. | Được xác nhận ngay, không chờ GV; xuất hiện ở Đề tài của tôi. | — |
| TT03 | SV-B xem lại danh sách sau TT02. | Đề tài một chỗ đã có người nhận bị ẩn khỏi danh sách có thể đăng ký. | — |
| TT04 | SV-B giữ trang chi tiết từ trước, bấm đăng ký đề tài đã bị lấy. | Máy chủ từ chối, không có hai người được nhận. | — |
| TT05 | SV-A đăng ký thêm CSN khác. | Bị chặn vì đã có đề tài cùng hệ. | — |
| TT06 | SV-A đăng ký CN còn trống. | Được nếu chưa có CN và thỏa lịch/hạn mức của CN. | — |
| TT07 | Refresh sau khi đăng ký hoặc gửi lại thao tác từ tab cũ. | Không có bản ghi trùng, không cộng chỗ lần nữa. | — |
| TT08 | SV thử xóa/rút đăng ký đã được xác nhận. | Không được hủy bằng chức năng chỉ dành cho yêu cầu chờ/bị từ chối. | — |
| TT09 | GV xem Sinh viên của tôi và thông báo đăng ký. | Có đúng SV đã được xác nhận, liên kết thông báo phù hợp. | — |
| TT10 | Đăng ký đề tài nháp/chưa được LD duyệt hoặc GV đã đủ hạn mức. | Bị từ chối; không thay đổi bộ đếm/xác nhận. | — |

## 11. Chờ Giảng viên duyệt — dùng SV-C/SV-D chưa có đề tài cùng hệ

Trước nhóm này: đóng đăng ký, đổi CSN sang manual khi không còn yêu cầu chờ, giữ CN direct, rồi mở lịch phù hợp. Dùng đề tài trống khác nhóm TT.

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| CD01 | SV-C xem danh sách/chi tiết. | Cơ chế ghi chờ duyệt, nút Gửi yêu cầu đăng ký. | — |
| CD02 | SV-C gửi yêu cầu CSN. | Đề tài của tôi ghi chờ, có nút Rút yêu cầu; chưa được xác nhận. | — |
| CD03 | SV-D xem và gửi yêu cầu cùng đề tài. | Vẫn thấy và gửi được; có hai yêu cầu chờ nhưng chưa ai giữ chỗ. | — |
| CD04 | SV-C gửi thêm yêu cầu CSN cho đề tài/GV khác. | Bị chặn: mỗi SV một yêu cầu chờ mỗi hệ. | — |
| CD05 | SV-C có yêu cầu CSN, thử đăng ký CN đang direct. | CN vẫn xử lý độc lập và xác nhận ngay nếu đủ điều kiện. | — |
| CD06 | SV-C xem các đề tài quan tâm. | Phân biệt đang chờ với đã đăng ký; vẫn được thêm/bỏ quan tâm vì CSN chưa được nhận. | — |
| CD07 | SV-C rút yêu cầu của mình. | Mất yêu cầu chờ, không mất các mục quan tâm, không hủy CN đã nhận. | — |
| CD08 | SV-C gửi lại yêu cầu trong lịch đang mở. | Tạo lại trạng thái chờ hợp lệ, không bị lỗi khóa trùng. | — |
| CD09 | SV-D thử rút yêu cầu của SV-C bằng sửa ID. | Bị chặn, yêu cầu SV-C còn nguyên. | — |
| CD10 | GV-B thử duyệt/từ chối yêu cầu thuộc đề tài GV-A. | Bị chặn. | — |
| CD11 | GV-A duyệt SV-C trong hai người cùng chờ. | SV-C được xác nhận; SV-D tự bị từ chối với lý do đề tài đã được duyệt cho người khác; chỉ một chỗ. | — |
| CD12 | Mỗi SV xem thông báo và Đề tài của tôi sau CD11. | Người được nhận và người không được nhận có trạng thái/lý do đúng; không nhầm nhau. | — |
| CD13 | Mở lại/gửi lại duyệt SV-C đã được duyệt. | Không tăng số lượng hoặc gửi lại thông báo xác nhận. | — |
| CD14 | Với đề tài khác, GV từ chối thủ công và nhập lý do. | SV thấy đúng lý do, không được coi là đã có đề tài. | — |
| CD15 | GV từ chối nhưng bỏ trống lý do. | Không xử lý thành công yêu cầu thiếu lý do. | — |
| CD16 | SV bị từ chối gửi lại cùng đề tài còn trống khi lịch mở. | Cho phép thử lại, không lỗi trùng bản ghi; trạng thái/lý do cũ không được hiển thị như quyết định mới. | — |
| CD17 | Hết hạn gửi yêu cầu; GV xử lý yêu cầu đã có. | GV vẫn duyệt/từ chối được nếu đủ điều kiện sức chứa/hạn mức. | — |
| CD18 | Đã đóng nhận đăng ký; SV rút yêu cầu đang chờ rồi thử gửi lại. | Rút được, nhưng chưa được gửi yêu cầu mới khi đang đóng. | — |
| CD19 | GV chọn duyệt hàng loạt hai người cạnh tranh cùng đề tài. | Chỉ một người nhận; người còn lại được xử lý từ chối, không tăng hai chỗ. | — |
| CD20 | Giới hạn GV hết sau khi duyệt một đề tài khác; thử duyệt yêu cầu còn chờ. | Không vượt hạn mức; yêu cầu chưa đủ điều kiện không tự được xác nhận. Có thể từ chối hoặc cho SV rút. | — |

## 12. Chuyển cơ chế đăng ký

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| CC01 | Đang mở đăng ký, thử đổi direct ↔ manual. | Bị chặn, cấu hình cũ giữ nguyên. | — |
| CC02 | Đóng đăng ký nhưng hệ đó còn yêu cầu chờ, thử đổi. | Bị chặn; không tự duyệt/từ chối các yêu cầu để đổi cho xong. | — |
| CC03 | Đóng, xử lý hết chờ, chọn cơ chế nhưng không tích xác nhận. | Không lưu chuyển đổi. | — |
| CC04 | Đóng, hết yêu cầu chờ, xác nhận đổi riêng CSN. | Lưu được; CN không bị đổi theo. | — |
| CC05 | Kiểm tra đề tài đã được xác nhận trước khi đổi. | Giữ nguyên người nhận và trạng thái, không quay về chờ. | — |
| CC06 | Mở cùng form ở hai phiên LD; phiên 1 đổi thành công, phiên 2 gửi giá trị cũ. | Phiên 2 bị báo cấu hình đã thay đổi, phải tải lại. | — |
| CC07 | Mở lại đăng ký sau đổi, SV đủ điều kiện đăng ký. | Chạy đúng cơ chế mới; không chỉ đổi nhãn nút nhưng lưu sai trạng thái. | — |
| CC08 | Có pending cũ nhưng cấu hình đang direct sau nâng cấp dữ liệu cũ. | Có đường xử lý tồn đọng; không mất dữ liệu và không tự xác nhận hàng loạt. | — |

## 13. Giảng viên công khai trên landing page

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| GK01 | Tạo tài khoản GV thử mới, mở trang Khoa. | Chưa hiện khi chưa bật công khai. | — |
| GK02 | LD bật công khai GV-A ở Giới thiệu giảng viên. | Trang Khoa xuất hiện đúng người từ CSDL. | — |
| GK03 | LD sửa học vị, chức vụ, số nội bộ, khoa, chuyên môn, điện thoại. | Danh sách/chi tiết hiển thị đúng dữ liệu; trường chưa có hiện hướng dẫn phù hợp. | — |
| GK04 | Chọn Trưởng khoa làm chức vụ giới thiệu cho GV thử. | Chỉ thay thông tin giới thiệu, không tự cấp quyền Lãnh đạo. | — |
| GK05 | Lọc chức vụ trên trang Khoa. | Đúng nhóm và số lượng; không tìm thấy thì có trạng thái rỗng. | — |
| GK06 | Bấm Danh sách đề tài của GV-A. | Đúng hồ sơ và chỉ hiện/thống kê đề tài đã duyệt, không tính nháp/chờ/từ chối. | — |
| GK07 | Ẩn hồ sơ hoặc khóa tài khoản GV-A rồi mở lại URL chi tiết cũ. | Không còn công khai; URL trực tiếp không vượt được điều kiện ẩn. | — |
| GK08 | Dùng liên kết email cũ của hồ sơ đang công khai rồi hồ sơ đang ẩn. | Công khai thì mở đúng hồ sơ CSDL, ẩn thì không mở; không quay về dữ liệu code cứng. | — |
| GK09 | SV/GV cố vào màn hình hoặc gửi cập nhật giới thiệu của LD. | Bị chặn, hồ sơ không đổi. | — |
| GK10 | Mở Giới thiệu giảng viên bên LD. | Không có footer thông tin đã yêu cầu bỏ; các trang khác không bị mất footer ngoài phạm vi. | — |

## 14. Thông báo chung và chi tiết công khai

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| TB01 | LD tạo thông báo công khai, không giới hạn ngày. | Hiện trang chủ; bấm vào đọc đầy đủ không cần đăng nhập. | — |
| TB02 | Tạo thông báo ẩn; thử mở URL chi tiết từ cửa sổ chưa đăng nhập. | Không hiện trang chủ; chi tiết công khai trả không tìm thấy. | — |
| TB03 | Tạo thông báo bắt đầu ngày mai. | Chưa hiện cho công chúng; LD xem trước được bản đã lưu. | — |
| TB04 | Tạo thông báo hết hạn hôm qua, rồi bản hết hạn hôm nay. | Hôm qua không hiện; hôm nay còn hiệu lực đến hết ngày. | — |
| TB05 | Nhập ngày kết thúc trước ngày bắt đầu hoặc tiêu đề/nội dung không hợp lệ. | Báo lỗi, không lưu sai; bản nhập thông báo chung được giữ để sửa. | — |
| TB06 | Sửa thông báo hợp lệ rồi tải lại trang. | Nội dung đúng, không thêm/lưu lặp chỉ do refresh. | — |
| TB07 | Tìm tiêu đề/nội dung, lọc từng trạng thái và thử hơn 20 thông báo. | Kết quả đúng, có phân trang, không mất bản cũ khỏi quản lý. | — |
| TB08 | LD ẩn/mở/xóa một thông báo thử. | Danh sách và truy cập chi tiết công khai phản ánh đúng thay đổi. | — |
| TB09 | Chưa đăng nhập/SV thêm `preview=1` vào URL bản ẩn. | Không đọc được; chỉ LD xem trước được bản công khai thuộc phạm vi quản lý. | — |
| TB10 | Thử dùng trang chi tiết công khai với ID thông báo cá nhân. | Không lộ nội dung cá nhân, kể cả qua preview của LD. | — |
| TB11 | Nội dung thử có xuống dòng và `<script>alert(1)</script>`. | Hiển thị như văn bản, giữ xuống dòng, không bật hộp thoại/thực thi script. | — |
| TB12 | Trang chủ có quá 10 bản đang có hiệu lực. | Hiện tối đa 10 bản mới nhất; đây chưa phải trang lưu trữ công khai tất cả thông báo. | — |

## 15. Thông báo đồ án và lịch tự động

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| DA01 | LD sửa tiêu đề, mô tả, nhãn năm học và lưu. | Trang công khai hiển thị đúng, không giữ nhãn học kỳ code cứng khi chưa có dữ liệu. | — |
| DA02 | LD thêm/sửa/ẩn/xóa một mốc nộp bài hoặc bảo vệ theo từng hệ. | Đúng hệ và thứ tự; mốc ẩn không xuất hiện công khai. | — |
| DA03 | Nhập ngày 30/2 hoặc thứ tự không hợp lệ. | Từ chối, không lưu mốc sai. | — |
| DA04 | Sửa lưu ý và chọn Ẩn lưu ý, nhưng giữ trang công khai. | Trang còn mở, lưu ý không hiện; lưu trang lần sau không tự mở lại lưu ý. | — |
| DA05 | Cố lưu đồng thời trang và lưu ý sai dữ liệu. | Không cập nhật một nửa; bản trang cũ giữ nguyên. | — |
| DA06 | Khóa trang/đặt hiển thị trong tương lai/đã hết hạn. | Không lộ tiêu đề riêng, mốc và lưu ý của trang chưa công khai. | — |
| DA07 | LD mở trang công khai và bấm Chỉnh sửa nội dung. | Dẫn về màn hình quản lý riêng; không còn form sửa trực tiếp ở trang công khai. | — |
| DA08 | Đổi lịch/cơ chế đăng ký tại Cài đặt thông số, mở trang đồ án. | Khối lịch tự động hiển thị giờ/cơ chế thực tế từng hệ và trạng thái tạm đóng nếu có. | — |
| DA09 | Rà các mốc đăng ký nhập tay từ dữ liệu cũ. | Ghi nhận/ẩn/sửa mục trùng hoặc sai so với lịch tự động; hệ thống không tự đoán để xóa mốc cũ. | — |

## 16. Phân quyền, dữ liệu bất thường và đồng thời

Nhóm này nên làm trên bản sao DB. Các ca chỉnh request cần biết DevTools Network/Copy as fetch; nếu chưa quen, đánh dấu Chặn để kiểm tra cùng người phát triển, không đoán là Đạt chỉ vì nút bị ẩn.

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| AT01 | Gửi lại request thay đổi dữ liệu nhưng bỏ/sửa CSRF token. | Máy chủ từ chối; dữ liệu không thay đổi. | — |
| AT02 | Mở URL handler đăng ký/rút/duyệt bằng GET. | Không thay đổi dữ liệu; yêu cầu đúng POST. | — |
| AT03 | Sửa ID trong request để xóa quan tâm/rút/duyệt dữ liệu người khác. | Kiểm tra quyền phía máy chủ, không chỉ ẩn nút. | — |
| AT04 | Thử giá trị không tồn tại, số âm hoặc mảng ở tham số ID/cấu hình. | Báo lỗi có kiểm soát; không crash/lộ SQL hoặc thực hiện trên bản ghi khác. | — |
| AT05 | Nhập chuỗi giống SQL vào ô tìm kiếm. | Xử lý như dữ liệu, không làm truy vấn bỏ lọc hoặc thay đổi dữ liệu. | — |
| AT06 | Mở URL nguồn nội bộ như `database/schema.sql` qua Apache. | Không tải được dữ liệu nội bộ trái phép theo cấu hình bảo vệ hiện có. | — |
| DH01 | Hai SV ở hai trình duyệt bấm nhận ngay cùng một đề tài gần đồng thời. | Tối đa một người nhận, số lượng đúng. | — |
| DH02 | Cùng SV mở hai cửa sổ, đồng thời gửi hai yêu cầu CSN đến hai GV. | Tối đa một yêu cầu chờ CSN. | — |
| DH03 | Hai phiên GV cùng duyệt hai SV cạnh tranh. | Chỉ một người nhận; người còn lại bị từ chối, không đếm hai chỗ. | — |
| DH04 | SV rút đúng lúc GV duyệt cùng yêu cầu. | Chỉ một thao tác thắng: hoặc đã rút, hoặc đã được nhận; không xuất hiện trạng thái mâu thuẫn/bộ đếm sai. | — |
| DH05 | Đăng ký khi GV chỉ còn một lượt hướng dẫn và hai đề tài được đăng ký/duyệt gần đồng thời. | Không vượt hạn mức GV. | — |

## 17. Các chức năng cũ cần rà bổ sung

Nhóm này nằm trong hệ thống cũ, chưa được thiết kế lại toàn diện trong các đợt vừa rồi. Dùng để phát hiện lỗi trước khi chuyển MVC/template; không mặc định toàn bộ đã được bộ tự động bao phủ.

| Mã | Thao tác | Tiêu chí kiểm tra | Kết quả |
|---|---|---|---|
| CU01 | LD import CSV/XLSX hợp lệ cho SV và GV thử. | Tạo đủ tài khoản/hồ sơ, không trùng; không thể cấp quyền LD qua import. | — |
| CU02 | Import file sai cấu trúc hoặc có dòng trùng giữa file. | Báo lỗi; không để những dòng đầu được lưu còn phần sau lỗi. | — |
| CU03 | GV xem Sinh viên của tôi và xuất báo cáo của mình. | Dữ liệu đúng người, đúng hệ; không lẫn SV của GV khác. | — |
| CU04 | LD xem danh sách phân công chính thức. | Đối chiếu với đăng ký đã duyệt; không coi yêu cầu chờ/từ chối là phân công đã chốt. | — |
| CU05 | LD thao tác phân công chấm trên dữ liệu thử. | Lưu đúng đối tượng được chọn; tải lại vẫn đúng; trường hợp không hợp lệ cần ghi lại lỗi cụ thể. | — |
| CU06 | Xuất danh sách/báo cáo theo các bộ lọc đang có. | File mở được, tiếng Việt đúng, số dòng/nội dung khớp màn hình và phạm vi quyền. | — |
| CU07 | Sửa hồ sơ cá nhân rồi xem lại. | Chỉ cập nhật đúng tài khoản; tên/điện thoại/khoa có liên quan công khai phải đồng nhất nguồn CSDL. | — |
| CU08 | LD thử chế độ Giảng viên bằng tài khoản có hồ sơ GV; GV thường thử URL LD. | Chuyển chế độ không nâng quyền GV thành LD. Nếu LD thiếu hồ sơ GV không vào được, ghi rõ là giới hạn dữ liệu/luồng cũ cần xử lý, không ghi Đạt cho toàn bộ chế độ. | — |
| CU09 | Mở thông báo cá nhân, đánh dấu đã đọc và theo liên kết. | Đúng thông báo người đang đăng nhập; số chưa đọc và trang đích phù hợp. | — |

## 18. Giao diện và hoàn tất đợt thử

| Mã | Thao tác | Kết quả mong đợi | Kết quả |
|---|---|---|---|
| GD01 | Thử các màn hình chính trên máy tính và điện thoại khoảng 390px. | Đọc và thao tác được; bảng rộng có vùng cuộn phù hợp; nút không nằm ngoài vùng không thể tới. | — |
| GD02 | Thử tab, modal sửa, xác nhận/rút, tìm kiếm và chuyển trang. | Không màn hình trắng, lớp phủ kẹt, nút bị vô hiệu hóa mãi hoặc lỗi JavaScript. | — |
| GD03 | Refresh sau thao tác lưu, Back rồi mở lại dữ liệu. | Không tự gửi lại thay đổi ngoài ý muốn; dữ liệu hiện tại đúng trạng thái đã lưu. | — |
| GD04 | Thử trạng thái không có dữ liệu/không có kết quả/hồ sơ bị ẩn. | Có hướng dẫn phù hợp, không báo thành công giả hoặc lộ dữ liệu cũ. | — |
| GD05 | Đối chiếu tên menu và trạng thái giữa ba vai trò. | Phân biệt duyệt đề tài, duyệt yêu cầu SV và đăng ký trực tiếp; tránh hiểu nhầm chờ là đã nhận. | — |
| GD06 | Kết thúc: kiểm tra nhật ký, xử lý/xóa dữ liệu thử được phép và khôi phục cấu hình ban đầu. | Không để trường thật tạm đóng, sai hạn mức, thông báo thử hoặc tài khoản bị khóa ngoài ý muốn. Không xóa đăng ký thật để dọn ca thử. | — |

## 19. Đối chiếu CSDL chỉ đọc nếu biết dùng DBeaver

Chỉ kiểm tra dữ liệu mang tiền tố thử của bạn; không cần hiển thị cột mật khẩu hoặc hash.

Kiểm tra bộ đếm đề tài thử so với số người đã được nhận; `bo_dem_dung` phải bằng 1:

```sql
SELECT dt.ma_de_tai, dt.so_luong_da_dang_ky,
       COUNT(dk.id) AS so_da_duyet,
       (dt.so_luong_da_dang_ky = COUNT(dk.id)) AS bo_dem_dung
FROM de_tai dt
LEFT JOIN dang_ky_de_tai dk
       ON dk.de_tai_id = dt.id AND dk.trang_thai = 'da_duyet'
WHERE dt.ma_de_tai LIKE 'KT22_%'
GROUP BY dt.id, dt.ma_de_tai, dt.so_luong_da_dang_ky;
```

Tìm SV thử có hơn một yêu cầu chờ trong cùng hệ; bình thường truy vấn không trả dòng nào:

```sql
SELECT sv.ma_sinh_vien, dt.he_dao_tao, COUNT(*) AS so_yeu_cau_cho
FROM dang_ky_de_tai dk
JOIN sinh_vien sv ON sv.id = dk.sinh_vien_id
JOIN de_tai dt ON dt.id = dk.de_tai_id
WHERE sv.ma_sinh_vien LIKE 'KT22_%'
  AND dk.trang_thai = 'cho_duyet'
GROUP BY sv.id, sv.ma_sinh_vien, dt.he_dao_tao
HAVING COUNT(*) > 1;
```

Đối chiếu đăng ký của SV thử mà không đọc mật khẩu:

```sql
SELECT sv.ma_sinh_vien, dt.ma_de_tai, dt.he_dao_tao,
       dk.trang_thai, dk.co_che_dang_ky, dk.ly_do_tu_choi
FROM dang_ky_de_tai dk
JOIN sinh_vien sv ON sv.id = dk.sinh_vien_id
JOIN de_tai dt ON dt.id = dk.de_tai_id
WHERE sv.ma_sinh_vien LIKE 'KT22_%'
ORDER BY sv.ma_sinh_vien, dt.he_dao_tao, dk.id;
```

## 20. Cách báo lỗi và ghi nhận

Mỗi ca chưa đạt ghi một mục theo mẫu:

```text
Mã ca: CD11
Ngày/giờ:
Phiên bản/nhánh đang chạy:
CSDL đang dùng:
Vai trò và mã tài khoản thử (không ghi mật khẩu/hash):
Đề tài/thông báo thử liên quan:
Cấu hình cần biết (cơ chế, lịch, hạn mức):
Các bước đã làm:
Mong đợi:
Thực tế:
URL và nguyên văn thông báo lỗi:
Ảnh màn hình (che thông tin cá nhân nếu cần):
Có lặp lại được không:
```

Đạt nghĩa là đã thực hiện và quan sát đúng, không chỉ mở được trang. Chặn nghĩa là chưa đủ dữ liệu/quyền/công cụ để làm ca; Không áp dụng cần ghi lý do. Không nhập lại mật khẩu rõ vào CSDL chỉ để vượt kiểm thử đăng nhập; dùng chức năng cấp lại hoặc hash bcrypt đúng cách.

Tài liệu nghiệp vụ chi tiết: [Sinh viên](../sinhvien/README.md), [hai cơ chế đăng ký](../lanhdao/01_hai_co_che_dang_ky.md), [hỗ trợ mật khẩu](../sinhvien/04_ho_tro_quen_mat_khau.md), [giảng viên công khai](../landing_page/01_danh_sach_giang_vien_tu_csdl.md), [thông báo](../landing_page/02_he_thong_thong_bao.md). Bộ tự động bổ sung kiểm tra chính xác biên thời gian, CSRF, tranh chấp và dữ liệu lỗi; tự test giao diện không thay thế hoàn toàn các bộ đó.
