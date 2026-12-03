# TN20 — PHP 8.4 + MySQL trên cPanel + Cloudflare R2

Phiên bản mới thay thế Worker/D1 bằng PHP và MySQL. Không cần Node.js, Composer hoặc Cloudflare Access trên hosting. Bản đang triển khai tại hopdong.20.com.vn; repository không chứa mật khẩu database hoặc khóa R2 thật. Email đã cố định khi cài đặt: `info@nghi.org` quản trị; `1@nghi.org` và `2@nghi.org` chỉ xem.

## Yêu cầu hosting

- PHP 8.4 bản 64 bit; PDO, pdo_mysql, curl, fileinfo, mbstring, session.
- MySQL 8 hoặc MariaDB 10.6+, InnoDB, utf8mb4. User DB có quyền tạo bảng và đọc/ghi trên riêng database TN20.
- Apache/LiteSpeed có hỗ trợ `.htaccess`. Ứng dụng gọi trực tiếp api.php nên không bắt buộc rewrite cho API.
- HTTPS hợp lệ (cPanel AutoSSL). Bật Force HTTPS Redirect; nếu dùng proxy Cloudflare, chọn SSL Full (strict), không dùng Flexible.
- `upload_max_filesize = 12M`, `post_max_size = 16M`, `memory_limit = 128M` trở lên, `max_execution_time = 120`. Cho phép PHP kết nối HTTPS ra ngoài tới R2.
- Không cache HTML/PHP/API trong LiteSpeed Cache, cPanel cache hoặc Cloudflare Cache Everything. Tệp CSS/JS có thể cache, nhưng cần purge khi cập nhật.

## 1. Đưa mã nguồn lên hosting

Trong File Manager giải nén thư mục `tn20-cpanel` vào thư mục riêng của tài khoản, ví dụ:

```text
/home/TAIKHOAN/tn20-cpanel/
  app/           cấu hình và mã máy chủ, không công khai
  database/      cấu trúc bảng, không công khai
  tests/         bộ kiểm thử, không công khai
  public/        thư mục duy nhất được phép phục vụ web
```

Trong cPanel > Domains, đặt Document Root cho `hopdong.20.com.vn` tới `/home/TAIKHOAN/tn20-cpanel/public`. Chỉ thư mục public được mở qua web. Không trỏ domain vào thư mục gốc gói tải về; `.htaccess` ở thư mục gốc chủ động từ chối truy cập để tránh lộ cấu hình. Nếu hosting không cho document root ngoài public_html, nhờ đơn vị hosting cấu hình; không di chuyển app/config.php vào thư mục công khai. File PHP thường 0644, thư mục 0755; config.php nên 0600 nếu PHP cùng user. Không dùng 0777.

## 2. Tạo MySQL

Trong MySQL Database Wizard, tạo database và user riêng, gán quyền cho user trên database đó. Ghi nhận hostname (thường localhost), tên database đầy đủ gồm tiền tố cPanel, username và password.

Sao chép `app/config.example.php` thành `app/config.php`, sửa trực tiếp bằng File Manager:

- `app_url`: `https://hopdong.20.com.vn`, không có dấu `/` cuối. Bản này triển khai ở gốc domain, chưa hỗ trợ cài vào đường dẫn con.
- `db`: hostname, port, name, user, password thật.
- `setup_token`: chuỗi ngẫu nhiên tối thiểu 32 ký tự, dùng một lần. Có thể tạo bằng trình quản lý mật khẩu hoặc cPanel Terminal: `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`.
- `r2`: thông tin bước dưới.
- `max_storage_bytes`: mặc định 8.000.000.000 byte cho riêng ứng dụng.

Không gửi mật khẩu database, mật khẩu tài khoản hay khóa R2 vào chat. Không đưa config.php lên Git.

## 3. Tạo kho tài liệu R2

Trong Cloudflare R2:

1. Tạo bucket riêng `tn20-files`, chọn Standard. Tắt Public Development URL và không gắn tên miền public vào bucket.
2. Tạo R2 API token có quyền Object Read & Write chỉ trên bucket này, không cấp quyền toàn tài khoản. Lưu Access Key ID và Secret Access Key vào config.php.
3. Điền Account ID 32 ký tự hex. Endpoint do ứng dụng tạo: `https://ACCOUNT_ID.r2.cloudflarestorage.com`, vùng `auto`.
4. Không cần CORS cho browser vì PHP chuyển tiếp tải lên/tải xuống. Khóa R2 không gửi xuống JavaScript. Không dùng token Workers API thay cho cặp khóa S3 R2.

R2 Standard có hạn mức miễn phí hiện hành; vượt hạn mức vẫn có thể tính phí. Hosting cPanel và gia hạn tên miền là chi phí riêng. Giới hạn 8 GB của ứng dụng không kiểm soát các dịch vụ/bucket khác trong tài khoản, cũng không giới hạn phí theo số thao tác R2.

## 4. Khởi tạo

Vào `https://hopdong.20.com.vn/install.php` trên HTTPS. Nhập setup_token đã cấu hình và đặt ba mật khẩu khác nhau, mỗi mật khẩu 12–72 byte. Trình cài đặt tạo bảng và tài khoản; không tạo dữ liệu hợp đồng minh họa.

Sau khi thành công:

- Xóa `public/install.php` khỏi hosting và xóa giá trị setup_token. Database cũng tự khóa trình cài đặt sau lần đầu.
- Đăng nhập `/login.php` bằng từng tài khoản để kiểm tra vai trò.
- Nếu cài đặt thất bại, đọc log PHP trong cPanel; không bật display_errors trên môi trường thật. Không cài đè vào database có tài khoản/dữ liệu.

## 5. Kiểm tra trước khi sử dụng

1. Chưa đăng nhập: `/` chuyển tới login, `/api.php?path=data` trả 401.
2. Đăng nhập quản trị: tạo hợp đồng 100 triệu, hóa đơn 100 triệu, hai lần thu 40 và 65 triệu. Số dư hóa đơn phải là -5 triệu, thể hiện thừa 5 triệu.
3. Thử hợp đồng phải trả và khoản chi riêng. Không bù trừ tự động giữa khách hàng hoặc hóa đơn.
4. Tải PDF thật và ảnh lên, tải lại so sánh. File giả mạo loại bị từ chối dựa trên MIME được máy chủ nhận diện, không chỉ dựa vào tên file.
5. Hai tài khoản chỉ xem không có nút chỉnh sửa, API ghi cũng trả 403. Có thể xem và tải tài liệu. Chỉ quản trị viên được xuất JSON toàn bộ/nhật ký.
6. Kiểm tra `/app/config.php`, `/database/schema.sql` và `/index.html` không được phục vụ; không có khóa R2 trong DevTools/network/HTML.
7. Thử thao tác trên điện thoại. Bản này có bottom navigation, thẻ dữ liệu có nhãn và biểu mẫu toàn màn hình.

## Vận hành và sao lưu

- Mỗi giao dịch ghi được kiểm tra CSRF, vai trò và lưu nhật ký. Query dùng PDO prepared statements. Đăng nhập giới hạn 10 lần sai/IP/15 phút. Phiên hết hạn sau 30 phút không hoạt động, tối đa 8 giờ. Đổi mật khẩu trong Thiết lập. Đổi mật khẩu chưa tự thu hồi tất cả phiên trên thiết bị khác.
- Không có chức năng gửi mail hoặc quên mật khẩu tự động. Khi quên mật khẩu, quản trị hosting đặt hash mới bằng quy trình kỹ thuật; không có mật khẩu mặc định hoặc cửa hậu khôi phục.
- Bật cPanel Backup/JetBackup cho MySQL và mã nguồn, tải bản MySQL ra ngoài hosting định kỳ. Sao lưu bucket bằng công cụ S3 như rclone, giữ nguyên key UUID/ID của object. Cần MySQL và toàn bộ R2 cùng thời điểm để khôi phục đủ hồ sơ.
- Nút xuất JSON trong ứng dụng chỉ chứa số liệu và danh mục tệp, KHÔNG chứa PDF/ảnh hoặc mật khẩu. Chưa có nút khôi phục tự động.
- Tệp tối đa 10 MB. PHP kiểm tra MIME, đặt trước dung lượng trong transaction MySQL, rồi tải R2. Nếu tiến trình bị dừng, tệp có thể ở `pending`; người kỹ thuật cần đối chiếu R2 trước khi dọn. Khi sửa/quản lý ngoài ứng dụng, cập nhật bộ đếm app_state.storage_used theo tổng files.size cộng bank_files.size và đối chiếu R2; không sửa trực tiếp số này để vượt giới hạn.
- Tải tài liệu qua PHP nên dùng băng thông hosting và bộ nhớ/tệp tạm của máy chủ; R2 không làm toàn bộ ứng dụng miễn phí. Không bật public bucket để bỏ qua quyền truy cập.
- Giao diện hiện tải toàn bộ dữ liệu, phù hợp vài hợp đồng mỗi tháng. Khi số liệu tăng lớn, bổ sung phân trang và lọc phía máy chủ.

## Phạm vi

Đã có hợp đồng mua bán, hóa đơn, từng lần thu/chi, công nợ thiếu/thừa, mốc ngày, tài liệu, bộ lọc, quyền và nhật ký. Tổng tiền nhập là giá trị sau thuế, số nguyên VNĐ. Không phát hành hóa đơn điện tử; chưa có import Excel, hoàn tiền, xóa hồ sơ, email nhắc hạn hoặc mô-đun nhân sự. Không tích hợp chuyển tiền ngân hàng.

Nếu trước đó đã nhập dữ liệu vào bản Workers/D1, cần chuyển đổi ID và dữ liệu bằng quy trình migration riêng; không nhập SQL SQLite/D1 thẳng vào MySQL. Hiện chưa ghi nhận dữ liệu thật đã nhập ở bản cũ.

## Kiểm thử

```sh
find app public tests -name '*.php' -exec php -l {} \;
php tests/domain.php
```

Chạy thêm `node --test tests/ledger.test.mjs` trên máy phát triển để kiểm tra tổng quỹ, chuyển nội bộ, số dư trước khoảng lọc và tránh tính trùng tiền hợp đồng. Node.js chỉ phục vụ kiểm thử, không cần cài trên hosting. Bộ test nghiệp vụ và chữ ký R2 không kết nối dịch vụ thật. Cần hoàn thành mục kiểm tra MySQL/R2 trên hosting trước khi đưa vào sử dụng.

Tài liệu tham khảo: [Cloudflare R2 S3 API](https://developers.cloudflare.com/r2/api/s3/api/), [PHP password_hash](https://www.php.net/manual/en/function.password-hash.php).


## Hồ sơ hợp đồng, sổ ngân hàng và cây thời gian

Đã bổ sung tài khoản ngân hàng, giao dịch thu/chi độc lập, chuyển nội bộ, chứng từ R2, nhóm tài liệu trong hợp đồng và mốc ngày/giờ. Xem SU-DUNG.md để sử dụng và nâng cấp bản cũ qua upgrade.php. Cài mới qua install.php tự tạo đầy đủ bảng và cột. Số dư ngân hàng theo sổ nhập tay, chưa kết nối API ngân hàng.
