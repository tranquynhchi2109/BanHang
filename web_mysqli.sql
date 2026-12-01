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
(1, 'iPhone 15 Pro Max', 'IP15PM', 29990000, 15, 'iphone15.jpg', 'Màn hình: 6.7 inch Super Retina XDR<br>Chip: Apple A17 Pro<br>Camera sau: Chính 48 MP & Phụ 12 MP, 12 MP', 'iPhone 15 Pro Max sở hữu thiết kế khung viền Titan chuẩn hàng không vũ trụ siêu nhẹ, nút Action đa năng và cổng kết nối USB-C tốc độ cao.', 1, 1),
(2, 'Samsung Galaxy S24 Ultra', 'SSS24U', 27500000, 6, 's24ultra.jpg', 'Màn hình: 6.8 inch Dynamic AMOLED 2X<br>Chip: Snapdragon 8 Gen 3 for Galaxy<br>Bút S-Pen tích hợp', 'Samsung Galaxy S24 Ultra mang đến kỷ nguyên quyền năng Galaxy AI, khung viền Titan bền bỉ cùng hệ thống camera mắt thần bóng đêm 200MP.', 1, 1),
(3, 'MacBook Air M3 13 inch', 'MBA2024', 26990000, 6, 'macbookm3.jpg', 'CPU: Apple M3 8 nhân<br>RAM: 8GB | SSD: 256GB<br>Trọng lượng: 1.24 kg', 'MacBook Air M3 siêu mỏng nhẹ với hiệu năng vượt trội cho công việc văn phòng, đồ họa 2D và thời lượng pin lên đến 18 tiếng.', 1, 2),
(4, 'Laptop ASUS ROG Strix G16', 'ROG16', 32500000, 3, 'asusrog.jpg', 'CPU: Intel Core i7-13650HX<br>Card đồ họa: NVIDIA GeForce RTX 4060 8GB<br>Màn hình: 16 inch 165Hz', 'Chiến mượt mọi tựa game AAA với hệ thống tản nhiệt 3 quạt thông minh và bàn phím LED RGB từng phím ấn tượng.', 1, 2),
(5, 'Tai nghe Sony WH-1000XM5', 'SNXM5', 6490000, 17, 'sonyxm5.jpg', 'Công nghệ: Chống ồn chủ động ANC<br>Thời lượng pin: 30 giờ<br>Kết nối: Bluetooth 5.2', 'Tai nghe chụp tai không dây chống ồn tốt nhất phân khúc với 8 micro thu âm và chất âm chuẩn Hi-Res Audio.', 1, 3),
(6, 'Sạc dự phòng Anker 20000mAh', 'AK20K', 1150000, 25, 'anker20k.jpg', 'Dung lượng: 20.000 mAh<br>Công suất tối đa: 30W Power Delivery<br>Cổng sạc: 2 USB-C, 1 USB-A', 'Sạc nhanh đồng thời nhiều thiết bị an toàn với công nghệ kiểm soát nhiệt độ ActiveShield 2.0.', 1, 4),
(52, 'iPhone 15', 'BH-TECH-P001', 16990000, 975, 'ip15.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(53, 'iPhone 16', 'BH-TECH-P002', 20990000, 975, 'iphone-16 thuong.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(54, 'Samsung Galaxy S24', 'BH-TECH-P003', 18990000, 970, 'samsung-galaxy-s24.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(55, 'Samsung Galaxy S25', 'BH-TECH-P004', 22990000, 975, 'samsung-galaxy-s25.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(56, 'OPPO Reno 14', 'BH-TECH-P005', 11990000, 965, 'oppo reno 14.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(57, 'Samsung Galaxy Z Flip7', 'BH-TECH-P006', 25990000, 975, 'samsung_galaxy_z_flip7.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(58, 'ASUS TUF Gaming A15', 'BH-TECH-P007', 21490000, 960, 'Asus TUF Gaming A15.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 2),
(59, 'ASUS Vivobook Go 15', 'BH-TECH-P008', 11990000, 975, 'asus vivobook go 15.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 2),
(60, 'Dell Inspiron 15 3530', 'BH-TECH-P009', 16490000, 975, 'Dell inspiron 15 3530 i5 1334U.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 2),
(61, 'Dell Latitude 3450', 'BH-TECH-P010', 19490000, 975, 'dell latitude 3450 i7 1355U.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 2),
(62, 'AirPods 4 ANC', 'BH-TECH-P011', 3990000, 970, 'airpods 4 ANC.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 3),
(63, 'AirPods Pro 3', 'BH-TECH-P012', 6490000, 975, 'airpods-pro-3.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 3),
(64, 'Củ sạc iPhone USB-C', 'BH-TECH-P013', 390000, 965, 'củ sạc ip.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(65, 'Ốp lưng Samsung', 'BH-TECH-P014', 199000, 975, 'ốp lưng samsung.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(66, 'Pin dự phòng Anker 335', 'BH-TECH-P015', 990000, 960, 'sạc dự phòng anker 335.png', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(67, 'Giá đỡ điện thoại', 'BH-TECH-P016', 189000, 975, 'giá đỡ đt.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(83, 'iPhone 12', 'BH-TECH-P017', 7490000, 120, 'ip 12 thuong.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(84, 'iPhone 12 Pro Max', 'BH-TECH-P018', 10990000, 120, 'ip 12prm.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(85, 'iPhone 13', 'BH-TECH-P019', 9990000, 120, 'ip 13.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(86, 'iPhone 13 Pro Max', 'BH-TECH-P020', 13990000, 120, 'ip 13prm.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(87, 'iPhone 14 Plus', 'BH-TECH-P021', 13990000, 120, 'iPhone-14-plus.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(88, 'iPhone 14 Pro Max', 'BH-TECH-P022', 16990000, 120, 'ip 14prm.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(89, 'iPhone 15 Plus', 'BH-TECH-P023', 17990000, 120, 'iphone-15-plus.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(90, 'iPhone 15 Pro', 'BH-TECH-P024', 19990000, 120, 'ip15pro.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(91, 'iPhone 15 Pro Max', 'BH-TECH-P025', 22490000, 120, 'ip 15prm.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(92, 'iPhone 16 Pro', 'BH-TECH-P026', 24990000, 120, 'iphone-16-pro-titan-sa-mac.png', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(93, 'iPhone 16 Pro Max', 'BH-TECH-P027', 28990000, 120, 'ip 16prm.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(94, 'iPhone 17', 'BH-TECH-P028', 23990000, 120, 'iphone_17 thuong.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(95, 'iPhone 17 Pro', 'BH-TECH-P029', 30990000, 120, 'iphone-17-pro.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(96, 'Samsung Galaxy S10', 'BH-TECH-P030', 5490000, 120, 'samsung-galaxy-s10.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(97, 'Samsung Galaxy S21', 'BH-TECH-P031', 8490000, 120, 'samsung galaxy s21.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(98, 'Samsung Galaxy A16', 'BH-TECH-P032', 4490000, 120, '(600x600)_samsung_galaxy_a16.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(99, 'Samsung Galaxy Z Fold6', 'BH-TECH-P033', 31990000, 120, 'samsung_galaxy_z_fold6.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(100, 'OPPO A5x', 'BH-TECH-P034', 3990000, 120, 'oppo-a5x.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 1),
(101, 'Dell Inspiron 15 3520 i7', 'BH-TECH-P035', 15490000, 120, 'Dell Inspirion 15 3520 i7 1255U.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 2),
(102, 'Samsung Galaxy Watch8', 'BH-TECH-P036', 8990000, 120, 'samsung-galaxy-watch8.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 33),
(103, 'Samsung Galaxy Fit3', 'BH-TECH-P037', 1490000, 120, 'samsung-galaxy-fit3-hong.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 33),
(104, 'Dây đồng hồ Zobo G1', 'BH-TECH-P038', 250000, 120, 'zobo-g1-423mm-day-silicone.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 33),
(105, 'Củ sạc nhanh Samsung', 'BH-TECH-P039', 490000, 120, 'củ sạc samsung.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(106, 'Cáp sạc Samsung USB-C', 'BH-TECH-P040', 199000, 120, 'dây sạc samsung.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(107, 'Cáp sạc iPhone', 'BH-TECH-P041', 199000, 120, 'dây sạc ip.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(108, 'Dây sạc iPhone 15/16 USB-C', 'BH-TECH-P042', 249000, 120, 'dây sạc cho ip 15 16.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(109, 'Ốp lưng iPhone', 'BH-TECH-P043', 149000, 120, 'ốp lưng ip.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(110, 'Ốp lưng iPhone 17', 'BH-TECH-P044', 219000, 120, 'ốp lưng ip17.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(111, 'Ốp lưng silicon', 'BH-TECH-P045', 99000, 120, 'ốp lưng silicon.jpg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(112, 'Bộ củ và dây sạc iPhone', 'BH-TECH-P046', 590000, 120, 'củ và dây ip.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(113, 'Bộ sạc Samsung USB-C', 'BH-TECH-P047', 599000, 119, 'dây và củ samsung.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(114, 'Bộ củ dây sạc Samsung', 'BH-TECH-P048', 649000, 120, 'củ dây sạc samsung.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(115, 'Bộ sạc nhanh OPPO', 'BH-TECH-P049', 499000, 120, 'đồ sạc oppo.webp', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4),
(116, 'Ốp lưng điện thoại trong suốt', 'BH-TECH-P050', 99000, 120, 'ốp lưng.jpeg', 'Giá tham khảo phục vụ đồ án thương mại điện tử.', 'Sản phẩm công nghệ có hình ảnh minh họa trong dự án BanHang. Có thể điều chỉnh giá và tồn kho tại Admin.', 1, 4);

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
