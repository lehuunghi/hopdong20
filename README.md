# TN20 — Quản lý hợp đồng, hóa đơn và dòng tiền

Ứng dụng PHP 8.4 + MySQL dành cho **CÔNG TY TNHH TN20**. Hồ sơ hợp đồng là trung tâm: hợp đồng, hóa đơn, khách hàng, các khoản phải thu/phải trả, giao dịch ngân hàng, chứng từ và mốc công việc được nối với nhau theo từng hồ sơ.

## Có gì trong ứng dụng

- **Hợp đồng và dự án:** giá trị, đối tác, tình trạng công việc, ngày bắt đầu/kết thúc và số tiền còn thiếu hoặc thừa.
- **Hóa đơn và thanh toán:** nhiều hóa đơn, hạn thanh toán, từng khoản thu/chi và công nợ theo hóa đơn.
- **Ngân hàng:** tài khoản, số dư đầu kỳ, giao dịch thu/chi, chuyển nội bộ, phân bổ vào một hoặc nhiều hợp đồng, chứng từ và xuất CSV.
- **Dòng thời gian:** mốc ngày/giờ tự chọn, ghi chú, trạng thái; tổng hợp cùng hóa đơn, thanh toán và tài liệu.
- **Khách hàng:** thông tin liên hệ và danh sách hợp đồng liên quan.
- **Tài liệu:** PDF và ảnh riêng tư lưu ở Cloudflare R2, tải qua máy chủ sau khi kiểm tra quyền.
- **Tài khoản:** một quản trị viên có quyền chỉnh sửa; hai tài khoản chỉ xem. Email khởi tạo mặc định là `info@nghi.org`, `1@nghi.org`, `2@nghi.org`; mật khẩu do người cài đặt tự đặt.

Giao diện hỗ trợ điện thoại. Số tiền dùng VNĐ. Ứng dụng không phát hành hóa đơn điện tử, không kết nối trực tiếp với ngân hàng và không tự gửi email nhắc hạn.

## Yêu cầu

- Hosting cPanel chạy PHP 8.4 (cần PDO MySQL, cURL, Fileinfo, mbstring, session) và MySQL 8 hoặc MariaDB 10.6+.
- HTTPS hoạt động, Apache/LiteSpeed hỗ trợ `.htaccess`; PHP được phép kết nối HTTPS ra Cloudflare R2.
- Cloudflare R2 bucket riêng tư nếu cần tải/lưu PDF và ảnh. Có thể cài trước, rồi bổ sung khóa R2 sau; chức năng đính kèm tệp sẽ cần R2.

## Cài mới trên cPanel

Hướng dẫn chi tiết: [CAI-DAT.md](CAI-DAT.md). Tóm tắt:

1. Tải mã nguồn từ GitHub hoặc gói phát hành. Đưa các thư mục `app/`, `database/`, `tests/` và các tệp gốc vào thư mục riêng của tài khoản cPanel, ví dụ `/home/TAIKHOAN/tn20-cpanel/`.
2. Trong cPanel **Domains**, đặt Document Root của domain tới `.../tn20-cpanel/public`. Chỉ `public/` được phục vụ qua web; không đặt cấu hình hay database dưới thư mục công khai.
3. Tạo database MySQL và user riêng, cấp quyền user trên database đó. Sao chép `app/config.example.php` thành `app/config.php`; điền URL thật, hostname/database/user/mật khẩu MySQL, setup token ngẫu nhiên từ 32 ký tự và thông tin R2 nếu đã có.
4. Mở `https://TEN-MIEN-CUA-BAN/install.php`, nhập setup token và đặt ba mật khẩu **khác nhau**, mỗi mật khẩu từ 12 đến 72 byte.
5. Khi cài thành công, xóa `public/install.php` khỏi hosting và xóa setup token khỏi `app/config.php`. Đăng nhập bằng cả ba vai trò để kiểm tra quyền.
6. Cấu hình R2 theo mục dưới đây trước khi tải tài liệu thật.

**Nếu cài trên domain TN20 đang dùng:** URL ứng dụng là `https://hopdong.20.com.vn`. Thay domain này bằng domain của bạn khi triển khai bản khác. Không dùng URL cài đặt mẫu `20.ap.vn` trong hướng dẫn cũ.

## Cấu hình Cloudflare R2

1. Tạo bucket riêng, ví dụ `tn20-files`, và để bucket ở chế độ riêng tư. Không bật Public Development URL.
2. Tạo R2 API token giới hạn quyền đọc/ghi đối tượng trong đúng bucket đó.
3. Ghi `account_id`, `bucket`, `access_key_id`, `secret_access_key` vào `app/config.php` trên hosting.
4. Không gửi khóa R2 qua chat, không đưa `config.php` lên GitHub và không đặt khóa trong mã JavaScript.

R2 miễn phí trong giới hạn gói hiện hành; vượt hạn mức có thể phát sinh phí. Hosting cPanel và tên miền là dịch vụ riêng. Xem [CAI-DAT.md](CAI-DAT.md) để biết các giới hạn và cách kiểm tra kết nối.

## Sử dụng hằng ngày

Hướng dẫn chi tiết: [SU-DUNG.md](SU-DUNG.md).

- Tạo khách hàng, sau đó tạo hợp đồng và chọn khách hàng tương ứng.
- Mở hồ sơ hợp đồng để thêm hóa đơn, chứng từ, thanh toán và mốc thời gian.
- Ghi khoản tiền thực nhận/thực chi trong **Ngân hàng & quỹ**. Nếu khoản đó đã có trong sổ ngân hàng, liên kết/phân bổ nó với hợp đồng hoặc hóa đơn; không ghi trùng thành một giao dịch mới.
- Số dư ngân hàng được tính từ số dư đầu kỳ và giao dịch nhập tay. Hãy đối chiếu sao kê; phần mềm không truy cập tài khoản ngân hàng.
- Trạng thái công việc và công nợ là hai thông tin riêng. Đánh dấu hoàn thành không tự thu tiền hay tất toán hóa đơn.
- Quản trị viên có thể xuất JSON dữ liệu và xem nhật ký. PDF/ảnh phải sao lưu riêng từ R2.

## Nâng cấp ứng dụng đã cài

1. Sao lưu MySQL, mã nguồn và bucket R2; giữ riêng `app/config.php`.
2. Tải mã nguồn mới lên, không ghi đè `app/config.php` bằng file mẫu. Giữ Document Root trỏ tới `public/`.
3. Đăng nhập tài khoản quản trị và mở `https://TEN-MIEN-CUA-BAN/upgrade.php` để chạy nâng cấp cơ sở dữ liệu khi hướng dẫn phiên bản yêu cầu.
4. Xóa `public/upgrade.php` sau khi hoàn tất, xóa cache CSS/JS nếu cần và kiểm tra một hợp đồng, giao dịch và tài liệu.

Xem [SU-DUNG.md — Nâng cấp bản cPanel cũ](SU-DUNG.md#nang-cap-ban-cpanel-cu) và sao lưu trước mọi thay đổi cấu trúc.

## Bảo mật và dữ liệu

- Không commit hoặc tải lên `app/config.php`, file `.env`, bản sao database, hợp đồng thật, ảnh chứng từ hoặc bản ZIP chứa dữ liệu nhạy cảm.
- Mẫu cấu hình an toàn nằm ở `app/config.example.php`. File `.gitignore` bỏ qua cấu hình cục bộ, file môi trường, thư mục upload/storage và ZIP.
- Chỉ admin được sửa/xóa/khôi phục; người xem chỉ tra cứu và tải tài liệu. Không dùng chung mật khẩu.
- Bật HTTPS; không bật cache nội dung HTML/API; không để `app/` hoặc `database/` trong Document Root.
- Sao lưu MySQL và R2 độc lập, định kỳ, đồng thời giữ bản sao ngoài hosting. JSON xuất trong ứng dụng không chứa PDF/ảnh và chưa có chức năng khôi phục tự động.

Xem thêm: [Rà soát bảo mật](BAO-MAT.md) · [Kiểm thử](KIEM-THU.md).

## Thư mục chính

```text
app/       cấu hình mẫu và mã PHP phía máy chủ
public/    Document Root: trang đăng nhập, ứng dụng và tài nguyên tĩnh
database/  schema MySQL và các bước nâng cấp
tests/     kiểm thử PHP và JavaScript
```

## Kiểm tra trên máy phát triển

```sh
find app public tests -name '*.php' -exec php -l {} \;
php tests/domain.php
node --test tests/ledger.test.mjs
```

Node.js chỉ dùng cho kiểm thử; không cần cài trên cPanel. Các kiểm thử tự động không thay thế việc xác minh kết nối MySQL/R2 trên hosting thật.
