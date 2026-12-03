# Kết quả kiểm tra bản PHP/cPanel cập nhật

- PHP CLI chính thức 8.4.28: kiểm tra cú pháp toàn bộ mã PHP.
- 40 kiểm tra PHP đạt: VNĐ, ngày giờ, hợp đồng, ngân hàng, liên kết thanh toán, phân quyền, chữ ký R2 và hash mật khẩu.
- 5 nhóm kiểm thử JavaScript đạt: số dư từng tài khoản, chuyển nội bộ, số dư trước khoảng lọc, ngày đầu kỳ, tránh trùng tiền hợp đồng và ngày giờ timeline.
- JavaScript đã kiểm tra cú pháp.
- Giao diện đã mở với dữ liệu minh họa: hợp đồng máy tính Công ty B 125 triệu, đã nhận 60 triệu, còn thiếu 65 triệu; trạng thái công việc đã hoàn thành độc lập với công nợ. Tổng hai tài khoản ngân hàng 198 triệu.
- Đã mở cây thời gian, thử điền 28/11/2026 lúc 10:30 trong bộ chọn ngày/giờ, kiểm tra bố cục mobile 390 px không tràn ngang.

Chưa kiểm thử tích hợp với MySQL và bucket R2 thật vì chưa có thông tin kết nối hosting. Bản preview dùng máy chủ dữ liệu minh họa và chặn ghi; không thay thế kiểm tra PHP/MySQL/R2 trên hosting. Không có khóa thật hoặc dữ liệu doanh nghiệp thật trong gói.

Trước khi dùng thật, làm checklist trong CAI-DAT.md và quy trình nâng cấp trong SU-DUNG.md, kiểm tra thêm: khoản ứng trước, liên kết lại giao dịch, chuyển nội bộ, tải chứng từ ngân hàng và thêm/sửa cột mốc.
