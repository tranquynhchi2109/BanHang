# BanHang — một file SQL duy nhất

Import [banhang.sql](../banhang.sql) vào database đã chọn trong phpMyAdmin. Không cần import snapshot cũ hoặc file seed riêng.

- Database local mới rỗng tên `web_mysqli` hoặc `web_mysqli_demo`: tự tạo 25 bảng và nạp 80 SKU tham chiếu, 240 đơn giả lập, 480 dòng chi tiết, 20 khách mẫu không đăng nhập được.
- Database đã có sản phẩm, khách, đơn hoặc admin: mặc định chỉ nâng cấp schema; không tự nạp đơn giả.
- Database tên khác: mặc định chỉ nâng cấp schema.
- Sao lưu dữ liệu trước khi import. Không xóa database hoặc ghi đè giá, tồn kho, đơn đã lưu, cấu hình ngân hàng.
- Chỉ khi chủ động nạp demo vào database học tập riêng: bỏ dấu chú thích ở dòng `-- SET @bh_seed_demo = 1;` đầu banhang.sql, import rồi giữ bản gốc không chỉnh trong Git. Hoặc CLI cùng phiên: `mysql -u root -D web_mysqli_demo -e "SET @bh_seed_demo=1; SOURCE banhang.sql"`. Để bắt buộc schema-only, đặt biến này thành 0.
- Các đơn BHDEMO và trạng thái PAID là giả lập, không có tiền thật. Không dùng dữ liệu demo trên cửa hàng thật. Không chứa mật khẩu admin, thông tin ngân hàng thật hoặc API token.
- Tài khoản quản trị hợp lệ và cấu hình .env cần chuẩn bị riêng. Tải ảnh mở rộng và font nếu thiếu bằng `php deploy/catalog-download.php` và `php deploy/font-download.php`.
- Railway tiếp tục dùng bộ khởi tạo an toàn riêng, không tự nhập các đơn giả lập.

Kiểm tra sau import: bảng `tbl_chat_rate`, `tbl_chat_usage`, `tbl_support_requests`, `tbl_support_messages` phải tồn tại. Kiểm thử GitHub Actions xác minh cả cài mới, nâng cấp, nạp lại không trùng và tương thích MySQL/MariaDB.
