# Rà soát bảo mật và lỗi phản hồi

## Lỗi đã xác định và sửa

Máy chủ preview Node chỉ phục vụ dữ liệu minh họa. Các endpoint delete.php/trash.php không chạy PHP nên trước đây trả chuỗi Not found; giao diện gọi response.json() trực tiếp dẫn đến Unexpected token N. Đã bổ sung bộ đọc phản hồi dùng chung, thông báo 404/413/500 rõ ràng, không hiển thị nguyên nội dung HTML/error log. Demo chủ động chặn thao tác xóa/thùng rác và có phản hồi JSON cho chức năng PHP không hỗ trợ.

Khôi phục dữ liệu tài chính trước đây có thể đưa bản ghi trở lại sau khi các hồ sơ khác đã sửa. Đã thêm dấu vân tay trạng thái các bảng tài chính sau khi xóa và từ chối khôi phục tự động nếu trạng thái đó thay đổi. Trường hợp này cần đối soát kỹ thuật. Không có xóa vĩnh viễn; tệp R2 vẫn giữ để khôi phục.

## Kiểm soát đã rà soát ở mã nguồn

- Đăng nhập dùng password_hash/password_verify, session HttpOnly/Secure/SameSite Strict, đổi session ID lúc đăng nhập, giới hạn thử sai theo IP, thời hạn phiên.
- API ghi kiểm tra admin ở máy chủ và CSRF; Origin phải khớp khi trình duyệt gửi Origin. Tài khoản chỉ xem không được ghi/xóa/khôi phục.
- PDO prepared statements cho dữ liệu đầu vào; tên bảng động qua whitelist. Ghi dữ liệu tài chính dùng transaction và khóa app_state.
- Văn bản đưa vào HTML được escape; CSP hạn chế script, chống nhúng iframe, nosniff và no-store cho phản hồi PHP.
- Upload kiểm tra dung lượng và MIME tại máy chủ; chỉ PDF/ảnh; bucket riêng tư; PHP ký S3 SigV4; khóa R2 nằm ngoài Document Root. Tải tệp dạng attachment.
- Xóa kiểm tra liên kết và fingerprint lại trong transaction trước khi thực hiện. Khôi phục giữ ID, khóa ngoại và unique constraint; chặn tài chính khi dữ liệu thay đổi.

## Kiểm thử đã chạy

Cú pháp toàn bộ PHP và JavaScript; 40 kiểm tra PHP và 9 nhóm JavaScript đạt. Có kiểm tra riêng phản hồi Not found, phản hồi HTML lỗi và JSON 403. Chưa chạy pentest, chưa kiểm tra SQL/transaction/restore trên MySQL thật và chưa kiểm tra upload/download trên R2 thật. Không thể kết luận hệ thống đã được chứng nhận an toàn hoặc không còn lỗ hổng.

## Điều kiện trước khi dùng dữ liệu thật

Sao lưu, upload đầy đủ bản mới, giữ config.php riêng, chạy upgrade.php bằng admin rồi xóa installer/upgrader. Document Root phải là public; bật HTTPS; không cache API. Kiểm tra từng vai trò, gọi API ghi bằng viewer, thử token CSRF sai, xác nhận tải tài liệu chưa đăng nhập bị từ chối, kiểm tra quyền và backup hosting. PDF/ảnh chưa được quét malware tự động; không mở tệp từ nguồn không tin cậy. Cơ chế thanh toán cũ và phân bổ mới vẫn cần đối soát để tránh nhập trùng. Chưa tự thu hồi mọi phiên khác khi đổi mật khẩu.

Nếu lỗi xảy ra trên domain thật thay vì localhost, cần URL endpoint, HTTP status và log PHP đã che bí mật để xác định thiếu file, sai Document Root, phiên đăng nhập hoặc cấu hình máy chủ; không gửi mật khẩu/khóa R2 vào chat.
