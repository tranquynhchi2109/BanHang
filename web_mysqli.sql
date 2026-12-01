-- Sanitized catalog snapshot for a NEW empty database only. For upgrades use banhang.sql.
-- No credentials, customers, payments, bank accounts or historic orders.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE `tbl_admin` (
  `id_admin` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `admin_status` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_cart` (
  `id_cart` int(11) NOT NULL,
  `id_khachhang` int(11) NOT NULL,
  `code_cart` varchar(20) NOT NULL,
  `cart_status` int(11) NOT NULL DEFAULT 1,
  `cart_date` datetime NOT NULL DEFAULT current_timestamp(),
  `cart_payment` varchar(50) NOT NULL DEFAULT 'COD',
  `tongtien` double NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_cart_details` (
  `id_cart_details` int(11) NOT NULL,
  `code_cart` varchar(20) NOT NULL,
  `id_sanpham` int(11) NOT NULL,
  `soluongmua` int(11) NOT NULL,
  `dungluong` varchar(50) DEFAULT '128GB'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_dangky` (
  `id_dangky` int(11) NOT NULL,
  `tenkhachhang` varchar(200) NOT NULL,
  `email` varchar(100) NOT NULL,
  `diachi` varchar(200) NOT NULL,
  `matkhau` varchar(100) NOT NULL,
  `dienthoai` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_danhmuc` (
  `id_danhmuc` int(11) NOT NULL,
  `tendanhmuc` varchar(100) NOT NULL,
  `thutu` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_danhmuc` (`id_danhmuc`, `tendanhmuc`, `thutu`) VALUES
(1, 'Điện thoại', 1),
(2, 'Laptop', 2),
(3, 'Tai nghe & Loa', 3),
(4, 'Phụ kiện điện tử', 4),
(33, 'Đồng hồ', 1000);

CREATE TABLE `tbl_danhmucbaiviet` (
  `id_baiviet` int(11) NOT NULL,
  `tendanhmuc_baiviet` varchar(255) NOT NULL,
  `thutu` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_danhmucbaiviet` (`id_baiviet`, `tendanhmuc_baiviet`, `thutu`) VALUES
(1, 'Tin công nghệ', 1),
(2, 'Đánh giá sản phẩm', 2),
(3, 'Khuyến mãi', 3);

CREATE TABLE `tbl_email_outbox` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `recipient_email` varchar(160) NOT NULL,
  `event_type` varchar(40) NOT NULL,
  `dedup_key` varchar(120) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `body_html` mediumtext NOT NULL,
  `body_text` text NOT NULL,
  `status` enum('PENDING','PROCESSING','SENT','FAILED','SKIPPED') NOT NULL DEFAULT 'PENDING',
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `last_error` varchar(500) NOT NULL DEFAULT '',
  `claimed_at` datetime DEFAULT NULL,
  `claim_token` varchar(40) DEFAULT NULL,
  `next_retry_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sent_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_inventory_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `movement_type` enum('INITIAL','ADJUSTMENT','ORDER_DEDUCT','ORDER_CANCEL_RESTORE') NOT NULL,
  `delta` int(11) NOT NULL,
  `stock_before` int(11) NOT NULL,
  `stock_after` int(11) NOT NULL,
  `reason` varchar(300) NOT NULL DEFAULT '',
  `actor_type` enum('CUSTOMER','ADMIN','SYSTEM') NOT NULL DEFAULT 'ADMIN',
  `actor_id` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_lienhe` (
  `id` int(11) NOT NULL,
  `thongtinlienhe` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_login_attempts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key_hash` char(64) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notification_type` varchar(40) NOT NULL,
  `dedup_key` varchar(120) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `message` varchar(600) NOT NULL,
  `link_url` varchar(255) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_code` varchar(24) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_name` varchar(160) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `delivery_address` varchar(500) NOT NULL,
  `note` varchar(500) NOT NULL DEFAULT '',
  `total_amount` bigint(20) UNSIGNED NOT NULL,
  `payment_method` enum('COD','BANK') NOT NULL DEFAULT 'COD',
  `payment_status` enum('UNPAID','PAID') NOT NULL DEFAULT 'UNPAID',
  `order_status` enum('PENDING','CONFIRMED','PREPARING','SHIPPING','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_review_status` enum('NONE','REPORTED','REJECTED','VERIFIED') NOT NULL DEFAULT 'NONE',
  `payment_reported_at` datetime DEFAULT NULL,
  `customer_transfer_note` varchar(200) DEFAULT NULL,
  `bank_reference` varchar(120) DEFAULT NULL,
  `payment_verified_at` datetime DEFAULT NULL,
  `payment_verified_by` int(11) DEFAULT NULL,
  `admin_note` varchar(500) NOT NULL DEFAULT '',
  `customer_note` varchar(500) NOT NULL DEFAULT '',
  `shipping_carrier` varchar(100) NOT NULL DEFAULT '',
  `tracking_code` varchar(100) NOT NULL DEFAULT '',
  `shipped_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(300) NOT NULL DEFAULT '',
  `cod_paid_at` datetime DEFAULT NULL,
  `cod_verified_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_order_cancel_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `reason` varchar(300) NOT NULL,
  `status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `admin_note` varchar(300) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(250) NOT NULL,
  `variant_label` varchar(20) NOT NULL DEFAULT 'BASE',
  `unit_price` bigint(20) UNSIGNED NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_order_payment_details` (
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `bank_id` varchar(20) NOT NULL,
  `bank_account` varchar(30) NOT NULL,
  `bank_account_name` varchar(160) NOT NULL DEFAULT '',
  `expected_amount` bigint(20) UNSIGNED NOT NULL,
  `transfer_content` varchar(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_order_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `actor_type` enum('CUSTOMER','ADMIN','SYSTEM') NOT NULL DEFAULT 'ADMIN',
  `actor_id` int(11) NOT NULL DEFAULT 0,
  `note` varchar(500) NOT NULL DEFAULT '',
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_payment_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `event_type` enum('CUSTOMER_REPORTED','ADMIN_CONFIRMED','ADMIN_REJECTED','ADMIN_EXPIRED','ADMIN_COD_PAID') NOT NULL,
  `actor_type` enum('CUSTOMER','ADMIN') NOT NULL,
  `actor_id` int(11) NOT NULL,
  `detail` varchar(500) NOT NULL DEFAULT '',
  `reference_code` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_product_variants` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` int(11) NOT NULL,
  `variant_code` varchar(20) NOT NULL,
  `price` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_product_variants` (`id`, `product_id`, `variant_code`, `price`, `is_active`) VALUES
(1, 1, '128GB', 29990000, 1),
(2, 2, '128GB', 27500000, 1),
(4, 1, '256GB', 31990000, 1),
(5, 1, '512GB', 34990000, 1),
(6, 1, '1TB', 39990000, 1),
(7, 2, '256GB', 29500000, 1),
(8, 2, '512GB', 32500000, 1),
(9, 2, '1TB', 37500000, 1),
(68, 52, '128GB', 16990000, 1),
(69, 52, '256GB', 18990000, 1),
(70, 52, '512GB', 21990000, 1),
(71, 52, '1TB', 26990000, 1),
(72, 53, '128GB', 20990000, 1),
(73, 53, '256GB', 22990000, 1),
(74, 53, '512GB', 25990000, 1),
(75, 53, '1TB', 30990000, 1),
(76, 54, '128GB', 18990000, 1),
(77, 54, '256GB', 20990000, 1),
(78, 54, '512GB', 23990000, 1),
(79, 54, '1TB', 28990000, 1),
(80, 55, '128GB', 22990000, 1),
(81, 55, '256GB', 24990000, 1),
(82, 55, '512GB', 27990000, 1),
(83, 55, '1TB', 32990000, 1),
(84, 56, '128GB', 11990000, 1),
(85, 56, '256GB', 13990000, 1),
(86, 56, '512GB', 16990000, 1),
(87, 56, '1TB', 21990000, 1),
(88, 57, '128GB', 25990000, 1),
(89, 57, '256GB', 27990000, 1),
(90, 57, '512GB', 30990000, 1),
(91, 57, '1TB', 35990000, 1),
(99, 83, '128GB', 7490000, 1),
(100, 83, '256GB', 9490000, 1),
(101, 83, '512GB', 12490000, 1),
(102, 83, '1TB', 17490000, 1),
(103, 84, '128GB', 10990000, 1),
(104, 84, '256GB', 12990000, 1),
(105, 84, '512GB', 15990000, 1),
(106, 84, '1TB', 20990000, 1),
(107, 85, '128GB', 9990000, 1),
(108, 85, '256GB', 11990000, 1),
(109, 85, '512GB', 14990000, 1),
(110, 85, '1TB', 19990000, 1),
(111, 86, '128GB', 13990000, 1),
(112, 86, '256GB', 15990000, 1),
(113, 86, '512GB', 18990000, 1),
(114, 86, '1TB', 23990000, 1),
(115, 87, '128GB', 13990000, 1),
(116, 87, '256GB', 15990000, 1),
(117, 87, '512GB', 18990000, 1),
(118, 87, '1TB', 23990000, 1),
(119, 88, '128GB', 16990000, 1),
(120, 88, '256GB', 18990000, 1),
(121, 88, '512GB', 21990000, 1),
(122, 88, '1TB', 26990000, 1),
(123, 89, '128GB', 17990000, 1),
(124, 89, '256GB', 19990000, 1),
(125, 89, '512GB', 22990000, 1),
(126, 89, '1TB', 27990000, 1),
(127, 90, '128GB', 19990000, 1),
(128, 90, '256GB', 21990000, 1),
(129, 90, '512GB', 24990000, 1),
(130, 90, '1TB', 29990000, 1),
(131, 91, '128GB', 22490000, 1),
(132, 91, '256GB', 24490000, 1),
(133, 91, '512GB', 27490000, 1),
(134, 91, '1TB', 32490000, 1),
(135, 92, '128GB', 24990000, 1),
(136, 92, '256GB', 26990000, 1),
(137, 92, '512GB', 29990000, 1),
(138, 92, '1TB', 34990000, 1),
(139, 93, '128GB', 28990000, 1),
(140, 93, '256GB', 30990000, 1),
(141, 93, '512GB', 33990000, 1),
(142, 93, '1TB', 38990000, 1),
(143, 94, '128GB', 23990000, 1),
(144, 94, '256GB', 25990000, 1),
(145, 94, '512GB', 28990000, 1),
(146, 94, '1TB', 33990000, 1),
(147, 95, '128GB', 30990000, 1),
(148, 95, '256GB', 32990000, 1),
(149, 95, '512GB', 35990000, 1),
(150, 95, '1TB', 40990000, 1),
(151, 96, '128GB', 5490000, 1),
(152, 96, '256GB', 7490000, 1),
(153, 96, '512GB', 10490000, 1),
(154, 96, '1TB', 15490000, 1),
(155, 97, '128GB', 8490000, 1),
(156, 97, '256GB', 10490000, 1),
(157, 97, '512GB', 13490000, 1),
(158, 97, '1TB', 18490000, 1),
(159, 98, '128GB', 4490000, 1),
(160, 98, '256GB', 6490000, 1),
(161, 98, '512GB', 9490000, 1),
(162, 98, '1TB', 14490000, 1),
(163, 99, '128GB', 31990000, 1),
(164, 99, '256GB', 33990000, 1),
(165, 99, '512GB', 36990000, 1),
(166, 99, '1TB', 41990000, 1),
(167, 100, '128GB', 3990000, 1),
(168, 100, '256GB', 5990000, 1),
(169, 100, '512GB', 8990000, 1),
(170, 100, '1TB', 13990000, 1);

CREATE TABLE `tbl_sanpham` (
  `id_sanpham` int(11) NOT NULL,
  `tensanpham` varchar(250) NOT NULL,
  `masp` varchar(100) NOT NULL,
  `giasp` int(11) NOT NULL,
  `soluong` int(11) NOT NULL,
  `hinhanh` varchar(255) NOT NULL,
  `tomtat` text NOT NULL,
  `noidung` longtext NOT NULL,
  `tinhtrang` int(11) NOT NULL DEFAULT 1,
  `id_danhmuc` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tbl_sanpham` (`id_sanpham`, `tensanpham`, `masp`, `giasp`, `soluong`, `hinhanh`, `tomtat`, `noidung`, `tinhtrang`, `id_danhmuc`) VALUES
(1, 'iPhone 15 Pro Max', 'IP15PM', 29990000, 15, 'iphone15.jpg', 'Chip: Apple A17 Pro<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 15 Pro Max kết hợp khung titan với màn hình OLED 6,7 inch và chip A17 Pro. Camera tele 5x giúp mở rộng lựa chọn góc chụp ở khoảng cách xa.', 1, 1),
(2, 'Samsung Galaxy S24 Ultra', 'SSS24U', 27500000, 6, 's24ultra.jpg', 'Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 6,8 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 200 MP chính; camera tele 3x và 5x<br>Pin: 5000 mAh<br>Tính năng: S Pen<br>Kết nối: 5G, USB-C', 'Galaxy S24 Ultra nổi bật với màn hình Dynamic AMOLED 2X 6,8 inch và bút S Pen tích hợp. Camera chính 200 MP cùng các ống kính tele hỗ trợ chụp ảnh với nhiều tiêu cự.', 1, 1),
(3, 'MacBook Air M3 13 inch', 'MBA2024', 26990000, 6, 'macbookm3.jpg', 'Chip: Apple M3 8 nhân<br>RAM: 8GB (theo cấu hình niêm yết)<br>SSD: 256GB (theo cấu hình niêm yết)<br>Màn hình: 13,6 inch Liquid Retina<br>Trọng lượng: 1,24 kg<br>Cổng kết nối: MagSafe 3, Thunderbolt/USB 4', 'MacBook Air M3 13 inch mang thiết kế mỏng nhẹ, không quạt và màn hình Liquid Retina 13,6 inch. Chip Apple M3 đáp ứng nhu cầu học tập, văn phòng và lập trình trong môi trường làm việc linh hoạt.', 1, 2),
(4, 'Laptop ASUS ROG Strix G16', 'ROG16', 32500000, 3, 'asusrog.jpg', 'CPU: Intel Core i7-13650HX (theo cấu hình niêm yết)<br>GPU: NVIDIA GeForce RTX 4060 8GB (theo cấu hình niêm yết)<br>Màn hình: 16 inch, 165 Hz<br>Cấu hình tùy phiên bản: RAM và SSD cần xác nhận', 'ASUS ROG Strix G16 kết hợp màn hình 16 inch với card đồ họa rời, hướng đến game và công việc sáng tạo. Không gian hiển thị rộng phù hợp giải trí và xử lý nhiều ứng dụng.', 1, 2),
(5, 'Tai nghe Sony WH-1000XM5', 'SNXM5', 6490000, 17, 'sonyxm5.jpg', 'Kiểu máy: Tai nghe chụp tai<br>Chống ồn: ANC<br>Pin: Tối đa 30 giờ khi bật chống ồn<br>Kết nối: Bluetooth 5.2<br>Cổng kết nối: USB-C, 3,5 mm', 'Sony WH-1000XM5 sở hữu thiết kế chụp tai với công nghệ chống ồn chủ động. Kết nối Bluetooth và thời lượng pin lên đến 30 giờ khi bật chống ồn phù hợp nghe nhạc trong những chuyến đi.', 1, 3),
(6, 'Sạc dự phòng Anker 20000mAh', 'AK20K', 1150000, 25, 'anker20k.jpg', 'Pin: 20000 mAh<br>Sạc: 30 W Power Delivery (theo niêm yết)<br>Cổng kết nối: USB-C, USB-A<br>Cấu hình tùy phiên bản: Xác nhận mã sản phẩm và số cổng', 'Pin dự phòng Anker dung lượng 20.000 mAh hỗ trợ bổ sung nguồn điện khi di chuyển. Các kết nối USB-C và USB-A mang đến sự linh hoạt khi sử dụng với thiết bị tương thích.', 1, 4),
(52, 'iPhone 15', 'BH-TECH-P001', 16990000, 975, 'ip15.jpg', 'Chip: Apple A16 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 15 kết hợp thiết kế gọn gàng với màn hình Super Retina XDR và Dynamic Island. Chip A16 Bionic đáp ứng các tác vụ hằng ngày, trong khi camera chính 48 MP hỗ trợ lưu giữ những khoảnh khắc đáng nhớ.', 1, 1),
(53, 'iPhone 16', 'BH-TECH-P002', 20990000, 975, 'iphone-16 thuong.webp', 'Chip: Apple A18<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP Fusion, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 16 mang đến trải nghiệm sử dụng linh hoạt với chip A18, nút Tác vụ và nút Điều khiển camera. Màn hình OLED 6,1 inch phù hợp xem nội dung, liên lạc và chụp ảnh khi di chuyển.', 1, 1),
(54, 'Samsung Galaxy S24', 'BH-TECH-P003', 18990000, 970, 'samsung-galaxy-s24.jpg', 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Cấu hình tùy phiên bản: Exynos 2400 hoặc Snapdragon 8 Gen 3 theo thị trường', 'Galaxy S24 sở hữu thiết kế gọn gàng, màn hình Dynamic AMOLED 2X với tần số quét thích ứng. Hệ thống camera gồm ống kính chính, góc rộng và tele giúp linh hoạt lựa chọn góc chụp.', 1, 1),
(55, 'Samsung Galaxy S25', 'BH-TECH-P004', 22990000, 975, 'samsung-galaxy-s25.jpg', 'Chip: Snapdragon 8 Elite for Galaxy<br>Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C', 'Galaxy S25 kết hợp chip Snapdragon 8 Elite for Galaxy với màn hình AMOLED 120 Hz. Thiết kế nhỏ gọn phù hợp đa nhiệm, giải trí và chụp ảnh mỗi ngày.', 1, 1),
(56, 'OPPO Reno 14', 'BH-TECH-P005', 11990000, 965, 'oppo reno 14.webp', 'Chip: MediaTek Dimensity 8350<br>Màn hình: AMOLED 6,59 inch, 120 Hz<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 80 W<br>Camera: Camera chính 50 MP, camera tele 50 MP', 'OPPO Reno 14 hướng đến trải nghiệm chụp chân dung và giải trí với màn hình AMOLED 120 Hz. Viên pin 6000 mAh kết hợp sạc SUPERVOOC 80 W hỗ trợ nhịp sử dụng linh hoạt.', 1, 1),
(57, 'Samsung Galaxy Z Flip7', 'BH-TECH-P006', 25990000, 975, 'samsung_galaxy_z_flip7.webp', 'Kiểu máy: Điện thoại gập vỏ sò<br>Màn hình: 6,9 inch bên trong; 4,1 inch bên ngoài<br>Camera: 50 MP chính, 12 MP góc rộng<br>Pin: 4300 mAh<br>Kết nối: 5G, USB-C', 'Galaxy Z Flip7 tạo điểm nhấn bằng thiết kế gập vỏ sò nhỏ gọn. Màn hình ngoài thuận tiện cho thao tác nhanh, còn màn hình trong mang đến không gian rộng rãi khi mở máy.', 1, 1),
(58, 'ASUS TUF Gaming A15', 'BH-TECH-P007', 21490000, 960, 'Asus TUF Gaming A15.jpg', 'CPU: AMD Ryzen 7 7435HS<br>GPU: NVIDIA GeForce RTX 2050 4GB<br>Màn hình: 15,6 inch Full HD<br>Cấu hình tùy phiên bản: RAM, SSD và tần số quét cần xác nhận theo mã máy', 'ASUS TUF Gaming A15 kết hợp thiết kế gaming với đồ họa rời, phù hợp nhu cầu học tập kỹ thuật, giải trí và sáng tạo nội dung. Màn hình 15,6 inch mang đến không gian làm việc thoải mái.', 1, 2),
(59, 'ASUS Vivobook Go 15', 'BH-TECH-P008', 11990000, 975, 'asus vivobook go 15.jpg', 'Kiểu máy: Laptop văn phòng<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: CPU AMD Ryzen hoặc Intel tùy mã máy; RAM và SSD cần xác nhận', 'ASUS Vivobook Go 15 hướng đến nhu cầu học tập và văn phòng. Màn hình 15,6 inch giúp bố trí tài liệu, bảng tính và các ứng dụng thường dùng thuận tiện.', 1, 2),
(60, 'Dell Inspiron 15 3530', 'BH-TECH-P009', 16490000, 975, 'Dell inspiron 15 3530 i5 1334U.jpg', 'CPU: Intel Core i5-1334U (theo mã ảnh niêm yết)<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: RAM, SSD, độ phân giải và GPU cần xác nhận', 'Dell Inspiron 15 3530 là lựa chọn hướng đến học tập và công việc văn phòng. Màn hình 15,6 inch tạo không gian thoải mái khi soạn thảo tài liệu, xử lý bảng tính hoặc học trực tuyến.', 1, 2),
(61, 'Dell Latitude 3450', 'BH-TECH-P010', 19490000, 975, 'dell latitude 3450 i7 1355U.jpg', 'CPU: Intel Core i7-1355U (theo mã ảnh niêm yết)<br>Màn hình: 14 inch<br>Cấu hình tùy phiên bản: RAM và SSD cần xác nhận', 'Dell Latitude 3450 mang phong cách laptop doanh nghiệp với màn hình 14 inch. Thiết kế gọn gàng phù hợp làm việc di động, soạn thảo tài liệu và họp trực tuyến.', 1, 2),
(62, 'AirPods 4 ANC', 'BH-TECH-P011', 3990000, 970, 'airpods 4 ANC.webp', 'Kiểu máy: Tai nghe true wireless dạng mở<br>Chip: Apple H2<br>Chống ồn: ANC, chế độ xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Kết nối: Bluetooth', 'AirPods 4 ANC có thiết kế dạng mở, kết hợp chip H2 và khả năng chống ồn chủ động. Chế độ xuyên âm giúp người nghe linh hoạt chuyển đổi giữa âm nhạc và môi trường xung quanh.', 1, 3),
(63, 'AirPods Pro 3', 'BH-TECH-P012', 6490000, 975, 'airpods-pro-3.webp', 'Kiểu máy: Tai nghe true wireless in-ear<br>Chip: Apple H2<br>Chống ồn: ANC, xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Tính năng: Theo dõi nhịp tim khi tập luyện', 'AirPods Pro 3 kết hợp thiết kế in-ear có nút đệm với khả năng chống ồn chủ động và xuyên âm. Sản phẩm hướng đến trải nghiệm nghe nhạc, di chuyển và tập luyện.', 1, 3),
(64, 'Củ sạc iPhone USB-C', 'BH-TECH-P013', 390000, 965, 'củ sạc ip.webp', 'Cổng kết nối: USB-C<br>Kiểu máy: Củ sạc<br>Tương thích: Thiết bị hỗ trợ sạc USB-C<br>Cấu hình tùy phiên bản: Công suất cần xác nhận', 'Củ sạc USB-C là phụ kiện tiện lợi để bổ sung nguồn điện cho thiết bị tương thích. Thiết kế nhỏ gọn thuận tiện sử dụng tại nhà, nơi làm việc hoặc mang theo trong túi.', 1, 4),
(65, 'Ốp lưng Samsung', 'BH-TECH-P014', 199000, 975, 'ốp lưng samsung.webp', 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại Samsung đúng model; cần xác nhận kích thước', 'Ốp lưng Samsung hỗ trợ bảo vệ mặt lưng và các cạnh điện thoại trong quá trình sử dụng. Đây là phụ kiện thiết thực để giữ thiết bị gọn gàng khi mang theo mỗi ngày.', 1, 4),
(66, 'Pin dự phòng Anker 335', 'BH-TECH-P015', 990000, 960, 'sạc dự phòng anker 335.png', 'Pin: 20000 mAh<br>Kiểu máy: Pin dự phòng<br>Cấu hình tùy phiên bản: Công suất và số cổng theo mã sản phẩm', 'Anker 335 có dung lượng 20.000 mAh, phù hợp bổ sung năng lượng cho thiết bị khi di chuyển. Thiết kế pin dự phòng giúp chủ động hơn trong những chuyến đi dài.', 1, 4),
(67, 'Giá đỡ điện thoại', 'BH-TECH-P016', 189000, 975, 'giá đỡ đt.jpg', 'Kiểu máy: Giá đỡ<br>Tương thích: Điện thoại; kiểm tra kích thước và độ dày', 'Giá đỡ điện thoại giúp bố trí thiết bị thuận tiện trên bàn làm việc. Phụ kiện hữu ích khi xem video, gọi video hoặc theo dõi nội dung mà không cần cầm máy liên tục.', 1, 4),
(83, 'iPhone 12', 'BH-TECH-P017', 7490000, 120, 'ip 12 thuong.webp', 'Chip: Apple A14 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 12 MP chính, 12 MP góc rộng<br>Cổng kết nối: Lightning<br>Kết nối: 5G', 'iPhone 12 mang thiết kế cạnh phẳng đặc trưng với màn hình OLED Super Retina XDR. Chip A14 Bionic, camera kép và kết nối 5G phục vụ nhu cầu sử dụng hằng ngày.', 1, 1),
(84, 'iPhone 12 Pro Max', 'BH-TECH-P018', 10990000, 120, 'ip 12prm.webp', 'Chip: Apple A14 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: Ba camera 12 MP, LiDAR<br>Cổng kết nối: Lightning<br>Kết nối: 5G', 'iPhone 12 Pro Max nổi bật với màn hình 6,7 inch và hệ thống camera Pro. Ống kính tele cùng camera góc rộng tạo thêm lựa chọn khi chụp ảnh và quay video.', 1, 1),
(85, 'iPhone 13', 'BH-TECH-P019', 9990000, 120, 'ip 13.webp', 'Chip: Apple A15 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: Hai camera 12 MP<br>Cổng kết nối: Lightning<br>Kết nối: 5G', 'iPhone 13 kết hợp chip A15 Bionic với màn hình OLED 6,1 inch. Hệ thống camera kép phù hợp lưu giữ hình ảnh, xem nội dung và liên lạc hằng ngày.', 1, 1),
(86, 'iPhone 13 Pro Max', 'BH-TECH-P020', 13990000, 120, 'ip 13prm.webp', 'Chip: Apple A15 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Ba camera 12 MP, LiDAR<br>Cổng kết nối: Lightning<br>Kết nối: 5G', 'iPhone 13 Pro Max mang đến không gian hiển thị rộng trên màn hình OLED 6,7 inch hỗ trợ ProMotion. Hệ thống camera Pro phù hợp những người yêu thích chụp ảnh và quay video.', 1, 1),
(87, 'iPhone 14 Plus', 'BH-TECH-P021', 13990000, 120, 'iPhone-14-plus.jpg', 'Chip: Apple A15 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: Hai camera 12 MP<br>Cổng kết nối: Lightning<br>Kết nối: 5G', 'iPhone 14 Plus sở hữu màn hình OLED 6,7 inch, phù hợp đọc tài liệu và xem phim. Chip A15 Bionic cùng hệ thống camera kép đáp ứng nhu cầu sử dụng thường ngày.', 1, 1),
(88, 'iPhone 14 Pro Max', 'BH-TECH-P022', 16990000, 120, 'ip 14prm.webp', 'Chip: Apple A16 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele<br>Cổng kết nối: Lightning<br>Kết nối: 5G', 'iPhone 14 Pro Max kết hợp Dynamic Island, màn hình ProMotion và camera chính 48 MP. Hệ thống camera nhiều tiêu cự mang đến sự linh hoạt khi sáng tạo nội dung.', 1, 1),
(89, 'iPhone 15 Plus', 'BH-TECH-P023', 17990000, 120, 'iphone-15-plus.webp', 'Chip: Apple A16 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 15 Plus có màn hình OLED 6,7 inch tích hợp Dynamic Island. Camera chính 48 MP và cổng USB-C giúp trải nghiệm chụp ảnh, giải trí và kết nối thuận tiện.', 1, 1),
(90, 'iPhone 15 Pro', 'BH-TECH-P024', 19990000, 120, 'ip15pro.jpg', 'Chip: Apple A17 Pro<br>Màn hình: 6,1 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 15 Pro sở hữu khung titan, chip A17 Pro và nút Tác vụ. Hệ thống camera Pro cùng màn hình ProMotion phù hợp nhu cầu sáng tạo và giải trí.', 1, 1),
(91, 'iPhone 15 Pro Max', 'BH-TECH-P025', 22490000, 120, 'ip 15prm.webp', 'Chip: Apple A17 Pro<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 15 Pro Max kết hợp khung titan với màn hình OLED 6,7 inch và chip A17 Pro. Camera tele 5x giúp mở rộng lựa chọn góc chụp ở khoảng cách xa.', 1, 1),
(92, 'iPhone 16 Pro', 'BH-TECH-P026', 24990000, 120, 'iphone-16-pro-titan-sa-mac.png', 'Chip: Apple A18 Pro<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 16 Pro sở hữu chip A18 Pro, màn hình ProMotion 6,3 inch và nút Điều khiển camera. Hệ thống camera Pro hướng đến trải nghiệm chụp ảnh, quay video linh hoạt.', 1, 1),
(93, 'iPhone 16 Pro Max', 'BH-TECH-P027', 28990000, 120, 'ip 16prm.webp', 'Chip: Apple A18 Pro<br>Màn hình: 6,9 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 16 Pro Max mang đến màn hình OLED 6,9 inch rộng rãi và chip A18 Pro. Hệ thống camera Pro cùng nút Điều khiển camera hỗ trợ sáng tạo hình ảnh và video.', 1, 1),
(94, 'iPhone 17', 'BH-TECH-P028', 23990000, 120, 'iphone_17 thuong.webp', 'Chip: Apple A19<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 17 kết hợp chip A19 với màn hình OLED ProMotion 6,3 inch. Hệ thống camera kép hướng đến trải nghiệm chụp ảnh, giải trí và sử dụng đa dạng mỗi ngày.', 1, 1),
(95, 'iPhone 17 Pro', 'BH-TECH-P029', 30990000, 120, 'iphone-17-pro.webp', 'Chip: Apple A19 Pro<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Hệ thống ba camera Fusion 48 MP<br>Cổng kết nối: USB-C<br>Kết nối: 5G', 'iPhone 17 Pro sở hữu chip A19 Pro và màn hình ProMotion 6,3 inch. Hệ thống ba camera Fusion 48 MP mở rộng lựa chọn tiêu cự khi chụp ảnh và sáng tạo nội dung.', 1, 1),
(96, 'Samsung Galaxy S10', 'BH-TECH-P030', 5490000, 120, 'samsung-galaxy-s10.webp', 'Màn hình: 6,1 inch Dynamic AMOLED<br>Camera: Ba camera sau<br>Pin: 3400 mAh<br>Cấu hình tùy phiên bản: Exynos 9820 hoặc Snapdragon 855 theo thị trường', 'Galaxy S10 mang đến màn hình Dynamic AMOLED 6,1 inch cùng hệ thống ba camera sau. Camera góc rộng và tele giúp linh hoạt lưu giữ nhiều khung cảnh.', 1, 1),
(97, 'Samsung Galaxy S21', 'BH-TECH-P031', 8490000, 120, 'samsung galaxy s21.jpg', 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Cấu hình tùy phiên bản: Exynos 2100 hoặc Snapdragon 888 theo thị trường', 'Galaxy S21 kết hợp thiết kế gọn với màn hình Dynamic AMOLED 2X 120 Hz. Sản phẩm hướng đến trải nghiệm giải trí, xem nội dung và liên lạc hằng ngày.', 1, 1),
(98, 'Samsung Galaxy A16', 'BH-TECH-P032', 4490000, 120, '(600x600)_samsung_galaxy_a16.jpg', 'Màn hình: 6,7 inch Super AMOLED, 90 Hz<br>Camera: 50 MP chính<br>Pin: 5000 mAh<br>Sạc: 25 W<br>Cấu hình tùy phiên bản: 4G/5G và chip cần xác nhận theo mã máy', 'Galaxy A16 sở hữu màn hình Super AMOLED 6,7 inch cùng pin 5000 mAh. Camera chính 50 MP phù hợp ghi lại những khoảnh khắc trong cuộc sống.', 1, 1),
(99, 'Samsung Galaxy Z Fold6', 'BH-TECH-P033', 31990000, 120, 'samsung_galaxy_z_fold6.webp', 'Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 7,6 inch bên trong, 6,3 inch bên ngoài<br>Pin: 4400 mAh<br>Kết nối: 5G, USB-C<br>Tính năng: Hỗ trợ S Pen Fold Edition', 'Galaxy Z Fold6 mở ra không gian hiển thị 7,6 inch khi mở máy, thuận tiện đọc tài liệu và đa nhiệm. Thiết kế gập kết hợp màn hình ngoài giúp chuyển đổi linh hoạt giữa các nhu cầu sử dụng.', 1, 1),
(100, 'OPPO A5x', 'BH-TECH-P034', 3990000, 120, 'oppo-a5x.webp', 'Màn hình: 6,67 inch LCD<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 45 W<br>Cấu hình tùy phiên bản: 4G/5G và chip cần xác nhận', 'OPPO A5x hướng đến nhu cầu sử dụng hằng ngày với màn hình 6,67 inch và pin 6000 mAh. Sạc SUPERVOOC 45 W hỗ trợ bổ sung năng lượng khi cần.', 1, 1),
(101, 'Dell Inspiron 15 3520 i7', 'BH-TECH-P035', 15490000, 120, 'Dell Inspirion 15 3520 i7 1255U.jpg', 'CPU: Intel Core i7-1255U<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: RAM, SSD, màn hình và GPU cần xác nhận', 'Dell Inspiron 15 3520 i7 kết hợp bộ xử lý Intel Core i7 thế hệ 12 với màn hình 15,6 inch. Đây là dòng laptop hướng đến học tập, công việc văn phòng và đa nhiệm.', 1, 2),
(102, 'Samsung Galaxy Watch8', 'BH-TECH-P036', 8990000, 120, 'samsung-galaxy-watch8.jpg', 'Kiểu máy: Đồng hồ thông minh<br>Màn hình: Super AMOLED<br>Kết nối: Bluetooth; LTE tùy phiên bản<br>Cấu hình tùy phiên bản: Kích thước 40 hoặc 44 mm', 'Galaxy Watch8 hỗ trợ theo dõi vận động, giấc ngủ và nhận thông báo từ điện thoại tương thích. Màn hình Super AMOLED tạo điểm nhấn cho thiết kế đồng hồ thông minh.', 1, 33),
(103, 'Samsung Galaxy Fit3', 'BH-TECH-P037', 1490000, 120, 'samsung-galaxy-fit3-hong.jpg', 'Màn hình: 1,6 inch AMOLED<br>Kiểu máy: Vòng đeo theo dõi vận động<br>Kết nối: Bluetooth<br>Tính năng: Theo dõi luyện tập, giấc ngủ, thông báo', 'Galaxy Fit3 sở hữu màn hình AMOLED 1,6 inch trong thiết kế vòng đeo gọn nhẹ. Các tính năng theo dõi luyện tập và giấc ngủ hỗ trợ xây dựng thói quen vận động hằng ngày.', 1, 33),
(104, 'Dây đồng hồ Zobo G1', 'BH-TECH-P038', 250000, 120, 'zobo-g1-423mm-day-silicone.jpg', 'Chất liệu: Silicone (theo ảnh sản phẩm)<br>Kiểu máy: Dây thay thế<br>Tương thích: Kiểm tra kích thước chốt và model đồng hồ', 'Dây đồng hồ Zobo G1 là phụ kiện thay thế giúp làm mới diện mạo đồng hồ. Chất liệu silicone hướng đến cảm giác đeo linh hoạt trong sinh hoạt hằng ngày.', 1, 33),
(105, 'Củ sạc nhanh Samsung', 'BH-TECH-P039', 490000, 120, 'củ sạc samsung.webp', 'Kiểu máy: Củ sạc<br>Tương thích: Thiết bị Samsung tương thích<br>Cấu hình tùy phiên bản: Công suất và giao thức sạc cần xác nhận', 'Củ sạc nhanh Samsung là phụ kiện bổ sung năng lượng cho thiết bị tương thích. Thiết kế tiện dụng phù hợp bố trí tại bàn làm việc hoặc mang theo khi di chuyển.', 1, 4),
(106, 'Cáp sạc Samsung USB-C', 'BH-TECH-P040', 199000, 120, 'dây sạc samsung.webp', 'Kiểu máy: Cáp sạc<br>Tương thích: Thiết bị USB-C<br>Cấu hình tùy phiên bản: Đầu còn lại, chiều dài và công suất cần xác nhận', 'Cáp sạc Samsung USB-C hỗ trợ kết nối thiết bị có cổng USB-C với nguồn điện phù hợp. Phụ kiện thiết thực để sử dụng tại nhà, văn phòng và khi đi xa.', 1, 4),
(107, 'Cáp sạc iPhone', 'BH-TECH-P041', 199000, 120, 'dây sạc ip.webp', 'Kiểu máy: Cáp sạc<br>Tương thích: iPhone phù hợp đầu cắm<br>Cấu hình tùy phiên bản: Lightning hoặc USB-C cần xác nhận', 'Cáp sạc iPhone là phụ kiện kết nối điện thoại với nguồn điện tương thích. Có thể sử dụng như dây sạc thay thế hoặc dự phòng khi di chuyển.', 1, 4),
(108, 'Dây sạc iPhone 15/16 USB-C', 'BH-TECH-P042', 249000, 120, 'dây sạc cho ip 15 16.jpg', 'Kiểu máy: Cáp sạc USB-C<br>Tương thích: iPhone 15 và 16<br>Cấu hình tùy phiên bản: Chiều dài và công suất cần xác nhận', 'Dây sạc USB-C dành cho iPhone 15 và iPhone 16 giúp kết nối điện thoại với nguồn điện phù hợp. Đây là phụ kiện thuận tiện cho nhu cầu sạc hằng ngày.', 1, 4),
(109, 'Ốp lưng iPhone', 'BH-TECH-P043', 149000, 120, 'ốp lưng ip.webp', 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone đúng model<br>Cấu hình tùy phiên bản: Kích thước cần xác nhận', 'Ốp lưng iPhone hỗ trợ bảo vệ mặt lưng và các cạnh điện thoại khỏi tác động trong sinh hoạt thường ngày. Phụ kiện giúp thiết bị có diện mạo gọn gàng khi mang theo.', 1, 4),
(110, 'Ốp lưng iPhone 17', 'BH-TECH-P044', 219000, 120, 'ốp lưng ip17.jpg', 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone 17<br>Cấu hình tùy phiên bản: Kiểm tra phiên bản trước khi mua', 'Ốp lưng dành cho iPhone 17 giúp bảo vệ mặt lưng và cạnh máy trong quá trình sử dụng. Thiết kế hướng đến nhu cầu bảo vệ điện thoại hằng ngày.', 1, 4),
(111, 'Ốp lưng silicon', 'BH-TECH-P045', 99000, 120, 'ốp lưng silicon.jpg', 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại đúng kích thước<br>Cấu hình tùy phiên bản: Model cần xác nhận', 'Ốp lưng silicone là phụ kiện bảo vệ mặt lưng và các cạnh điện thoại. Chất liệu mềm dẻo phù hợp thao tác tháo lắp trong quá trình sử dụng.', 1, 4),
(112, 'Bộ củ và dây sạc iPhone', 'BH-TECH-P046', 590000, 120, 'củ và dây ip.webp', 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: iPhone tương thích<br>Cấu hình tùy phiên bản: Đầu cắm và công suất cần xác nhận', 'Bộ củ và dây sạc iPhone kết hợp hai phụ kiện cần thiết để bổ sung nguồn điện cho thiết bị tương thích. Bộ sản phẩm thuận tiện bố trí tại nhà hoặc nơi làm việc.', 1, 4),
(113, 'Bộ sạc Samsung USB-C', 'BH-TECH-P047', 599000, 119, 'dây và củ samsung.webp', 'Kiểu máy: Bộ sạc USB-C<br>Tương thích: Thiết bị Samsung USB-C<br>Cấu hình tùy phiên bản: Công suất cần xác nhận', 'Bộ sạc Samsung USB-C gồm các phụ kiện phục vụ nhu cầu sạc thiết bị USB-C tương thích. Giải pháp tiện lợi để bố trí nguồn sạc tại nơi làm việc hoặc trong gia đình.', 1, 4),
(114, 'Bộ củ dây sạc Samsung', 'BH-TECH-P048', 649000, 120, 'củ dây sạc samsung.webp', 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị Samsung tương thích<br>Cấu hình tùy phiên bản: Đầu cắm và công suất cần xác nhận', 'Bộ củ và dây sạc Samsung là lựa chọn phụ kiện đồng bộ cho nhu cầu bổ sung nguồn điện hằng ngày. Bộ sản phẩm phù hợp sử dụng với thiết bị tương thích tại nhà và văn phòng.', 1, 4),
(115, 'Bộ sạc nhanh OPPO', 'BH-TECH-P049', 499000, 120, 'đồ sạc oppo.webp', 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị OPPO tương thích<br>Cấu hình tùy phiên bản: Công suất và giao thức cần xác nhận', 'Bộ sạc nhanh OPPO hướng đến nhu cầu bổ sung nguồn điện cho điện thoại OPPO tương thích. Củ sạc và dây đi kèm thuận tiện sử dụng trong sinh hoạt hằng ngày.', 1, 4),
(116, 'Ốp lưng điện thoại trong suốt', 'BH-TECH-P050', 99000, 120, 'ốp lưng.jpeg', 'Kiểu máy: Ốp bảo vệ trong suốt<br>Tương thích: Điện thoại đúng model<br>Cấu hình tùy phiên bản: Kích thước cần xác nhận', 'Ốp lưng trong suốt giúp bảo vệ mặt lưng điện thoại đồng thời giữ lại diện mạo vốn có của thiết bị. Thiết kế phù hợp người yêu thích phong cách đơn giản.', 1, 4);

CREATE TABLE `tbl_settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` varchar(400) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tbl_tintuc` (
  `id_baiviet` int(11) NOT NULL,
  `tenbaiviet` varchar(255) NOT NULL,
  `tomtat` text NOT NULL,
  `noidung` longtext NOT NULL,
  `hinhanh` varchar(255) NOT NULL,
  `ngaydang` datetime NOT NULL DEFAULT current_timestamp(),
  `trangthai` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `tbl_admin`
  ADD PRIMARY KEY (`id_admin`);

ALTER TABLE `tbl_cart`
  ADD PRIMARY KEY (`id_cart`);

ALTER TABLE `tbl_cart_details`
  ADD PRIMARY KEY (`id_cart_details`);

ALTER TABLE `tbl_dangky`
  ADD PRIMARY KEY (`id_dangky`);

ALTER TABLE `tbl_danhmuc`
  ADD PRIMARY KEY (`id_danhmuc`);

ALTER TABLE `tbl_danhmucbaiviet`
  ADD PRIMARY KEY (`id_baiviet`);

ALTER TABLE `tbl_email_outbox`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_email_dedup` (`dedup_key`),
  ADD KEY `idx_outbox_status_created` (`status`,`created_at`),
  ADD KEY `fk_banhang_outbox_order` (`order_id`),
  ADD KEY `idx_outbox_claim` (`status`,`claimed_at`),
  ADD KEY `idx_outbox_retry` (`status`,`attempts`,`next_retry_at`);

ALTER TABLE `tbl_inventory_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_inv_product_time` (`product_id`,`created_at`),
  ADD KEY `idx_inv_order` (`order_id`);

ALTER TABLE `tbl_lienhe`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `tbl_login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_hash_time` (`key_hash`,`attempted_at`),
  ADD KEY `idx_attempt_time` (`attempted_at`);

ALTER TABLE `tbl_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_notif_dedup` (`dedup_key`),
  ADD KEY `idx_user_read_created` (`user_id`,`is_read`,`created_at`),
  ADD KEY `idx_user_id_desc` (`user_id`,`id`),
  ADD KEY `fk_banhang_notif_order` (`order_id`);

ALTER TABLE `tbl_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD UNIQUE KEY `uniq_bank_reference` (`bank_reference`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_status_created` (`order_status`,`created_at`),
  ADD KEY `idx_payment_status` (`payment_status`,`created_at`),
  ADD KEY `idx_review_created` (`payment_method`,`payment_review_status`,`created_at`),
  ADD KEY `idx_orders_phone` (`phone`),
  ADD KEY `idx_orders_bank_verified` (`payment_method`,`payment_status`,`payment_verified_at`),
  ADD KEY `idx_orders_cod_paid` (`payment_method`,`payment_status`,`cod_paid_at`);

ALTER TABLE `tbl_order_cancel_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_cancel_request_order` (`order_id`),
  ADD KEY `idx_cancel_status_time` (`status`,`created_at`);

ALTER TABLE `tbl_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_v2_items_order` (`order_id`),
  ADD KEY `idx_product` (`product_id`);

ALTER TABLE `tbl_order_payment_details`
  ADD PRIMARY KEY (`order_id`);

ALTER TABLE `tbl_order_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_history_order_time` (`order_id`,`created_at`);

ALTER TABLE `tbl_payment_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_events` (`order_id`,`created_at`);

ALTER TABLE `tbl_product_variants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_product_variant` (`product_id`,`variant_code`),
  ADD KEY `idx_product_active` (`product_id`,`is_active`);

ALTER TABLE `tbl_sanpham`
  ADD PRIMARY KEY (`id_sanpham`);

ALTER TABLE `tbl_settings`
  ADD PRIMARY KEY (`setting_key`);

ALTER TABLE `tbl_tintuc`
  ADD PRIMARY KEY (`id_baiviet`);

ALTER TABLE `tbl_admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `tbl_cart`
  MODIFY `id_cart` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `tbl_cart_details`
  MODIFY `id_cart_details` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

ALTER TABLE `tbl_dangky`
  MODIFY `id_dangky` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=173;

ALTER TABLE `tbl_danhmuc`
  MODIFY `id_danhmuc` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

ALTER TABLE `tbl_danhmucbaiviet`
  MODIFY `id_baiviet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `tbl_email_outbox`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=221;

ALTER TABLE `tbl_inventory_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1057;

ALTER TABLE `tbl_lienhe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `tbl_login_attempts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

ALTER TABLE `tbl_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=528;

ALTER TABLE `tbl_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1137;

ALTER TABLE `tbl_order_cancel_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

ALTER TABLE `tbl_order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1093;

ALTER TABLE `tbl_order_status_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3426;

ALTER TABLE `tbl_payment_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=221;

ALTER TABLE `tbl_product_variants`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=226;

ALTER TABLE `tbl_sanpham`
  MODIFY `id_sanpham` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=147;

ALTER TABLE `tbl_tintuc`
  MODIFY `id_baiviet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `tbl_email_outbox`
  ADD CONSTRAINT `fk_banhang_outbox_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE SET NULL;

ALTER TABLE `tbl_inventory_movements`
  ADD CONSTRAINT `fk_banhang_inv_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE SET NULL;

ALTER TABLE `tbl_notifications`
  ADD CONSTRAINT `fk_banhang_notif_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE SET NULL;

ALTER TABLE `tbl_order_cancel_requests`
  ADD CONSTRAINT `fk_banhang_cancel_request_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE CASCADE;

ALTER TABLE `tbl_order_items`
  ADD CONSTRAINT `fk_v2_items_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE CASCADE;

ALTER TABLE `tbl_order_payment_details`
  ADD CONSTRAINT `fk_banhang_payment_details_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE CASCADE;

ALTER TABLE `tbl_order_status_history`
  ADD CONSTRAINT `fk_banhang_history_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE CASCADE;

ALTER TABLE `tbl_payment_events`
  ADD CONSTRAINT `fk_banhang_payment_events_order` FOREIGN KEY (`order_id`) REFERENCES `tbl_orders` (`id`) ON DELETE CASCADE;
INSERT INTO tbl_settings(setting_key,setting_value) VALUES ('store_name','BanHang Tech Store'),('bank_id',''),('bank_account',''),('bank_name',''),('support_email','');

CREATE TABLE IF NOT EXISTS tbl_support_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('OPEN','ANSWERED') NOT NULL DEFAULT 'OPEN',
    reply TEXT NULL,
    replied_by INT NULL,
    replied_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_support_user_created(user_id,created_at),
    INDEX idx_support_status_created(status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS tbl_chat_usage (
    usage_day DATE NOT NULL,
    user_id INT NOT NULL,
    requests INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY(usage_day,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tbl_chat_rate (
 rate_key CHAR(64) NOT NULL, window_start BIGINT NOT NULL, hits INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(rate_key,window_start), INDEX idx_chat_rate_window(window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS tbl_support_messages (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, ticket_id BIGINT UNSIGNED NOT NULL,
 actor ENUM('CUSTOMER','ADMIN') NOT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_support_thread(ticket_id,id),
 CONSTRAINT fk_support_message_ticket FOREIGN KEY(ticket_id) REFERENCES tbl_support_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
