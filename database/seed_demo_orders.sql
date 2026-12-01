-- OPTIONAL: demo data for BanHang. Never automatically imported by banhang.sql.
-- Course-project seed: 240 simulated order records, 20 sample customers and
-- 50 purchasable example products with image files already under images/.
-- All products belong to the shop's real categories, not separate [DEMO] groups.
-- Reimport upgrades old BH-DEMO-Pxxx product IDs in place, preserving orders,
-- quantities, pricing, and stock ledger; no product duplicates on repeat import.
-- Orders marked PAID are SIMULATED, not bank payments or real revenue.
-- NEVER use in production. See database/README.md before import.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Legacy XAMPP tables may have utf8mb4_general_ci even when new tables
-- use utf8mb4_unicode_ci. Always normalize both sides of textual joins
-- explicitly; changing a whole customer database's collation is unsafe.
SET @bh_demo_allow_existing_database = 0; -- change to 1 ONLY for a deliberate local demo import
SET @bh_demo_allowed = DATABASE() IS NOT NULL AND
  (DATABASE() REGEXP '(_demo|_test|_testing|_ci)$' OR @bh_demo_allow_existing_database=1);
SET @bh_demo_guard_sql = IF(@bh_demo_allowed, 'SELECT 1 AS demo_import_allowed',
  'SELECT * FROM BANHANG_DEMO_SEED_BLOCKED_EXPLICIT_OPT_IN_REQUIRED');
PREPARE bh_guard FROM @bh_demo_guard_sql;
EXECUTE bh_guard;
DEALLOCATE PREPARE bh_guard;
SET @bh_demo_schema_ok = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (
    'tbl_danhmuc','tbl_sanpham','tbl_dangky','tbl_product_variants','tbl_orders',
    'tbl_order_items','tbl_order_status_history','tbl_notifications',
    'tbl_inventory_movements','tbl_order_cancel_requests','tbl_payment_events'
  )
)=11;
SET @bh_demo_guard_sql = IF(@bh_demo_schema_ok, 'SELECT 1 AS schema_ready',
  'SELECT * FROM BANHANG_DEMO_STOP_IMPORT_BANHANG_SQL_FIRST');
PREPARE bh_guard FROM @bh_demo_guard_sql;
EXECUTE bh_guard;
DEALLOCATE PREPARE bh_guard;

DROP TEMPORARY TABLE IF EXISTS bh_demo_nums;
DROP TEMPORARY TABLE IF EXISTS bh_demo_catalog;
DROP TEMPORARY TABLE IF EXISTS bh_demo_products;
DROP TEMPORARY TABLE IF EXISTS bh_demo_customers;
DROP TEMPORARY TABLE IF EXISTS bh_demo_lines;
DROP TEMPORARY TABLE IF EXISTS bh_demo_fresh;
DROP TEMPORARY TABLE IF EXISTS bh_demo_stock_need;

CREATE TEMPORARY TABLE bh_demo_nums(n INT PRIMARY KEY) ENGINE=MEMORY;
INSERT INTO bh_demo_nums(n)
SELECT 1+a.n+10*b.n+100*c.n
FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) c
WHERE 1+a.n+10*b.n+100*c.n<=240;
CREATE TEMPORARY TABLE bh_demo_catalog(
 n INT PRIMARY KEY,sku VARCHAR(100),title VARCHAR(250),category VARCHAR(100),
 demo_price INT,image_file VARCHAR(255)
) ENGINE=MEMORY;
INSERT INTO bh_demo_catalog(n,sku,title,category,demo_price,image_file) VALUES
(1,'BH-TECH-P001','iPhone 15','Điện thoại',16990000,'ip15.jpg'),
(2,'BH-TECH-P002','iPhone 16','Điện thoại',20990000,'iphone-16 thuong.webp'),
(3,'BH-TECH-P003','Samsung Galaxy S24','Điện thoại',18990000,'samsung-galaxy-s24.jpg'),
(4,'BH-TECH-P004','Samsung Galaxy S25','Điện thoại',22990000,'samsung-galaxy-s25.jpg'),
(5,'BH-TECH-P005','OPPO Reno 14','Điện thoại',11990000,'oppo reno 14.webp'),
(6,'BH-TECH-P006','Samsung Galaxy Z Flip7','Điện thoại',25990000,'samsung_galaxy_z_flip7.webp'),
(7,'BH-TECH-P007','ASUS TUF Gaming A15','Laptop',21490000,'Asus TUF Gaming A15.jpg'),
(8,'BH-TECH-P008','ASUS Vivobook Go 15','Laptop',11990000,'asus vivobook go 15.jpg'),
(9,'BH-TECH-P009','Dell Inspiron 15 3530','Laptop',16490000,'Dell inspiron 15 3530 i5 1334U.jpg'),
(10,'BH-TECH-P010','Dell Latitude 3450','Laptop',19490000,'dell latitude 3450 i7 1355U.jpg'),
(11,'BH-TECH-P011','AirPods 4 ANC','Tai nghe & Loa',3990000,'airpods 4 ANC.webp'),
(12,'BH-TECH-P012','AirPods Pro 3','Tai nghe & Loa',6490000,'airpods-pro-3.webp'),
(13,'BH-TECH-P013','Củ sạc iPhone USB-C','Phụ kiện điện tử',390000,'củ sạc ip.webp'),
(14,'BH-TECH-P014','Ốp lưng Samsung','Phụ kiện điện tử',199000,'ốp lưng samsung.webp'),
(15,'BH-TECH-P015','Pin dự phòng Anker 335','Phụ kiện điện tử',990000,'sạc dự phòng anker 335.png'),
(16,'BH-TECH-P016','Giá đỡ điện thoại','Phụ kiện điện tử',189000,'giá đỡ đt.jpg'),
(17,'BH-TECH-P017','iPhone 12','Điện thoại',7490000,'ip 12 thuong.webp'),
(18,'BH-TECH-P018','iPhone 12 Pro Max','Điện thoại',10990000,'ip 12prm.webp'),
(19,'BH-TECH-P019','iPhone 13','Điện thoại',9990000,'ip 13.webp'),
(20,'BH-TECH-P020','iPhone 13 Pro Max','Điện thoại',13990000,'ip 13prm.webp'),
(21,'BH-TECH-P021','iPhone 14 Plus','Điện thoại',13990000,'iPhone-14-plus.jpg'),
(22,'BH-TECH-P022','iPhone 14 Pro Max','Điện thoại',16990000,'ip 14prm.webp'),
(23,'BH-TECH-P023','iPhone 15 Plus','Điện thoại',17990000,'iphone-15-plus.webp'),
(24,'BH-TECH-P024','iPhone 15 Pro','Điện thoại',19990000,'ip15pro.jpg'),
(25,'BH-TECH-P025','iPhone 15 Pro Max','Điện thoại',22490000,'ip 15prm.webp'),
(26,'BH-TECH-P026','iPhone 16 Pro','Điện thoại',24990000,'iphone-16-pro-titan-sa-mac.png'),
(27,'BH-TECH-P027','iPhone 16 Pro Max','Điện thoại',28990000,'ip 16prm.webp'),
(28,'BH-TECH-P028','iPhone 17','Điện thoại',23990000,'iphone_17 thuong.webp'),
(29,'BH-TECH-P029','iPhone 17 Pro','Điện thoại',30990000,'iphone-17-pro.webp'),
(30,'BH-TECH-P030','Samsung Galaxy S10','Điện thoại',5490000,'samsung-galaxy-s10.webp'),
(31,'BH-TECH-P031','Samsung Galaxy S21','Điện thoại',8490000,'samsung galaxy s21.jpg'),
(32,'BH-TECH-P032','Samsung Galaxy A16','Điện thoại',4490000,'(600x600)_samsung_galaxy_a16.jpg'),
(33,'BH-TECH-P033','Samsung Galaxy Z Fold6','Điện thoại',31990000,'samsung_galaxy_z_fold6.webp'),
(34,'BH-TECH-P034','OPPO A5x','Điện thoại',3990000,'oppo-a5x.webp'),
(35,'BH-TECH-P035','Dell Inspiron 15 3520 i7','Laptop',15490000,'Dell Inspirion 15 3520 i7 1255U.jpg'),
(36,'BH-TECH-P036','Samsung Galaxy Watch8','Đồng hồ',8990000,'samsung-galaxy-watch8.jpg'),
(37,'BH-TECH-P037','Samsung Galaxy Fit3','Đồng hồ',1490000,'samsung-galaxy-fit3-hong.jpg'),
(38,'BH-TECH-P038','Dây đồng hồ Zobo G1','Đồng hồ',250000,'zobo-g1-423mm-day-silicone.jpg'),
(39,'BH-TECH-P039','Củ sạc nhanh Samsung','Phụ kiện điện tử',490000,'củ sạc samsung.webp'),
(40,'BH-TECH-P040','Cáp sạc Samsung USB-C','Phụ kiện điện tử',199000,'dây sạc samsung.webp'),
(41,'BH-TECH-P041','Cáp sạc iPhone','Phụ kiện điện tử',199000,'dây sạc ip.webp'),
(42,'BH-TECH-P042','Dây sạc iPhone 15/16 USB-C','Phụ kiện điện tử',249000,'dây sạc cho ip 15 16.jpg'),
(43,'BH-TECH-P043','Ốp lưng iPhone','Phụ kiện điện tử',149000,'ốp lưng ip.webp'),
(44,'BH-TECH-P044','Ốp lưng iPhone 17','Phụ kiện điện tử',219000,'ốp lưng ip17.jpg'),
(45,'BH-TECH-P045','Ốp lưng silicon','Phụ kiện điện tử',99000,'ốp lưng silicon.jpg'),
(46,'BH-TECH-P046','Bộ củ và dây sạc iPhone','Phụ kiện điện tử',590000,'củ và dây ip.webp'),
(47,'BH-TECH-P047','Bộ sạc Samsung USB-C','Phụ kiện điện tử',599000,'dây và củ samsung.webp'),
(48,'BH-TECH-P048','Bộ củ dây sạc Samsung','Phụ kiện điện tử',649000,'củ dây sạc samsung.webp'),
(49,'BH-TECH-P049','Bộ sạc nhanh OPPO','Phụ kiện điện tử',499000,'đồ sạc oppo.webp'),
(50,'BH-TECH-P050','Ốp lưng điện thoại trong suốt','Phụ kiện điện tử',99000,'ốp lưng.jpeg');
CREATE TEMPORARY TABLE bh_demo_products(
 n INT PRIMARY KEY,product_id INT,product_name VARCHAR(250),base_price INT,is_phone TINYINT
) ENGINE=MEMORY;
CREATE TEMPORARY TABLE bh_demo_customers(
 n INT PRIMARY KEY,user_id INT,display_name VARCHAR(160)
) ENGINE=MEMORY;
CREATE TEMPORARY TABLE bh_demo_lines(
 n INT,line_no INT,product_id INT,product_name VARCHAR(250),
 variant_label VARCHAR(20),quantity INT,unit_price BIGINT,PRIMARY KEY(n,line_no)
) ENGINE=MEMORY;
CREATE TEMPORARY TABLE bh_demo_fresh(n INT PRIMARY KEY,order_id BIGINT UNSIGNED) ENGINE=MEMORY;
CREATE TEMPORARY TABLE bh_demo_stock_need(product_id INT PRIMARY KEY,units_required INT) ENGINE=MEMORY;

START TRANSACTION;

INSERT INTO tbl_danhmuc(tendanhmuc,thutu)
SELECT c.category,1000 FROM (SELECT DISTINCT category FROM bh_demo_catalog) c
WHERE NOT EXISTS(SELECT 1 FROM tbl_danhmuc d WHERE d.tendanhmuc COLLATE utf8mb4_unicode_ci = c.category COLLATE utf8mb4_unicode_ci);

-- Repair databases already seeded with four separate [DEMO] categories.
-- Migrate ONLY fixture products by stable BH-DEMO-P SKU, never real products.
-- Keep fixture product IDs and stock balances unchanged: existing demo orders and
-- inventory reversal must continue referencing their original product IDs.
UPDATE tbl_sanpham p
JOIN tbl_danhmuc oldcat ON oldcat.id_danhmuc=p.id_danhmuc
JOIN tbl_danhmuc canonical ON canonical.tendanhmuc COLLATE utf8mb4_unicode_ci =
  CASE oldcat.tendanhmuc COLLATE utf8mb4_unicode_ci
    WHEN '[DEMO] Điện thoại' THEN 'Điện thoại'
    WHEN '[DEMO] Laptop' THEN 'Laptop'
    WHEN '[DEMO] Âm thanh' THEN 'Tai nghe & Loa'
    WHEN '[DEMO] Phụ kiện' THEN 'Phụ kiện điện tử'
    ELSE '' END COLLATE utf8mb4_unicode_ci
SET p.id_danhmuc=canonical.id_danhmuc
WHERE p.masp LIKE 'BH-DEMO-P%'
  AND oldcat.tendanhmuc COLLATE utf8mb4_unicode_ci IN
    ('[DEMO] Điện thoại','[DEMO] Laptop','[DEMO] Âm thanh','[DEMO] Phụ kiện');

-- Upgrade existing imported fixture products IN PLACE. Never delete them or
-- change id_sanpham: order_items and inventory_movements reference these IDs.
-- Preserve previous prices and stock balances, only improve storefront fields.
UPDATE tbl_sanpham p
JOIN bh_demo_catalog c ON p.masp COLLATE utf8mb4_unicode_ci =
  CONCAT('BH-DEMO-P',LPAD(c.n,3,'0')) COLLATE utf8mb4_unicode_ci
JOIN tbl_danhmuc d ON d.tendanhmuc COLLATE utf8mb4_unicode_ci =
  c.category COLLATE utf8mb4_unicode_ci
SET p.masp=c.sku, p.tensanpham=c.title, p.id_danhmuc=d.id_danhmuc,
    p.hinhanh=c.image_file, p.tinhtrang=1,
    p.tomtat=CASE c.n
 WHEN 1 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 2 THEN 'Chip: Apple A18<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP Fusion, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 3 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Cấu hình tùy phiên bản: Exynos 2400 hoặc Snapdragon 8 Gen 3 theo thị trường'
 WHEN 4 THEN 'Chip: Snapdragon 8 Elite for Galaxy<br>Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C'
 WHEN 5 THEN 'Chip: MediaTek Dimensity 8350<br>Màn hình: AMOLED 6,59 inch, 120 Hz<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 80 W<br>Camera: Camera chính 50 MP, camera tele 50 MP'
 WHEN 6 THEN 'Kiểu máy: Điện thoại gập vỏ sò<br>Màn hình: 6,9 inch bên trong; 4,1 inch bên ngoài<br>Camera: 50 MP chính, 12 MP góc rộng<br>Pin: 4300 mAh<br>Kết nối: 5G, USB-C'
 WHEN 7 THEN 'CPU: AMD Ryzen 7 7435HS<br>GPU: NVIDIA GeForce RTX 2050 4GB<br>Màn hình: 15,6 inch Full HD<br>Cấu hình tùy phiên bản: RAM, SSD và tần số quét cần xác nhận theo mã máy'
 WHEN 8 THEN 'Kiểu máy: Laptop văn phòng<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: CPU AMD Ryzen hoặc Intel tùy mã máy; RAM và SSD cần xác nhận'
 WHEN 9 THEN 'CPU: Intel Core i5-1334U (theo mã ảnh niêm yết)<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: RAM, SSD, độ phân giải và GPU cần xác nhận'
 WHEN 10 THEN 'CPU: Intel Core i7-1355U (theo mã ảnh niêm yết)<br>Màn hình: 14 inch<br>Cấu hình tùy phiên bản: RAM và SSD cần xác nhận'
 WHEN 11 THEN 'Kiểu máy: Tai nghe true wireless dạng mở<br>Chip: Apple H2<br>Chống ồn: ANC, chế độ xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Kết nối: Bluetooth'
 WHEN 12 THEN 'Kiểu máy: Tai nghe true wireless in-ear<br>Chip: Apple H2<br>Chống ồn: ANC, xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Tính năng: Theo dõi nhịp tim khi tập luyện'
 WHEN 13 THEN 'Cổng kết nối: USB-C<br>Kiểu máy: Củ sạc<br>Tương thích: Thiết bị hỗ trợ sạc USB-C<br>Cấu hình tùy phiên bản: Công suất cần xác nhận'
 WHEN 14 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại Samsung đúng model; cần xác nhận kích thước'
 WHEN 15 THEN 'Pin: 20000 mAh<br>Kiểu máy: Pin dự phòng<br>Cấu hình tùy phiên bản: Công suất và số cổng theo mã sản phẩm'
 WHEN 16 THEN 'Kiểu máy: Giá đỡ<br>Tương thích: Điện thoại; kiểm tra kích thước và độ dày'
 WHEN 17 THEN 'Chip: Apple A14 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 12 MP chính, 12 MP góc rộng<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 18 THEN 'Chip: Apple A14 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: Ba camera 12 MP, LiDAR<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 19 THEN 'Chip: Apple A15 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: Hai camera 12 MP<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 20 THEN 'Chip: Apple A15 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Ba camera 12 MP, LiDAR<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 21 THEN 'Chip: Apple A15 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: Hai camera 12 MP<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 22 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 23 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 24 THEN 'Chip: Apple A17 Pro<br>Màn hình: 6,1 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 25 THEN 'Chip: Apple A17 Pro<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 26 THEN 'Chip: Apple A18 Pro<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 27 THEN 'Chip: Apple A18 Pro<br>Màn hình: 6,9 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 28 THEN 'Chip: Apple A19<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 29 THEN 'Chip: Apple A19 Pro<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Hệ thống ba camera Fusion 48 MP<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 30 THEN 'Màn hình: 6,1 inch Dynamic AMOLED<br>Camera: Ba camera sau<br>Pin: 3400 mAh<br>Cấu hình tùy phiên bản: Exynos 9820 hoặc Snapdragon 855 theo thị trường'
 WHEN 31 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Cấu hình tùy phiên bản: Exynos 2100 hoặc Snapdragon 888 theo thị trường'
 WHEN 32 THEN 'Màn hình: 6,7 inch Super AMOLED, 90 Hz<br>Camera: 50 MP chính<br>Pin: 5000 mAh<br>Sạc: 25 W<br>Cấu hình tùy phiên bản: 4G/5G và chip cần xác nhận theo mã máy'
 WHEN 33 THEN 'Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 7,6 inch bên trong, 6,3 inch bên ngoài<br>Pin: 4400 mAh<br>Kết nối: 5G, USB-C<br>Tính năng: Hỗ trợ S Pen Fold Edition'
 WHEN 34 THEN 'Màn hình: 6,67 inch LCD<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 45 W<br>Cấu hình tùy phiên bản: 4G/5G và chip cần xác nhận'
 WHEN 35 THEN 'CPU: Intel Core i7-1255U<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: RAM, SSD, màn hình và GPU cần xác nhận'
 WHEN 36 THEN 'Kiểu máy: Đồng hồ thông minh<br>Màn hình: Super AMOLED<br>Kết nối: Bluetooth; LTE tùy phiên bản<br>Cấu hình tùy phiên bản: Kích thước 40 hoặc 44 mm'
 WHEN 37 THEN 'Màn hình: 1,6 inch AMOLED<br>Kiểu máy: Vòng đeo theo dõi vận động<br>Kết nối: Bluetooth<br>Tính năng: Theo dõi luyện tập, giấc ngủ, thông báo'
 WHEN 38 THEN 'Chất liệu: Silicone (theo ảnh sản phẩm)<br>Kiểu máy: Dây thay thế<br>Tương thích: Kiểm tra kích thước chốt và model đồng hồ'
 WHEN 39 THEN 'Kiểu máy: Củ sạc<br>Tương thích: Thiết bị Samsung tương thích<br>Cấu hình tùy phiên bản: Công suất và giao thức sạc cần xác nhận'
 WHEN 40 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: Thiết bị USB-C<br>Cấu hình tùy phiên bản: Đầu còn lại, chiều dài và công suất cần xác nhận'
 WHEN 41 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: iPhone phù hợp đầu cắm<br>Cấu hình tùy phiên bản: Lightning hoặc USB-C cần xác nhận'
 WHEN 42 THEN 'Kiểu máy: Cáp sạc USB-C<br>Tương thích: iPhone 15 và 16<br>Cấu hình tùy phiên bản: Chiều dài và công suất cần xác nhận'
 WHEN 43 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone đúng model<br>Cấu hình tùy phiên bản: Kích thước cần xác nhận'
 WHEN 44 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone 17<br>Cấu hình tùy phiên bản: Kiểm tra phiên bản trước khi mua'
 WHEN 45 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại đúng kích thước<br>Cấu hình tùy phiên bản: Model cần xác nhận'
 WHEN 46 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: iPhone tương thích<br>Cấu hình tùy phiên bản: Đầu cắm và công suất cần xác nhận'
 WHEN 47 THEN 'Kiểu máy: Bộ sạc USB-C<br>Tương thích: Thiết bị Samsung USB-C<br>Cấu hình tùy phiên bản: Công suất cần xác nhận'
 WHEN 48 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị Samsung tương thích<br>Cấu hình tùy phiên bản: Đầu cắm và công suất cần xác nhận'
 WHEN 49 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị OPPO tương thích<br>Cấu hình tùy phiên bản: Công suất và giao thức cần xác nhận'
 WHEN 50 THEN 'Kiểu máy: Ốp bảo vệ trong suốt<br>Tương thích: Điện thoại đúng model<br>Cấu hình tùy phiên bản: Kích thước cần xác nhận'
 END,
    p.noidung=CASE c.n
 WHEN 1 THEN 'iPhone 15 kết hợp thiết kế gọn gàng với màn hình Super Retina XDR và Dynamic Island. Chip A16 Bionic đáp ứng các tác vụ hằng ngày, trong khi camera chính 48 MP hỗ trợ lưu giữ những khoảnh khắc đáng nhớ.'
 WHEN 2 THEN 'iPhone 16 mang đến trải nghiệm sử dụng linh hoạt với chip A18, nút Tác vụ và nút Điều khiển camera. Màn hình OLED 6,1 inch phù hợp xem nội dung, liên lạc và chụp ảnh khi di chuyển.'
 WHEN 3 THEN 'Galaxy S24 sở hữu thiết kế gọn gàng, màn hình Dynamic AMOLED 2X với tần số quét thích ứng. Hệ thống camera gồm ống kính chính, góc rộng và tele giúp linh hoạt lựa chọn góc chụp.'
 WHEN 4 THEN 'Galaxy S25 kết hợp chip Snapdragon 8 Elite for Galaxy với màn hình AMOLED 120 Hz. Thiết kế nhỏ gọn phù hợp đa nhiệm, giải trí và chụp ảnh mỗi ngày.'
 WHEN 5 THEN 'OPPO Reno 14 hướng đến trải nghiệm chụp chân dung và giải trí với màn hình AMOLED 120 Hz. Viên pin 6000 mAh kết hợp sạc SUPERVOOC 80 W hỗ trợ nhịp sử dụng linh hoạt.'
 WHEN 6 THEN 'Galaxy Z Flip7 tạo điểm nhấn bằng thiết kế gập vỏ sò nhỏ gọn. Màn hình ngoài thuận tiện cho thao tác nhanh, còn màn hình trong mang đến không gian rộng rãi khi mở máy.'
 WHEN 7 THEN 'ASUS TUF Gaming A15 kết hợp thiết kế gaming với đồ họa rời, phù hợp nhu cầu học tập kỹ thuật, giải trí và sáng tạo nội dung. Màn hình 15,6 inch mang đến không gian làm việc thoải mái.'
 WHEN 8 THEN 'ASUS Vivobook Go 15 hướng đến nhu cầu học tập và văn phòng. Màn hình 15,6 inch giúp bố trí tài liệu, bảng tính và các ứng dụng thường dùng thuận tiện.'
 WHEN 9 THEN 'Dell Inspiron 15 3530 là lựa chọn hướng đến học tập và công việc văn phòng. Màn hình 15,6 inch tạo không gian thoải mái khi soạn thảo tài liệu, xử lý bảng tính hoặc học trực tuyến.'
 WHEN 10 THEN 'Dell Latitude 3450 mang phong cách laptop doanh nghiệp với màn hình 14 inch. Thiết kế gọn gàng phù hợp làm việc di động, soạn thảo tài liệu và họp trực tuyến.'
 WHEN 11 THEN 'AirPods 4 ANC có thiết kế dạng mở, kết hợp chip H2 và khả năng chống ồn chủ động. Chế độ xuyên âm giúp người nghe linh hoạt chuyển đổi giữa âm nhạc và môi trường xung quanh.'
 WHEN 12 THEN 'AirPods Pro 3 kết hợp thiết kế in-ear có nút đệm với khả năng chống ồn chủ động và xuyên âm. Sản phẩm hướng đến trải nghiệm nghe nhạc, di chuyển và tập luyện.'
 WHEN 13 THEN 'Củ sạc USB-C là phụ kiện tiện lợi để bổ sung nguồn điện cho thiết bị tương thích. Thiết kế nhỏ gọn thuận tiện sử dụng tại nhà, nơi làm việc hoặc mang theo trong túi.'
 WHEN 14 THEN 'Ốp lưng Samsung hỗ trợ bảo vệ mặt lưng và các cạnh điện thoại trong quá trình sử dụng. Đây là phụ kiện thiết thực để giữ thiết bị gọn gàng khi mang theo mỗi ngày.'
 WHEN 15 THEN 'Anker 335 có dung lượng 20.000 mAh, phù hợp bổ sung năng lượng cho thiết bị khi di chuyển. Thiết kế pin dự phòng giúp chủ động hơn trong những chuyến đi dài.'
 WHEN 16 THEN 'Giá đỡ điện thoại giúp bố trí thiết bị thuận tiện trên bàn làm việc. Phụ kiện hữu ích khi xem video, gọi video hoặc theo dõi nội dung mà không cần cầm máy liên tục.'
 WHEN 17 THEN 'iPhone 12 mang thiết kế cạnh phẳng đặc trưng với màn hình OLED Super Retina XDR. Chip A14 Bionic, camera kép và kết nối 5G phục vụ nhu cầu sử dụng hằng ngày.'
 WHEN 18 THEN 'iPhone 12 Pro Max nổi bật với màn hình 6,7 inch và hệ thống camera Pro. Ống kính tele cùng camera góc rộng tạo thêm lựa chọn khi chụp ảnh và quay video.'
 WHEN 19 THEN 'iPhone 13 kết hợp chip A15 Bionic với màn hình OLED 6,1 inch. Hệ thống camera kép phù hợp lưu giữ hình ảnh, xem nội dung và liên lạc hằng ngày.'
 WHEN 20 THEN 'iPhone 13 Pro Max mang đến không gian hiển thị rộng trên màn hình OLED 6,7 inch hỗ trợ ProMotion. Hệ thống camera Pro phù hợp những người yêu thích chụp ảnh và quay video.'
 WHEN 21 THEN 'iPhone 14 Plus sở hữu màn hình OLED 6,7 inch, phù hợp đọc tài liệu và xem phim. Chip A15 Bionic cùng hệ thống camera kép đáp ứng nhu cầu sử dụng thường ngày.'
 WHEN 22 THEN 'iPhone 14 Pro Max kết hợp Dynamic Island, màn hình ProMotion và camera chính 48 MP. Hệ thống camera nhiều tiêu cự mang đến sự linh hoạt khi sáng tạo nội dung.'
 WHEN 23 THEN 'iPhone 15 Plus có màn hình OLED 6,7 inch tích hợp Dynamic Island. Camera chính 48 MP và cổng USB-C giúp trải nghiệm chụp ảnh, giải trí và kết nối thuận tiện.'
 WHEN 24 THEN 'iPhone 15 Pro sở hữu khung titan, chip A17 Pro và nút Tác vụ. Hệ thống camera Pro cùng màn hình ProMotion phù hợp nhu cầu sáng tạo và giải trí.'
 WHEN 25 THEN 'iPhone 15 Pro Max kết hợp khung titan với màn hình OLED 6,7 inch và chip A17 Pro. Camera tele 5x giúp mở rộng lựa chọn góc chụp ở khoảng cách xa.'
 WHEN 26 THEN 'iPhone 16 Pro sở hữu chip A18 Pro, màn hình ProMotion 6,3 inch và nút Điều khiển camera. Hệ thống camera Pro hướng đến trải nghiệm chụp ảnh, quay video linh hoạt.'
 WHEN 27 THEN 'iPhone 16 Pro Max mang đến màn hình OLED 6,9 inch rộng rãi và chip A18 Pro. Hệ thống camera Pro cùng nút Điều khiển camera hỗ trợ sáng tạo hình ảnh và video.'
 WHEN 28 THEN 'iPhone 17 kết hợp chip A19 với màn hình OLED ProMotion 6,3 inch. Hệ thống camera kép hướng đến trải nghiệm chụp ảnh, giải trí và sử dụng đa dạng mỗi ngày.'
 WHEN 29 THEN 'iPhone 17 Pro sở hữu chip A19 Pro và màn hình ProMotion 6,3 inch. Hệ thống ba camera Fusion 48 MP mở rộng lựa chọn tiêu cự khi chụp ảnh và sáng tạo nội dung.'
 WHEN 30 THEN 'Galaxy S10 mang đến màn hình Dynamic AMOLED 6,1 inch cùng hệ thống ba camera sau. Camera góc rộng và tele giúp linh hoạt lưu giữ nhiều khung cảnh.'
 WHEN 31 THEN 'Galaxy S21 kết hợp thiết kế gọn với màn hình Dynamic AMOLED 2X 120 Hz. Sản phẩm hướng đến trải nghiệm giải trí, xem nội dung và liên lạc hằng ngày.'
 WHEN 32 THEN 'Galaxy A16 sở hữu màn hình Super AMOLED 6,7 inch cùng pin 5000 mAh. Camera chính 50 MP phù hợp ghi lại những khoảnh khắc trong cuộc sống.'
 WHEN 33 THEN 'Galaxy Z Fold6 mở ra không gian hiển thị 7,6 inch khi mở máy, thuận tiện đọc tài liệu và đa nhiệm. Thiết kế gập kết hợp màn hình ngoài giúp chuyển đổi linh hoạt giữa các nhu cầu sử dụng.'
 WHEN 34 THEN 'OPPO A5x hướng đến nhu cầu sử dụng hằng ngày với màn hình 6,67 inch và pin 6000 mAh. Sạc SUPERVOOC 45 W hỗ trợ bổ sung năng lượng khi cần.'
 WHEN 35 THEN 'Dell Inspiron 15 3520 i7 kết hợp bộ xử lý Intel Core i7 thế hệ 12 với màn hình 15,6 inch. Đây là dòng laptop hướng đến học tập, công việc văn phòng và đa nhiệm.'
 WHEN 36 THEN 'Galaxy Watch8 hỗ trợ theo dõi vận động, giấc ngủ và nhận thông báo từ điện thoại tương thích. Màn hình Super AMOLED tạo điểm nhấn cho thiết kế đồng hồ thông minh.'
 WHEN 37 THEN 'Galaxy Fit3 sở hữu màn hình AMOLED 1,6 inch trong thiết kế vòng đeo gọn nhẹ. Các tính năng theo dõi luyện tập và giấc ngủ hỗ trợ xây dựng thói quen vận động hằng ngày.'
 WHEN 38 THEN 'Dây đồng hồ Zobo G1 là phụ kiện thay thế giúp làm mới diện mạo đồng hồ. Chất liệu silicone hướng đến cảm giác đeo linh hoạt trong sinh hoạt hằng ngày.'
 WHEN 39 THEN 'Củ sạc nhanh Samsung là phụ kiện bổ sung năng lượng cho thiết bị tương thích. Thiết kế tiện dụng phù hợp bố trí tại bàn làm việc hoặc mang theo khi di chuyển.'
 WHEN 40 THEN 'Cáp sạc Samsung USB-C hỗ trợ kết nối thiết bị có cổng USB-C với nguồn điện phù hợp. Phụ kiện thiết thực để sử dụng tại nhà, văn phòng và khi đi xa.'
 WHEN 41 THEN 'Cáp sạc iPhone là phụ kiện kết nối điện thoại với nguồn điện tương thích. Có thể sử dụng như dây sạc thay thế hoặc dự phòng khi di chuyển.'
 WHEN 42 THEN 'Dây sạc USB-C dành cho iPhone 15 và iPhone 16 giúp kết nối điện thoại với nguồn điện phù hợp. Đây là phụ kiện thuận tiện cho nhu cầu sạc hằng ngày.'
 WHEN 43 THEN 'Ốp lưng iPhone hỗ trợ bảo vệ mặt lưng và các cạnh điện thoại khỏi tác động trong sinh hoạt thường ngày. Phụ kiện giúp thiết bị có diện mạo gọn gàng khi mang theo.'
 WHEN 44 THEN 'Ốp lưng dành cho iPhone 17 giúp bảo vệ mặt lưng và cạnh máy trong quá trình sử dụng. Thiết kế hướng đến nhu cầu bảo vệ điện thoại hằng ngày.'
 WHEN 45 THEN 'Ốp lưng silicone là phụ kiện bảo vệ mặt lưng và các cạnh điện thoại. Chất liệu mềm dẻo phù hợp thao tác tháo lắp trong quá trình sử dụng.'
 WHEN 46 THEN 'Bộ củ và dây sạc iPhone kết hợp hai phụ kiện cần thiết để bổ sung nguồn điện cho thiết bị tương thích. Bộ sản phẩm thuận tiện bố trí tại nhà hoặc nơi làm việc.'
 WHEN 47 THEN 'Bộ sạc Samsung USB-C gồm các phụ kiện phục vụ nhu cầu sạc thiết bị USB-C tương thích. Giải pháp tiện lợi để bố trí nguồn sạc tại nơi làm việc hoặc trong gia đình.'
 WHEN 48 THEN 'Bộ củ và dây sạc Samsung là lựa chọn phụ kiện đồng bộ cho nhu cầu bổ sung nguồn điện hằng ngày. Bộ sản phẩm phù hợp sử dụng với thiết bị tương thích tại nhà và văn phòng.'
 WHEN 49 THEN 'Bộ sạc nhanh OPPO hướng đến nhu cầu bổ sung nguồn điện cho điện thoại OPPO tương thích. Củ sạc và dây đi kèm thuận tiện sử dụng trong sinh hoạt hằng ngày.'
 WHEN 50 THEN 'Ốp lưng trong suốt giúp bảo vệ mặt lưng điện thoại đồng thời giữ lại diện mạo vốn có của thiết bị. Thiết kế phù hợp người yêu thích phong cách đơn giản.'
 END
WHERE p.masp LIKE 'BH-DEMO-P%';

-- Remove only now-empty legacy fixture categories; leave categories with any
-- user-managed product untouched.
DELETE d FROM tbl_danhmuc d
WHERE d.tendanhmuc COLLATE utf8mb4_unicode_ci IN
  ('[DEMO] Điện thoại','[DEMO] Laptop','[DEMO] Âm thanh','[DEMO] Phụ kiện')
AND NOT EXISTS (
  SELECT 1 FROM tbl_sanpham p WHERE p.id_danhmuc=d.id_danhmuc
);

INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc)
SELECT c.title,c.sku,c.demo_price,120,c.image_file,
 CASE c.n
 WHEN 1 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 2 THEN 'Chip: Apple A18<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP Fusion, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 3 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Cấu hình tùy phiên bản: Exynos 2400 hoặc Snapdragon 8 Gen 3 theo thị trường'
 WHEN 4 THEN 'Chip: Snapdragon 8 Elite for Galaxy<br>Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C'
 WHEN 5 THEN 'Chip: MediaTek Dimensity 8350<br>Màn hình: AMOLED 6,59 inch, 120 Hz<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 80 W<br>Camera: Camera chính 50 MP, camera tele 50 MP'
 WHEN 6 THEN 'Kiểu máy: Điện thoại gập vỏ sò<br>Màn hình: 6,9 inch bên trong; 4,1 inch bên ngoài<br>Camera: 50 MP chính, 12 MP góc rộng<br>Pin: 4300 mAh<br>Kết nối: 5G, USB-C'
 WHEN 7 THEN 'CPU: AMD Ryzen 7 7435HS<br>GPU: NVIDIA GeForce RTX 2050 4GB<br>Màn hình: 15,6 inch Full HD<br>Cấu hình tùy phiên bản: RAM, SSD và tần số quét cần xác nhận theo mã máy'
 WHEN 8 THEN 'Kiểu máy: Laptop văn phòng<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: CPU AMD Ryzen hoặc Intel tùy mã máy; RAM và SSD cần xác nhận'
 WHEN 9 THEN 'CPU: Intel Core i5-1334U (theo mã ảnh niêm yết)<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: RAM, SSD, độ phân giải và GPU cần xác nhận'
 WHEN 10 THEN 'CPU: Intel Core i7-1355U (theo mã ảnh niêm yết)<br>Màn hình: 14 inch<br>Cấu hình tùy phiên bản: RAM và SSD cần xác nhận'
 WHEN 11 THEN 'Kiểu máy: Tai nghe true wireless dạng mở<br>Chip: Apple H2<br>Chống ồn: ANC, chế độ xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Kết nối: Bluetooth'
 WHEN 12 THEN 'Kiểu máy: Tai nghe true wireless in-ear<br>Chip: Apple H2<br>Chống ồn: ANC, xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Tính năng: Theo dõi nhịp tim khi tập luyện'
 WHEN 13 THEN 'Cổng kết nối: USB-C<br>Kiểu máy: Củ sạc<br>Tương thích: Thiết bị hỗ trợ sạc USB-C<br>Cấu hình tùy phiên bản: Công suất cần xác nhận'
 WHEN 14 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại Samsung đúng model; cần xác nhận kích thước'
 WHEN 15 THEN 'Pin: 20000 mAh<br>Kiểu máy: Pin dự phòng<br>Cấu hình tùy phiên bản: Công suất và số cổng theo mã sản phẩm'
 WHEN 16 THEN 'Kiểu máy: Giá đỡ<br>Tương thích: Điện thoại; kiểm tra kích thước và độ dày'
 WHEN 17 THEN 'Chip: Apple A14 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 12 MP chính, 12 MP góc rộng<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 18 THEN 'Chip: Apple A14 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: Ba camera 12 MP, LiDAR<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 19 THEN 'Chip: Apple A15 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: Hai camera 12 MP<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 20 THEN 'Chip: Apple A15 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Ba camera 12 MP, LiDAR<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 21 THEN 'Chip: Apple A15 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: Hai camera 12 MP<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 22 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele<br>Cổng kết nối: Lightning<br>Kết nối: 5G'
 WHEN 23 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,7 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 24 THEN 'Chip: Apple A17 Pro<br>Màn hình: 6,1 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 25 THEN 'Chip: Apple A17 Pro<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 26 THEN 'Chip: Apple A18 Pro<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 27 THEN 'Chip: Apple A18 Pro<br>Màn hình: 6,9 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 28 THEN 'Chip: Apple A19<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 48 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 29 THEN 'Chip: Apple A19 Pro<br>Màn hình: 6,3 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Hệ thống ba camera Fusion 48 MP<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 30 THEN 'Màn hình: 6,1 inch Dynamic AMOLED<br>Camera: Ba camera sau<br>Pin: 3400 mAh<br>Cấu hình tùy phiên bản: Exynos 9820 hoặc Snapdragon 855 theo thị trường'
 WHEN 31 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Cấu hình tùy phiên bản: Exynos 2100 hoặc Snapdragon 888 theo thị trường'
 WHEN 32 THEN 'Màn hình: 6,7 inch Super AMOLED, 90 Hz<br>Camera: 50 MP chính<br>Pin: 5000 mAh<br>Sạc: 25 W<br>Cấu hình tùy phiên bản: 4G/5G và chip cần xác nhận theo mã máy'
 WHEN 33 THEN 'Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 7,6 inch bên trong, 6,3 inch bên ngoài<br>Pin: 4400 mAh<br>Kết nối: 5G, USB-C<br>Tính năng: Hỗ trợ S Pen Fold Edition'
 WHEN 34 THEN 'Màn hình: 6,67 inch LCD<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 45 W<br>Cấu hình tùy phiên bản: 4G/5G và chip cần xác nhận'
 WHEN 35 THEN 'CPU: Intel Core i7-1255U<br>Màn hình: 15,6 inch<br>Cấu hình tùy phiên bản: RAM, SSD, màn hình và GPU cần xác nhận'
 WHEN 36 THEN 'Kiểu máy: Đồng hồ thông minh<br>Màn hình: Super AMOLED<br>Kết nối: Bluetooth; LTE tùy phiên bản<br>Cấu hình tùy phiên bản: Kích thước 40 hoặc 44 mm'
 WHEN 37 THEN 'Màn hình: 1,6 inch AMOLED<br>Kiểu máy: Vòng đeo theo dõi vận động<br>Kết nối: Bluetooth<br>Tính năng: Theo dõi luyện tập, giấc ngủ, thông báo'
 WHEN 38 THEN 'Chất liệu: Silicone (theo ảnh sản phẩm)<br>Kiểu máy: Dây thay thế<br>Tương thích: Kiểm tra kích thước chốt và model đồng hồ'
 WHEN 39 THEN 'Kiểu máy: Củ sạc<br>Tương thích: Thiết bị Samsung tương thích<br>Cấu hình tùy phiên bản: Công suất và giao thức sạc cần xác nhận'
 WHEN 40 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: Thiết bị USB-C<br>Cấu hình tùy phiên bản: Đầu còn lại, chiều dài và công suất cần xác nhận'
 WHEN 41 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: iPhone phù hợp đầu cắm<br>Cấu hình tùy phiên bản: Lightning hoặc USB-C cần xác nhận'
 WHEN 42 THEN 'Kiểu máy: Cáp sạc USB-C<br>Tương thích: iPhone 15 và 16<br>Cấu hình tùy phiên bản: Chiều dài và công suất cần xác nhận'
 WHEN 43 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone đúng model<br>Cấu hình tùy phiên bản: Kích thước cần xác nhận'
 WHEN 44 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone 17<br>Cấu hình tùy phiên bản: Kiểm tra phiên bản trước khi mua'
 WHEN 45 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại đúng kích thước<br>Cấu hình tùy phiên bản: Model cần xác nhận'
 WHEN 46 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: iPhone tương thích<br>Cấu hình tùy phiên bản: Đầu cắm và công suất cần xác nhận'
 WHEN 47 THEN 'Kiểu máy: Bộ sạc USB-C<br>Tương thích: Thiết bị Samsung USB-C<br>Cấu hình tùy phiên bản: Công suất cần xác nhận'
 WHEN 48 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị Samsung tương thích<br>Cấu hình tùy phiên bản: Đầu cắm và công suất cần xác nhận'
 WHEN 49 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị OPPO tương thích<br>Cấu hình tùy phiên bản: Công suất và giao thức cần xác nhận'
 WHEN 50 THEN 'Kiểu máy: Ốp bảo vệ trong suốt<br>Tương thích: Điện thoại đúng model<br>Cấu hình tùy phiên bản: Kích thước cần xác nhận'
 END,
 CASE c.n
 WHEN 1 THEN 'iPhone 15 kết hợp thiết kế gọn gàng với màn hình Super Retina XDR và Dynamic Island. Chip A16 Bionic đáp ứng các tác vụ hằng ngày, trong khi camera chính 48 MP hỗ trợ lưu giữ những khoảnh khắc đáng nhớ.'
 WHEN 2 THEN 'iPhone 16 mang đến trải nghiệm sử dụng linh hoạt với chip A18, nút Tác vụ và nút Điều khiển camera. Màn hình OLED 6,1 inch phù hợp xem nội dung, liên lạc và chụp ảnh khi di chuyển.'
 WHEN 3 THEN 'Galaxy S24 sở hữu thiết kế gọn gàng, màn hình Dynamic AMOLED 2X với tần số quét thích ứng. Hệ thống camera gồm ống kính chính, góc rộng và tele giúp linh hoạt lựa chọn góc chụp.'
 WHEN 4 THEN 'Galaxy S25 kết hợp chip Snapdragon 8 Elite for Galaxy với màn hình AMOLED 120 Hz. Thiết kế nhỏ gọn phù hợp đa nhiệm, giải trí và chụp ảnh mỗi ngày.'
 WHEN 5 THEN 'OPPO Reno 14 hướng đến trải nghiệm chụp chân dung và giải trí với màn hình AMOLED 120 Hz. Viên pin 6000 mAh kết hợp sạc SUPERVOOC 80 W hỗ trợ nhịp sử dụng linh hoạt.'
 WHEN 6 THEN 'Galaxy Z Flip7 tạo điểm nhấn bằng thiết kế gập vỏ sò nhỏ gọn. Màn hình ngoài thuận tiện cho thao tác nhanh, còn màn hình trong mang đến không gian rộng rãi khi mở máy.'
 WHEN 7 THEN 'ASUS TUF Gaming A15 kết hợp thiết kế gaming với đồ họa rời, phù hợp nhu cầu học tập kỹ thuật, giải trí và sáng tạo nội dung. Màn hình 15,6 inch mang đến không gian làm việc thoải mái.'
 WHEN 8 THEN 'ASUS Vivobook Go 15 hướng đến nhu cầu học tập và văn phòng. Màn hình 15,6 inch giúp bố trí tài liệu, bảng tính và các ứng dụng thường dùng thuận tiện.'
 WHEN 9 THEN 'Dell Inspiron 15 3530 là lựa chọn hướng đến học tập và công việc văn phòng. Màn hình 15,6 inch tạo không gian thoải mái khi soạn thảo tài liệu, xử lý bảng tính hoặc học trực tuyến.'
 WHEN 10 THEN 'Dell Latitude 3450 mang phong cách laptop doanh nghiệp với màn hình 14 inch. Thiết kế gọn gàng phù hợp làm việc di động, soạn thảo tài liệu và họp trực tuyến.'
 WHEN 11 THEN 'AirPods 4 ANC có thiết kế dạng mở, kết hợp chip H2 và khả năng chống ồn chủ động. Chế độ xuyên âm giúp người nghe linh hoạt chuyển đổi giữa âm nhạc và môi trường xung quanh.'
 WHEN 12 THEN 'AirPods Pro 3 kết hợp thiết kế in-ear có nút đệm với khả năng chống ồn chủ động và xuyên âm. Sản phẩm hướng đến trải nghiệm nghe nhạc, di chuyển và tập luyện.'
 WHEN 13 THEN 'Củ sạc USB-C là phụ kiện tiện lợi để bổ sung nguồn điện cho thiết bị tương thích. Thiết kế nhỏ gọn thuận tiện sử dụng tại nhà, nơi làm việc hoặc mang theo trong túi.'
 WHEN 14 THEN 'Ốp lưng Samsung hỗ trợ bảo vệ mặt lưng và các cạnh điện thoại trong quá trình sử dụng. Đây là phụ kiện thiết thực để giữ thiết bị gọn gàng khi mang theo mỗi ngày.'
 WHEN 15 THEN 'Anker 335 có dung lượng 20.000 mAh, phù hợp bổ sung năng lượng cho thiết bị khi di chuyển. Thiết kế pin dự phòng giúp chủ động hơn trong những chuyến đi dài.'
 WHEN 16 THEN 'Giá đỡ điện thoại giúp bố trí thiết bị thuận tiện trên bàn làm việc. Phụ kiện hữu ích khi xem video, gọi video hoặc theo dõi nội dung mà không cần cầm máy liên tục.'
 WHEN 17 THEN 'iPhone 12 mang thiết kế cạnh phẳng đặc trưng với màn hình OLED Super Retina XDR. Chip A14 Bionic, camera kép và kết nối 5G phục vụ nhu cầu sử dụng hằng ngày.'
 WHEN 18 THEN 'iPhone 12 Pro Max nổi bật với màn hình 6,7 inch và hệ thống camera Pro. Ống kính tele cùng camera góc rộng tạo thêm lựa chọn khi chụp ảnh và quay video.'
 WHEN 19 THEN 'iPhone 13 kết hợp chip A15 Bionic với màn hình OLED 6,1 inch. Hệ thống camera kép phù hợp lưu giữ hình ảnh, xem nội dung và liên lạc hằng ngày.'
 WHEN 20 THEN 'iPhone 13 Pro Max mang đến không gian hiển thị rộng trên màn hình OLED 6,7 inch hỗ trợ ProMotion. Hệ thống camera Pro phù hợp những người yêu thích chụp ảnh và quay video.'
 WHEN 21 THEN 'iPhone 14 Plus sở hữu màn hình OLED 6,7 inch, phù hợp đọc tài liệu và xem phim. Chip A15 Bionic cùng hệ thống camera kép đáp ứng nhu cầu sử dụng thường ngày.'
 WHEN 22 THEN 'iPhone 14 Pro Max kết hợp Dynamic Island, màn hình ProMotion và camera chính 48 MP. Hệ thống camera nhiều tiêu cự mang đến sự linh hoạt khi sáng tạo nội dung.'
 WHEN 23 THEN 'iPhone 15 Plus có màn hình OLED 6,7 inch tích hợp Dynamic Island. Camera chính 48 MP và cổng USB-C giúp trải nghiệm chụp ảnh, giải trí và kết nối thuận tiện.'
 WHEN 24 THEN 'iPhone 15 Pro sở hữu khung titan, chip A17 Pro và nút Tác vụ. Hệ thống camera Pro cùng màn hình ProMotion phù hợp nhu cầu sáng tạo và giải trí.'
 WHEN 25 THEN 'iPhone 15 Pro Max kết hợp khung titan với màn hình OLED 6,7 inch và chip A17 Pro. Camera tele 5x giúp mở rộng lựa chọn góc chụp ở khoảng cách xa.'
 WHEN 26 THEN 'iPhone 16 Pro sở hữu chip A18 Pro, màn hình ProMotion 6,3 inch và nút Điều khiển camera. Hệ thống camera Pro hướng đến trải nghiệm chụp ảnh, quay video linh hoạt.'
 WHEN 27 THEN 'iPhone 16 Pro Max mang đến màn hình OLED 6,9 inch rộng rãi và chip A18 Pro. Hệ thống camera Pro cùng nút Điều khiển camera hỗ trợ sáng tạo hình ảnh và video.'
 WHEN 28 THEN 'iPhone 17 kết hợp chip A19 với màn hình OLED ProMotion 6,3 inch. Hệ thống camera kép hướng đến trải nghiệm chụp ảnh, giải trí và sử dụng đa dạng mỗi ngày.'
 WHEN 29 THEN 'iPhone 17 Pro sở hữu chip A19 Pro và màn hình ProMotion 6,3 inch. Hệ thống ba camera Fusion 48 MP mở rộng lựa chọn tiêu cự khi chụp ảnh và sáng tạo nội dung.'
 WHEN 30 THEN 'Galaxy S10 mang đến màn hình Dynamic AMOLED 6,1 inch cùng hệ thống ba camera sau. Camera góc rộng và tele giúp linh hoạt lưu giữ nhiều khung cảnh.'
 WHEN 31 THEN 'Galaxy S21 kết hợp thiết kế gọn với màn hình Dynamic AMOLED 2X 120 Hz. Sản phẩm hướng đến trải nghiệm giải trí, xem nội dung và liên lạc hằng ngày.'
 WHEN 32 THEN 'Galaxy A16 sở hữu màn hình Super AMOLED 6,7 inch cùng pin 5000 mAh. Camera chính 50 MP phù hợp ghi lại những khoảnh khắc trong cuộc sống.'
 WHEN 33 THEN 'Galaxy Z Fold6 mở ra không gian hiển thị 7,6 inch khi mở máy, thuận tiện đọc tài liệu và đa nhiệm. Thiết kế gập kết hợp màn hình ngoài giúp chuyển đổi linh hoạt giữa các nhu cầu sử dụng.'
 WHEN 34 THEN 'OPPO A5x hướng đến nhu cầu sử dụng hằng ngày với màn hình 6,67 inch và pin 6000 mAh. Sạc SUPERVOOC 45 W hỗ trợ bổ sung năng lượng khi cần.'
 WHEN 35 THEN 'Dell Inspiron 15 3520 i7 kết hợp bộ xử lý Intel Core i7 thế hệ 12 với màn hình 15,6 inch. Đây là dòng laptop hướng đến học tập, công việc văn phòng và đa nhiệm.'
 WHEN 36 THEN 'Galaxy Watch8 hỗ trợ theo dõi vận động, giấc ngủ và nhận thông báo từ điện thoại tương thích. Màn hình Super AMOLED tạo điểm nhấn cho thiết kế đồng hồ thông minh.'
 WHEN 37 THEN 'Galaxy Fit3 sở hữu màn hình AMOLED 1,6 inch trong thiết kế vòng đeo gọn nhẹ. Các tính năng theo dõi luyện tập và giấc ngủ hỗ trợ xây dựng thói quen vận động hằng ngày.'
 WHEN 38 THEN 'Dây đồng hồ Zobo G1 là phụ kiện thay thế giúp làm mới diện mạo đồng hồ. Chất liệu silicone hướng đến cảm giác đeo linh hoạt trong sinh hoạt hằng ngày.'
 WHEN 39 THEN 'Củ sạc nhanh Samsung là phụ kiện bổ sung năng lượng cho thiết bị tương thích. Thiết kế tiện dụng phù hợp bố trí tại bàn làm việc hoặc mang theo khi di chuyển.'
 WHEN 40 THEN 'Cáp sạc Samsung USB-C hỗ trợ kết nối thiết bị có cổng USB-C với nguồn điện phù hợp. Phụ kiện thiết thực để sử dụng tại nhà, văn phòng và khi đi xa.'
 WHEN 41 THEN 'Cáp sạc iPhone là phụ kiện kết nối điện thoại với nguồn điện tương thích. Có thể sử dụng như dây sạc thay thế hoặc dự phòng khi di chuyển.'
 WHEN 42 THEN 'Dây sạc USB-C dành cho iPhone 15 và iPhone 16 giúp kết nối điện thoại với nguồn điện phù hợp. Đây là phụ kiện thuận tiện cho nhu cầu sạc hằng ngày.'
 WHEN 43 THEN 'Ốp lưng iPhone hỗ trợ bảo vệ mặt lưng và các cạnh điện thoại khỏi tác động trong sinh hoạt thường ngày. Phụ kiện giúp thiết bị có diện mạo gọn gàng khi mang theo.'
 WHEN 44 THEN 'Ốp lưng dành cho iPhone 17 giúp bảo vệ mặt lưng và cạnh máy trong quá trình sử dụng. Thiết kế hướng đến nhu cầu bảo vệ điện thoại hằng ngày.'
 WHEN 45 THEN 'Ốp lưng silicone là phụ kiện bảo vệ mặt lưng và các cạnh điện thoại. Chất liệu mềm dẻo phù hợp thao tác tháo lắp trong quá trình sử dụng.'
 WHEN 46 THEN 'Bộ củ và dây sạc iPhone kết hợp hai phụ kiện cần thiết để bổ sung nguồn điện cho thiết bị tương thích. Bộ sản phẩm thuận tiện bố trí tại nhà hoặc nơi làm việc.'
 WHEN 47 THEN 'Bộ sạc Samsung USB-C gồm các phụ kiện phục vụ nhu cầu sạc thiết bị USB-C tương thích. Giải pháp tiện lợi để bố trí nguồn sạc tại nơi làm việc hoặc trong gia đình.'
 WHEN 48 THEN 'Bộ củ và dây sạc Samsung là lựa chọn phụ kiện đồng bộ cho nhu cầu bổ sung nguồn điện hằng ngày. Bộ sản phẩm phù hợp sử dụng với thiết bị tương thích tại nhà và văn phòng.'
 WHEN 49 THEN 'Bộ sạc nhanh OPPO hướng đến nhu cầu bổ sung nguồn điện cho điện thoại OPPO tương thích. Củ sạc và dây đi kèm thuận tiện sử dụng trong sinh hoạt hằng ngày.'
 WHEN 50 THEN 'Ốp lưng trong suốt giúp bảo vệ mặt lưng điện thoại đồng thời giữ lại diện mạo vốn có của thiết bị. Thiết kế phù hợp người yêu thích phong cách đơn giản.'
 END,1,d.id_danhmuc
FROM bh_demo_catalog c JOIN tbl_danhmuc d ON d.tendanhmuc COLLATE utf8mb4_unicode_ci = c.category COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS(SELECT 1 FROM tbl_sanpham p WHERE p.masp COLLATE utf8mb4_unicode_ci = c.sku COLLATE utf8mb4_unicode_ci);

INSERT INTO bh_demo_products(n,product_id,product_name,base_price,is_phone)
SELECT c.n,p.id_sanpham,p.tensanpham,p.giasp,IF(c.category='Điện thoại',1,0)
FROM bh_demo_catalog c JOIN tbl_sanpham p ON p.masp COLLATE utf8mb4_unicode_ci = c.sku COLLATE utf8mb4_unicode_ci;

-- Prevent incompletely matched catalog rows from corrupting order totals.
SET @bh_course_missing_products = (SELECT COUNT(*) FROM bh_demo_catalog c
 LEFT JOIN bh_demo_products p ON p.n=c.n WHERE p.product_id IS NULL);
SET @bh_course_guard_sql = IF(@bh_course_missing_products=0,
 'SELECT 1 AS course_catalog_ready',
 'SELECT * FROM BANHANG_COURSE_SEED_CATALOG_INCOMPLETE');
PREPARE bh_guard FROM @bh_course_guard_sql;
EXECUTE bh_guard;
DEALLOCATE PREPARE bh_guard;

INSERT INTO tbl_product_variants(product_id,variant_code,price,is_active)
SELECT p.product_id,v.variant,p.base_price+v.extra,1
FROM bh_demo_products p CROSS JOIN (
 SELECT '128GB' AS variant,0 AS extra UNION ALL SELECT '256GB',2000000
 UNION ALL SELECT '512GB',5000000 UNION ALL SELECT '1TB',10000000
) v
WHERE p.is_phone=1 AND NOT EXISTS(
 SELECT 1 FROM tbl_product_variants pv
 WHERE pv.product_id=p.product_id AND pv.variant_code COLLATE utf8mb4_unicode_ci = v.variant COLLATE utf8mb4_unicode_ci
);

-- Fake email addresses do not receive messages; invalid hashes prevent login.
INSERT INTO tbl_dangky(tenkhachhang,email,diachi,matkhau,dienthoai)
SELECT CONCAT('[DEMO] Khách ',LPAD(s.n,2,'0')),
 CONCAT('banhang-demo-',LPAD(s.n,2,'0'),'@example.invalid'),
 '[DEMO] Địa chỉ giả, không giao hàng','!DEMO_LOGIN_DISABLED!','0000000000'
FROM bh_demo_nums s WHERE s.n<=20
AND NOT EXISTS (
 SELECT 1 FROM tbl_dangky u
 WHERE u.email COLLATE utf8mb4_unicode_ci = CONCAT('banhang-demo-',LPAD(s.n,2,'0'),'@example.invalid') COLLATE utf8mb4_unicode_ci
);
INSERT INTO bh_demo_customers(n,user_id,display_name)
SELECT s.n,u.id_dangky,u.tenkhachhang
FROM bh_demo_nums s JOIN tbl_dangky u
 ON u.email COLLATE utf8mb4_unicode_ci = CONCAT('banhang-demo-',LPAD(s.n,2,'0'),'@example.invalid') COLLATE utf8mb4_unicode_ci
WHERE s.n<=20;

-- Stable 1-3 item lines per order across the full course-project catalog.
INSERT INTO bh_demo_lines(n,line_no,product_id,product_name,variant_label,quantity,unit_price)
SELECT s.n,x.line_no,p.product_id,p.product_name,
 IF(p.is_phone=1,ELT(MOD(s.n+x.line_no,4)+1,'128GB','256GB','512GB','1TB'),'BASE'),
 IF(MOD(s.n+x.line_no,8)=0,2,1),
 IF(p.is_phone=1,v.price,p.base_price)
FROM bh_demo_nums s
JOIN (SELECT 1 AS line_no UNION ALL SELECT 2 UNION ALL SELECT 3) x
 ON x.line_no<=1+MOD(s.n,3)
JOIN bh_demo_products p ON p.n=1+MOD(s.n*7+x.line_no*5,50)
LEFT JOIN tbl_product_variants v ON v.product_id=p.product_id
 AND v.variant_code=ELT(MOD(s.n+x.line_no,4)+1,'128GB','256GB','512GB','1TB');

-- 240 orders over past 12-115 days; all data explicitly labelled DEMO.
-- Status pattern: 60 PENDING, 40 CONFIRMED, 20 PREPARING,
-- 40 SHIPPING, 40 COMPLETED, 40 CANCELLED. 80 simulated PAID.
INSERT INTO tbl_orders(
 order_code,user_id,customer_name,phone,delivery_address,note,total_amount,
 payment_method,payment_status,order_status,payment_review_status,payment_reported_at,
 customer_transfer_note,bank_reference,payment_verified_at,cod_paid_at,
 shipping_carrier,tracking_code,shipped_at,delivered_at,cancel_reason,created_at,updated_at
)
SELECT CONCAT('BHDEMO',LPAD(s.n,4,'0')),
 u.user_id,u.display_name,'0000000000','[DEMO] Không giao hàng',
 '[DEMO] Đơn giả lập - không thu tiền, không giao hàng',
 (SELECT SUM(l.quantity*l.unit_price) FROM bh_demo_lines l WHERE l.n=s.n),
 IF(MOD(s.n,12) IN (0,2,7,9,10,11),'BANK','COD'),
 IF(MOD(s.n,12) IN (6,7,10,11),'PAID','UNPAID'),
 CASE MOD(s.n,12) WHEN 0 THEN 'PENDING' WHEN 1 THEN 'PENDING' WHEN 2 THEN 'PENDING' WHEN 3 THEN 'CONFIRMED' WHEN 4 THEN 'PREPARING' WHEN 5 THEN 'SHIPPING' WHEN 6 THEN 'COMPLETED' WHEN 7 THEN 'COMPLETED' WHEN 8 THEN 'CANCELLED' WHEN 9 THEN 'CANCELLED' WHEN 10 THEN 'CONFIRMED' ELSE 'SHIPPING' END,
 CASE WHEN MOD(s.n,12)=2 THEN 'REPORTED' WHEN MOD(s.n,12) IN (7,10,11) THEN 'VERIFIED' ELSE 'NONE' END,
 IF(MOD(s.n,12)=2,DATE_ADD(DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),INTERVAL 30 MINUTE),NULL),
 IF(MOD(s.n,12)=2,'[DEMO] Báo chuyển khoản giả lập',NULL),
 IF(MOD(s.n,12) IN (7,10,11),CONCAT('DEMO-REF-',LPAD(s.n,5,'0')),NULL),
 IF(MOD(s.n,12) IN (7,10,11),DATE_ADD(DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),INTERVAL 1 DAY),NULL),
 IF(MOD(s.n,12)=6,DATE_ADD(DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),INTERVAL 4 DAY),NULL),
 IF(MOD(s.n,12) IN (5,6,7,11),'[DEMO] Vận chuyển giả lập',''),
 IF(MOD(s.n,12) IN (5,6,7,11),CONCAT('DEMO-TRACK-',LPAD(s.n,5,'0')),''),
 IF(MOD(s.n,12) IN (5,6,7,11),DATE_ADD(DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),INTERVAL 2 DAY),NULL),
 IF(MOD(s.n,12) IN (6,7),DATE_ADD(DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),INTERVAL 3 DAY),NULL),
 IF(MOD(s.n,12) IN (8,9),'[DEMO] Khách đổi ý',''),
 DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),
 DATE_ADD(DATE_SUB(NOW(), INTERVAL (12+MOD(s.n*7,104)) DAY),INTERVAL CASE
   WHEN MOD(s.n,12) IN (6,7) THEN 4 WHEN MOD(s.n,12) IN (5,6,7,11) THEN 3
   WHEN MOD(s.n,12) IN (8,9,4,10) THEN 2 WHEN MOD(s.n,12)=3 THEN 1
   ELSE 0 END DAY)
FROM bh_demo_nums s
JOIN bh_demo_customers u ON u.n=1+MOD(s.n*7,20)
WHERE NOT EXISTS(SELECT 1 FROM tbl_orders o WHERE o.order_code COLLATE utf8mb4_unicode_ci = CONCAT('BHDEMO',LPAD(s.n,4,'0')) COLLATE utf8mb4_unicode_ci);

-- On second import no order is considered fresh: no duplicated lines or stock.
INSERT INTO bh_demo_fresh(n,order_id)
SELECT s.n,o.id FROM bh_demo_nums s
JOIN bh_demo_customers u ON u.n=1+MOD(s.n*7,20)
JOIN tbl_orders o ON o.order_code COLLATE utf8mb4_unicode_ci = CONCAT('BHDEMO',LPAD(s.n,4,'0')) COLLATE utf8mb4_unicode_ci AND o.user_id=u.user_id
WHERE NOT EXISTS(SELECT 1 FROM tbl_order_items i WHERE i.order_id=o.id);

INSERT INTO tbl_order_items(order_id,product_id,product_name,variant_label,unit_price,quantity)
SELECT f.order_id,l.product_id,l.product_name,l.variant_label,l.unit_price,l.quantity
FROM bh_demo_fresh f JOIN bh_demo_lines l ON l.n=f.n;

-- Existing sample order item labels from older imports can also be upgraded.
-- Do not rewrite any real customer orders or historical paid amounts.
UPDATE tbl_order_items oi
JOIN tbl_orders o ON o.id=oi.order_id AND o.order_code LIKE 'BHDEMO%'
JOIN bh_demo_products p ON p.product_id=oi.product_id
SET oi.product_name=p.product_name
WHERE oi.product_name LIKE '[DEMO]%';

-- Only active orders reserve stock; cancelled demo orders reserve nothing.
INSERT INTO bh_demo_stock_need(product_id,units_required)
SELECT l.product_id,SUM(l.quantity)
FROM bh_demo_fresh f
JOIN tbl_orders o ON o.id=f.order_id AND o.order_status<>'CANCELLED'
JOIN bh_demo_lines l ON l.n=f.n
GROUP BY l.product_id;

SET @bh_demo_not_enough = (
 SELECT COUNT(*) FROM bh_demo_stock_need n
 JOIN tbl_sanpham p ON p.id_sanpham=n.product_id
 WHERE p.soluong < n.units_required
);
SET @bh_demo_guard_sql = IF(@bh_demo_not_enough=0,
 'SELECT 1 AS demo_stock_sufficient',
 'SELECT * FROM BANHANG_DEMO_STOP_INSUFFICIENT_STOCK');
PREPARE bh_guard FROM @bh_demo_guard_sql;
EXECUTE bh_guard;
DEALLOCATE PREPARE bh_guard;

-- Window sums provide deterministic before/after stock values per inserted item.
INSERT INTO tbl_inventory_movements(
 product_id,order_id,movement_type,delta,stock_before,stock_after,
 reason,actor_type,actor_id,created_at
)
SELECT l.product_id,f.order_id,'ORDER_DEDUCT',-l.quantity,
 p.soluong - COALESCE(SUM(l.quantity) OVER(
   PARTITION BY l.product_id ORDER BY l.n,l.line_no
   ROWS BETWEEN UNBOUNDED PRECEDING AND 1 PRECEDING),0),
 p.soluong - SUM(l.quantity) OVER(
   PARTITION BY l.product_id ORDER BY l.n,l.line_no
   ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW),
 '[DEMO] Xuất kho giả lập','SYSTEM',0,o.created_at
FROM bh_demo_fresh f
JOIN tbl_orders o ON o.id=f.order_id AND o.order_status<>'CANCELLED'
JOIN bh_demo_lines l ON l.n=f.n
JOIN tbl_sanpham p ON p.id_sanpham=l.product_id;

UPDATE tbl_sanpham p JOIN bh_demo_stock_need n ON n.product_id=p.id_sanpham
SET p.soluong=p.soluong-n.units_required;

-- Accurate status progression for demo timeline.
INSERT INTO tbl_order_status_history(
 order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT f.order_id,NULL,'PENDING','SYSTEM',0,'[DEMO] Đặt đơn giả lập',1,o.created_at
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id;
INSERT INTO tbl_order_status_history(
 order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT f.order_id,'PENDING','CONFIRMED','SYSTEM',0,'[DEMO] Đơn đã xác nhận',1,DATE_ADD(o.created_at,INTERVAL 1 DAY)
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.order_status IN ('CONFIRMED','PREPARING','SHIPPING','COMPLETED');
INSERT INTO tbl_order_status_history(
 order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT f.order_id,'CONFIRMED','PREPARING','SYSTEM',0,'[DEMO] Đơn đang chuẩn bị',1,DATE_ADD(o.created_at,INTERVAL 1 DAY)
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.order_status IN ('PREPARING','SHIPPING','COMPLETED');
INSERT INTO tbl_order_status_history(
 order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT f.order_id,'PREPARING','SHIPPING','SYSTEM',0,'[DEMO] Đơn đang giao',1,DATE_ADD(o.created_at,INTERVAL 2 DAY)
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.order_status IN ('SHIPPING','COMPLETED');
INSERT INTO tbl_order_status_history(
 order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT f.order_id,'SHIPPING','COMPLETED','SYSTEM',0,'[DEMO] Đã giao giả lập',1,DATE_ADD(o.created_at,INTERVAL 3 DAY)
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.order_status='COMPLETED';
INSERT INTO tbl_order_status_history(
 order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT f.order_id,'PENDING','CANCELLED','SYSTEM',0,'[DEMO] Đơn đã hủy; không giữ tồn kho',1,DATE_ADD(o.created_at,INTERVAL 2 DAY)
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.order_status='CANCELLED';

-- No bank details are seeded: demo BANK orders must NOT be paid by customers.
-- References/events marked [DEMO] and do not represent actual bank statements.
INSERT INTO tbl_payment_events(order_id,event_type,actor_type,actor_id,detail,reference_code,created_at)
SELECT f.order_id,'CUSTOMER_REPORTED','CUSTOMER',o.user_id,
 '[DEMO] Báo chuyển khoản giả lập, không có tiền thật',NULL,o.payment_reported_at
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.payment_review_status='REPORTED';
INSERT INTO tbl_payment_events(order_id,event_type,actor_type,actor_id,detail,reference_code,created_at)
SELECT f.order_id,'ADMIN_CONFIRMED','ADMIN',0,
 '[DEMO] Giả lập đối soát, không có giao dịch tiền thật',o.bank_reference,o.payment_verified_at
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.payment_method='BANK' AND o.payment_status='PAID';
INSERT INTO tbl_payment_events(order_id,event_type,actor_type,actor_id,detail,reference_code,created_at)
SELECT f.order_id,'ADMIN_COD_PAID','ADMIN',0,
 '[DEMO] Giả lập thu COD, không có tiền thật',NULL,o.cod_paid_at
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE o.payment_method='COD' AND o.payment_status='PAID';

INSERT INTO tbl_notifications(
 user_id,order_id,notification_type,dedup_key,title,message,link_url,is_read,created_at)
SELECT o.user_id,o.id,'ORDER_CREATED',CONCAT('demo_created:',o.id),
 '[DEMO] Đơn hàng giả lập',
 CONCAT('Đơn ',o.order_code,' chỉ dùng cho kiểm thử, không thu tiền/giao hàng.'),
 CONCAT('index.php?page=order&code=',o.order_code),1,o.created_at
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id;

-- 40 examples of cancellation requests: 20 pending, 20 declined.
INSERT INTO tbl_order_cancel_requests(
 order_id,user_id,reason,status,admin_note,created_at,resolved_at,resolved_by)
SELECT o.id,o.user_id,'[DEMO] Khách muốn hủy đơn',
 IF(MOD(f.n,24) IN (2,4),'PENDING','DECLINED'),
 IF(MOD(f.n,24) IN (14,16),'[DEMO] Yêu cầu mẫu đã bị từ chối',''),
 DATE_ADD(o.created_at,INTERVAL 1 DAY),
 IF(MOD(f.n,24) IN (14,16),DATE_ADD(o.created_at,INTERVAL 2 DAY),NULL),
 NULL
FROM bh_demo_fresh f JOIN tbl_orders o ON o.id=f.order_id
WHERE MOD(f.n,24) IN (2,4,14,16);

COMMIT;

SELECT 'Course catalog products' AS metric,COUNT(*) AS total FROM tbl_sanpham WHERE masp LIKE 'BH-TECH-P%'
UNION ALL SELECT 'Demo customers',COUNT(*) FROM tbl_dangky WHERE email LIKE 'banhang-demo-%@example.invalid'
UNION ALL SELECT 'Demo orders',COUNT(*) FROM tbl_orders WHERE order_code LIKE 'BHDEMO%'
UNION ALL SELECT 'Demo order items',COUNT(*) FROM tbl_order_items i JOIN tbl_orders o ON o.id=i.order_id WHERE o.order_code LIKE 'BHDEMO%'
UNION ALL SELECT 'Pending demo cancellation requests',COUNT(*) FROM tbl_order_cancel_requests c JOIN tbl_orders o ON o.id=c.order_id WHERE o.order_code LIKE 'BHDEMO%' AND c.status='PENDING';

DROP TEMPORARY TABLE IF EXISTS bh_demo_nums;
DROP TEMPORARY TABLE IF EXISTS bh_demo_catalog;
DROP TEMPORARY TABLE IF EXISTS bh_demo_products;
DROP TEMPORARY TABLE IF EXISTS bh_demo_customers;
DROP TEMPORARY TABLE IF EXISTS bh_demo_lines;
DROP TEMPORARY TABLE IF EXISTS bh_demo_fresh;
DROP TEMPORARY TABLE IF EXISTS bh_demo_stock_need;
