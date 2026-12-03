# Làm việc tập trung theo một hợp đồng

Vào Hợp đồng, chọn một hồ sơ. Mọi dữ liệu bên trong đều thuộc hợp đồng đang mở; biểu mẫu tự chọn đúng hợp đồng và danh sách hóa đơn liên quan.

## 1. Tổng quan

Theo dõi giá trị hợp đồng, tiền đã nhận/đã chi, còn thiếu hoặc thừa, tổng đã lập hóa đơn. Trạng thái công việc và trạng thái tiền tách biệt: có thể Đã hoàn thành nhưng Chưa đủ tiền. Ngày kết thúc thời hạn không tự đánh dấu công việc hoàn thành.

Ví dụ hồ sơ cung cấp máy tính cho Công ty B trị giá 125 triệu: đã nhận thanh toán hóa đơn 50 triệu và có khoản ngân hàng 10 triệu chưa phân bổ hóa đơn thì tổng đã nhận là 60 triệu, hợp đồng còn thiếu 65 triệu. Công nợ riêng của hóa đơn vẫn còn 75 triệu cho tới khi phân bổ khoản 10 triệu đó.

## 2. Hồ sơ đính kèm

Các nhóm: Hợp đồng & phụ lục, Biên bản bàn giao, Biên bản thanh lý, Hóa đơn VAT, Chứng từ thu/chi, Tài liệu khác. Chọn nhóm rồi tải một hoặc nhiều PDF/ảnh (10 MB/tệp). Có thể gắn file VAT với hóa đơn cụ thể trong hợp đồng. Tệp riêng tư được lưu trên R2, người có quyền xem tải được qua PHP.

Chứng từ đính kèm giao dịch ngân hàng có gắn hợp đồng cũng được hiển thị trong nhóm Chứng từ thu/chi của hồ sơ; không nhân đôi file trên R2. Tải tài liệu lên không tự tạo hóa đơn, ghi nhận tiền hoặc thay đổi trạng thái công việc.

## 3. Hóa đơn và thu/chi

- Thêm hóa đơn trực tiếp trong hợp đồng, nhập giá trị và hạn thanh toán.
- Khi có hóa đơn, ghi khoản thanh toán cho đúng hóa đơn. Đây là dữ liệu công nợ; chưa tự tác động số dư ngân hàng.
- Ghi giao dịch ngân hàng vào/ra, chọn tài khoản, nội dung và hợp đồng. Nếu đã có khoản thanh toán hóa đơn, chọn nó để liên kết: hệ thống yêu cầu khớp số tiền, ngày và chiều thu/chi. Mỗi khoản thanh toán chỉ liên kết một giao dịch.
- Nếu khách ứng trước khi chưa có hóa đơn, ghi giao dịch ngân hàng gắn hợp đồng và để trống thanh toán hóa đơn. Tiền này được tính vào tổng đã nhận của hợp đồng, nhưng chưa phân bổ giảm công nợ của một hóa đơn.
- Khi có hóa đơn và phân bổ khoản ứng trước, tạo khoản thanh toán hóa đơn rồi SỬA giao dịch ngân hàng cũ để liên kết khoản đó. Không tạo thêm giao dịch ngân hàng. Tổng tiền hợp đồng và số dư ngân hàng không đổi sau khi liên kết.
- Nếu thanh toán hóa đơn bằng tiền mặt, có thể chỉ ghi thanh toán hóa đơn. Phiên bản này chưa quản lý quỹ tiền mặt riêng; tổng số dư ngân hàng không bao gồm khoản đó.

Không có kết nối trực tiếp với ngân hàng: số dư là số theo sổ tự nhập. Cần đối chiếu sao kê để xác nhận số tiền thật.

## 4. Tài khoản ngân hàng & tổng quỹ

Vào Ngân hàng & quỹ, thêm tài khoản: tên gợi nhớ, ngân hàng, số tài khoản, chủ tài khoản, số dư đầu kỳ và ngày bắt đầu. Số dư đầu kỳ là số đầu ngày bắt đầu theo dõi; chỉ nhập giao dịch từ ngày đó trở đi. Không nhập các giao dịch đã nằm trong số dư đầu kỳ lần nữa.

Số dư hiện tại = số dư đầu kỳ + tiền vào − tiền ra + chuyển nội bộ nhận − chuyển nội bộ gửi. Tổng quỹ là tổng số dư các tài khoản ngân hàng đã khai báo, không gồm tiền mặt và khoản khách chưa trả. Có thể có số dư âm để phản ánh thấu chi hoặc sai lệch cần đối chiếu.

Chuyển nội bộ chọn hai tài khoản công ty khác nhau và nhập MỘT giao dịch. Phần mềm trừ nguồn và cộng đích, không đổi tổng quỹ. Chuyển nội bộ không gắn hợp đồng hoặc thanh toán hóa đơn, không tính vào tổng thu/chi bên ngoài.

Bộ lọc tài khoản/ngày/nội dung, số dư sau mỗi giao dịch và xuất CSV. Số dư sau giao dịch vẫn tính các phát sinh trước khoảng lọc; các giao dịch cùng ngày sắp theo thời điểm nhập. Có thể chọn Chứng từ để tải nhiều tệp lên R2.

## 5. Dòng thời gian dạng cây

Trong hợp đồng, chọn Dòng thời gian, Thêm cột mốc ngày/giờ. Nhập tên mốc, chọn ngày và giờ Việt Nam (UTC+7), trạng thái Dự kiến/Đã hoàn thành/Đã hủy và ghi chú. Ví dụ: giao máy 21/11 lúc 09:30, thanh lý 24/11 lúc 14:00, dự kiến nhận tiền 28/11 lúc 10:00.

Cây thời gian gom các mốc tự nhập cùng ngày ký, kế hoạch hoàn thành, hoàn thành thực tế, hóa đơn, thu/chi và thời điểm tải tài liệu. Dữ liệu cũ chỉ có ngày được ghi Chỉ có ngày, không giả định giờ. Cho phép xem mới nhất hoặc cũ nhất trước.

Đánh dấu một mốc Nhận tiền là Đã hoàn thành không tự ghi tiền vào sổ. Muốn ảnh hưởng công nợ/quỹ, phải nhập thanh toán/giao dịch. Mốc là lịch và ghi chú nghiệp vụ; không phải chứng từ kế toán hoặc lịch sử kiểm toán bất biến. Lịch sử chỉnh sửa vẫn nằm ở mục Nhật ký của quản trị viên.

## Nâng cấp bản cPanel cũ

1. Sao lưu MySQL và mã nguồn, giữ riêng app/config.php thật.
2. Tải các file mới lên, không ghi đè cấu hình bằng config.example.php. Thư mục public vẫn là Document Root.
3. Đăng nhập bằng quản trị viên, mở https://hopdong.20.com.vn/upgrade.php và bấm nâng cấp.
4. Trình nâng cấp bổ sung các bảng ngân hàng/mốc thời gian, cột nhóm tài liệu và liên kết hợp đồng; chạy lại được nếu từng bước bị gián đoạn. Không chạy file ALTER 003 thủ công nhiều lần. MySQL DDL không rollback toàn bộ nên cần sao lưu trước.
5. Xóa upgrade.php và purge cache CSS/JS. Kiểm tra một hợp đồng, một giao dịch ngân hàng và một mốc ngày giờ trước khi dùng thật.

Nếu cài mới, install.php đã tự thực hiện đầy đủ các bước tạo cấu trúc mới, không cần chạy upgrade.php riêng.

## Bổ sung: phân bổ nhiều hợp đồng và giờ giao dịch

Giao dịch ngân hàng có trường Giờ giao dịch; để trống với dữ liệu cũ nếu không biết giờ, không tự giả định 00:00. Sổ ngân hàng hiển thị dạng dòng thời gian, kèm số dư, đối tác, nội dung và chứng từ.

Trong biểu mẫu giao dịch, phần Phân bổ vào hợp đồng cho phép thêm nhiều dòng gồm hợp đồng, loại phân bổ (thanh toán hoặc chi phí thực hiện), số tiền. Tổng phân bổ không vượt số tiền thực tế; phần dư là tiền chưa phân bổ. Khi dùng phần này, bỏ chọn liên kết hợp đồng/thanh toán cũ. Chi phí thực hiện chỉ nhận giao dịch tiền ra và không giảm tiền khách còn nợ. Không nhập một khoản lần nữa ở Thanh toán hóa đơn nếu đã phân bổ khoản đó; các thanh toán cũ được giữ để tương thích, chưa tự động chuyển đổi/xóa.

Chạy lại upgrade.php bằng tài khoản admin để bổ sung cột phân bổ và giờ. Sau nâng cấp, thử trên bản sao dữ liệu trước khi nhập thật. Chưa kiểm thử kết nối MySQL/R2 thật hoặc trình duyệt cho phần phân bổ mới.

## Danh mục khách hàng

Mục Khách hàng lưu mã, tên doanh nghiệp/cá nhân, mã số thuế, người liên hệ, điện thoại, email, địa chỉ và ghi chú. Quản trị viên thêm/sửa; tài khoản chỉ xem được tra cứu. Chọn khách hàng đã lưu khi tạo/sửa hợp đồng, tên đối tác sẽ được điền tự động. Khách hàng có danh sách liên kết các hợp đồng của mình. Hồ sơ cũ không bị tự gán khách hàng dựa trên tên để tránh ghép nhầm: mở sửa và chọn khách hàng đúng. Sửa tên khách hàng không đổi tên đối tác đã lưu trong hợp đồng cũ; chọn lại khi cần cập nhật.

Nếu đã cài bản trước, sao lưu và chạy upgrade.php bằng admin để tạo bảng customers và liên kết hợp đồng. Giao diện mobile đưa Khách hàng vào menu Thêm; các số tiền, thẻ hồ sơ và khoảng cách đã thu gọn. Chưa kiểm thử tính năng khách hàng trên MySQL thật.

## Xem xét trước khi xóa và thùng rác

Chỉ quản trị viên được xóa. Nút Xóa cạnh Sửa mở bảng xem trước: tên hồ sơ, các hồ sơ liên quan và ảnh hưởng đến tiền. Hồ sơ còn liên kết bị chặn, không tự xóa dây chuyền. Với hồ sơ được phép, phải nhập XÓA rồi bấm Chuyển vào thùng rác. Nếu hồ sơ đã thay đổi sau lúc xem trước, máy chủ từ chối và yêu cầu xem lại.

Thùng rác ở Thiết lập & sao lưu cho phép khôi phục. Khôi phục có thể bị chặn nếu mã trùng hoặc hồ sơ cha đã bị xóa; khôi phục hồ sơ cha trước. Xóa giao dịch làm tính lại số dư/quỹ; xóa thanh toán làm tính lại công nợ. Chứng từ R2 vẫn giữ nguyên và vẫn chiếm dung lượng. Không có xóa vĩnh viễn trong giao diện.

Cần sao lưu và chạy upgrade.php để tạo bảng trash. Chưa kiểm thử thao tác xóa/khôi phục trên MySQL thật. Sau khôi phục dữ liệu tài chính, cần đối chiếu liên kết, số dư và công nợ, đặc biệt nếu hồ sơ liên quan đã được sửa trong thời gian ở thùng rác.
