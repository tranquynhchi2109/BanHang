-- BANHANG.SQL: import into the target database selected in phpMyAdmin.
-- CLI example: mysql -D web_mysqli < banhang.sql
-- Back up the target database before import. This script never switches schemas.
-- Does NOT erase customer, product, category or old order rows.
-- Old v2_* tables are renamed only when no name collisions exist.
-- Single installation/migration file: all schema + guarded course demo data.
-- New empty web_mysqli / web_mysqli_demo: automatically seed simulated course data.
-- Existing database: schema only; never auto-add demo orders or change existing prices.
-- Optional explicit demo-only import into an existing DB: uncomment the next line.
-- SET @bh_seed_demo = 1;
-- Set @bh_seed_demo=0 before import for schema-only setup in any database.
-- No real customers, bank details, API secrets or shared administrator passwords.
SET NAMES utf8mb4;

SET @banhang_conflict = ((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_orders') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders') > 0) + ((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_order_items') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_order_items') > 0) + ((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_settings') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_settings') > 0) + ((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_login_attempts') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_login_attempts') > 0);
SET @banhang_guard = IF(@banhang_conflict > 0,'SELECT * FROM `BANHANG_STOP_DUAL_TABLES_BACKUP_AND_RECONCILE`','SELECT 1 AS safe_to_migrate');
PREPARE bh_guard FROM @banhang_guard; EXECUTE bh_guard; DEALLOCATE PREPARE bh_guard;

SET @bh_sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_orders') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders') = 0,'RENAME TABLE `v2_orders` TO `tbl_orders`','SELECT 1');
PREPARE bh_rename FROM @bh_sql; EXECUTE bh_rename; DEALLOCATE PREPARE bh_rename;
SET @bh_sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_order_items') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_order_items') = 0,'RENAME TABLE `v2_order_items` TO `tbl_order_items`','SELECT 1');
PREPARE bh_rename FROM @bh_sql; EXECUTE bh_rename; DEALLOCATE PREPARE bh_rename;
SET @bh_sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_settings') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_settings') = 0,'RENAME TABLE `v2_settings` TO `tbl_settings`','SELECT 1');
PREPARE bh_rename FROM @bh_sql; EXECUTE bh_rename; DEALLOCATE PREPARE bh_rename;
SET @bh_sql = IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='v2_login_attempts') > 0 AND (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_login_attempts') = 0,'RENAME TABLE `v2_login_attempts` TO `tbl_login_attempts`','SELECT 1');
PREPARE bh_rename FROM @bh_sql; EXECUTE bh_rename; DEALLOCATE PREPARE bh_rename;

-- Legacy schema: only CREATE when missing. Current records and indexes remain untouched.
CREATE TABLE IF NOT EXISTS `tbl_admin` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `admin_status` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_cart` (
  `id_cart` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `id_khachhang` int(11) NOT NULL,
  `code_cart` varchar(20) NOT NULL,
  `cart_status` int(11) NOT NULL DEFAULT 1,
  `cart_date` datetime NOT NULL DEFAULT current_timestamp(),
  `cart_payment` varchar(50) NOT NULL DEFAULT 'COD',
  `tongtien` double NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_cart_details` (
  `id_cart_details` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `code_cart` varchar(20) NOT NULL,
  `id_sanpham` int(11) NOT NULL,
  `soluongmua` int(11) NOT NULL,
  `dungluong` varchar(50) DEFAULT '128GB'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_dangky` (
  `id_dangky` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tenkhachhang` varchar(200) NOT NULL,
  `email` varchar(100) NOT NULL,
  `diachi` varchar(200) NOT NULL,
  `matkhau` varchar(100) NOT NULL,
  `dienthoai` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_danhmuc` (
  `id_danhmuc` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tendanhmuc` varchar(100) NOT NULL,
  `thutu` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_danhmucbaiviet` (
  `id_baiviet` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tendanhmuc_baiviet` varchar(255) NOT NULL,
  `thutu` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_lienhe` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `thongtinlienhe` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tbl_sanpham` (
  `id_sanpham` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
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

CREATE TABLE IF NOT EXISTS `tbl_tintuc` (
  `id_baiviet` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tenbaiviet` varchar(255) NOT NULL,
  `tomtat` text NOT NULL,
  `noidung` longtext NOT NULL,
  `hinhanh` varchar(255) NOT NULL,
  `ngaydang` datetime NOT NULL DEFAULT current_timestamp(),
  `trangthai` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order, payment and login schema.
CREATE TABLE IF NOT EXISTS tbl_orders (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_code VARCHAR(24) NOT NULL UNIQUE,
 user_id INT NOT NULL,
 customer_name VARCHAR(160) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 delivery_address VARCHAR(500) NOT NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 total_amount BIGINT UNSIGNED NOT NULL,
 payment_method ENUM('COD','BANK') NOT NULL DEFAULT 'COD',
 payment_status ENUM('UNPAID','PAID') NOT NULL DEFAULT 'UNPAID',
 order_status ENUM('PENDING','CONFIRMED','SHIPPING','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_user_created (user_id,created_at),
 INDEX idx_status_created (order_status,created_at),
 INDEX idx_payment_status (payment_status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS tbl_order_items (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 product_id INT NOT NULL,
 product_name VARCHAR(250) NOT NULL,
 variant_label VARCHAR(20) NOT NULL DEFAULT 'BASE',
 unit_price BIGINT UNSIGNED NOT NULL,
 quantity SMALLINT UNSIGNED NOT NULL,
 CONSTRAINT fk_banhang_item_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE CASCADE,
 INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @bh_variant_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_order_items' AND COLUMN_NAME='variant_label');
SET @bh_variant_sql=IF(@bh_variant_exists=0, 'ALTER TABLE tbl_order_items ADD COLUMN variant_label VARCHAR(20) NOT NULL DEFAULT ''BASE'' AFTER product_name','SELECT 1');
PREPARE bh_variant FROM @bh_variant_sql; EXECUTE bh_variant; DEALLOCATE PREPARE bh_variant;
CREATE TABLE IF NOT EXISTS tbl_settings (
 setting_key VARCHAR(60) NOT NULL PRIMARY KEY,
 setting_value VARCHAR(400) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS tbl_login_attempts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 key_hash CHAR(64) NOT NULL,
 attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_hash_time (key_hash,attempted_at),
 INDEX idx_attempt_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Single source of truth for confirmed per-capacity selling prices.
-- Non-phone products continue using tbl_sanpham.giasp directly.
-- Available stock is still shared at tbl_sanpham.soluong (not per capacity).
CREATE TABLE IF NOT EXISTS tbl_product_variants (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 product_id INT NOT NULL,
 variant_code VARCHAR(20) NOT NULL,
 price BIGINT UNSIGNED NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 UNIQUE KEY uniq_product_variant (product_id,variant_code),
 INDEX idx_product_active (product_id,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Seed real records for all four capacities at the EXACT prices
-- displayed by the former PHP frontend (not independently verified market prices).
-- Mirror BH_MODEL_CAPACITIES for seed data only. Never rewrite existing
-- prices, stock, disabled capacities or historical purchases on upgrade.
DROP TEMPORARY TABLE IF EXISTS bh_capacity_rules;
CREATE TEMPORARY TABLE bh_capacity_rules (
 model VARCHAR(100) COLLATE utf8mb4_unicode_ci PRIMARY KEY,
 codes VARCHAR(40) NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
INSERT INTO bh_capacity_rules(model,codes) VALUES
 ('iphone 12','128GB,256GB'),
 ('samsung galaxy s21','128GB,256GB'),
 ('samsung galaxy a16','128GB,256GB'),
 ('iphone 12 pro max','128GB,256GB,512GB'),
 ('iphone 13','128GB,256GB,512GB'),
 ('iphone 14','128GB,256GB,512GB'),
 ('iphone 14 plus','128GB,256GB,512GB'),
 ('iphone 15','128GB,256GB,512GB'),
 ('iphone 15 plus','128GB,256GB,512GB'),
 ('iphone 16','128GB,256GB,512GB'),
 ('iphone 16 plus','128GB,256GB,512GB'),
 ('samsung galaxy s24','128GB,256GB,512GB'),
 ('samsung galaxy s25','128GB,256GB,512GB'),
 ('iphone 17','256GB,512GB'),
 ('samsung galaxy z flip7','256GB,512GB'),
 ('oppo reno 14','256GB,512GB'),
 ('oppo reno14','256GB,512GB'),
 ('iphone 15 pro max','256GB,512GB,1TB'),
 ('iphone 16 pro max','256GB,512GB,1TB'),
 ('iphone 17 pro','256GB,512GB,1TB'),
 ('iphone 17 pro max','256GB,512GB,1TB'),
 ('samsung galaxy s24 ultra','256GB,512GB,1TB'),
 ('samsung galaxy z fold6','256GB,512GB,1TB'),
 ('samsung galaxy s10','128GB,512GB'),
 ('oppo a5x','128GB'),
 ('oppo a57','128GB'),
 ('oppo f19 pro+','128GB'),
 ('realme c35','128GB'),
 ('realme x','128GB'),
 ('realme xt','128GB'),
 ('vivo s1','128GB'),
 ('vivo x21','128GB');

-- Migrate a legacy product only when it has no capacity records at all.
INSERT IGNORE INTO tbl_product_variants (product_id,variant_code,price,is_active)
SELECT p.id_sanpham,
       cap.variant_code,
       CAST(p.giasp AS UNSIGNED) + cap.legacy_surcharge,
       1
FROM tbl_sanpham p
JOIN tbl_danhmuc c ON c.id_danhmuc=p.id_danhmuc
CROSS JOIN (
 SELECT '128GB' AS variant_code, 0 AS legacy_surcharge
 UNION ALL SELECT '256GB', 2000000
 UNION ALL SELECT '512GB', 5000000
 UNION ALL SELECT '1TB', 10000000
) AS cap
LEFT JOIN bh_capacity_rules r ON r.model=LOWER(TRIM(CONVERT(p.tensanpham USING utf8mb4))) COLLATE utf8mb4_unicode_ci
WHERE LOWER(c.tendanhmuc) LIKE '%điện thoại%' AND p.giasp>0
 AND (r.model IS NULL OR FIND_IN_SET(CONVERT(cap.variant_code USING utf8mb4) COLLATE utf8mb4_unicode_ci,r.codes)>0)
 -- A legacy demo SKU is renamed later in the seed. Resolve its real model
 -- there, before creating any prices for the placeholder name.
 AND NOT (COALESCE(@bh_seed_demo,0)=1 AND p.masp LIKE 'BH-DEMO-P%')
 AND NOT EXISTS (SELECT 1 FROM tbl_product_variants old WHERE old.product_id=p.id_sanpham);

INSERT IGNORE INTO tbl_settings(setting_key,setting_value) VALUES
 ('store_name','BanHang Tech Store'),('support_email',''),('bank_name','');
-- Seed defaults only when a key is absent; never overwrite Admin bank settings on re-import.
INSERT IGNORE INTO tbl_settings(setting_key,setting_value)
VALUES ('bank_id',''),('bank_account','');


-- Manually reconciled VietQR payments. Idempotent MariaDB 10.4+/MySQL 8 updates.
-- Never mark legacy/unverified orders PAID in the migration.
SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='payment_review_status');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN payment_review_status ENUM(''NONE'',''REPORTED'',''REJECTED'',''VERIFIED'') NOT NULL DEFAULT ''NONE''','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;
SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='payment_reported_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN payment_reported_at DATETIME NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;
SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='customer_transfer_note');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN customer_transfer_note VARCHAR(200) NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;
SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='bank_reference');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN bank_reference VARCHAR(120) NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;
SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='payment_verified_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN payment_verified_at DATETIME NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;
SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='payment_verified_by');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN payment_verified_by INT NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND INDEX_NAME='uniq_bank_reference');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_orders ADD UNIQUE KEY uniq_bank_reference (bank_reference)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

CREATE TABLE IF NOT EXISTS tbl_payment_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('CUSTOMER_REPORTED','ADMIN_CONFIRMED','ADMIN_REJECTED','ADMIN_EXPIRED','ADMIN_COD_PAID') NOT NULL,
  actor_type ENUM('CUSTOMER','ADMIN') NOT NULL,
  actor_id INT NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  reference_code VARCHAR(120) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_order_events (order_id,created_at),
  CONSTRAINT fk_banhang_payment_events_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extend tbl_payment_events.event_type safely for explicit COD cash confirmation.
SET @bh_pe_has_cod=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_payment_events' AND COLUMN_NAME='event_type' AND COLUMN_TYPE LIKE '%ADMIN_COD_PAID%');
SET @bh_pe_sql=IF(@bh_pe_has_cod=0,
  'ALTER TABLE tbl_payment_events MODIFY COLUMN event_type ENUM(''CUSTOMER_REPORTED'',''ADMIN_CONFIRMED'',''ADMIN_REJECTED'',''ADMIN_EXPIRED'',''ADMIN_COD_PAID'') NOT NULL',
  'SELECT 1');
PREPARE bh_pe FROM @bh_pe_sql; EXECUTE bh_pe; DEALLOCATE PREPARE bh_pe;

-- Order workflow & fulfillment upgrades (idempotent, preserves all existing rows and statuses).
SET @bh_has_preparing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='order_status' AND COLUMN_TYPE LIKE '%PREPARING%');
SET @bh_order_enum_sql=IF(@bh_has_preparing=0,
  'ALTER TABLE tbl_orders MODIFY COLUMN order_status ENUM(''PENDING'',''CONFIRMED'',''PREPARING'',''SHIPPING'',''COMPLETED'',''CANCELLED'') NOT NULL DEFAULT ''PENDING''',
  'SELECT 1');
PREPARE bh_enum FROM @bh_order_enum_sql; EXECUTE bh_enum; DEALLOCATE PREPARE bh_enum;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='admin_note');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN admin_note VARCHAR(500) NOT NULL DEFAULT ''''','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='customer_note');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN customer_note VARCHAR(500) NOT NULL DEFAULT ''''','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='shipping_carrier');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN shipping_carrier VARCHAR(100) NOT NULL DEFAULT ''''','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='tracking_code');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN tracking_code VARCHAR(100) NOT NULL DEFAULT ''''','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='shipped_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN shipped_at DATETIME NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='delivered_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN delivered_at DATETIME NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='cancel_reason');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN cancel_reason VARCHAR(300) NOT NULL DEFAULT ''''','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='cod_paid_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN cod_paid_at DATETIME NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND COLUMN_NAME='cod_verified_by');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_orders ADD COLUMN cod_verified_by INT NULL','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND INDEX_NAME='idx_review_created');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_orders ADD INDEX idx_review_created (payment_method,payment_review_status,created_at)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND INDEX_NAME='idx_orders_phone');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_orders ADD INDEX idx_orders_phone (phone)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

-- Customer notification center.
CREATE TABLE IF NOT EXISTS tbl_notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  order_id BIGINT UNSIGNED NULL,
  notification_type VARCHAR(40) NOT NULL,
  dedup_key VARCHAR(120) NULL,
  title VARCHAR(180) NOT NULL,
  message VARCHAR(600) NOT NULL,
  link_url VARCHAR(255) NOT NULL DEFAULT '',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  UNIQUE KEY uniq_notif_dedup (dedup_key),
  INDEX idx_user_read_created (user_id,is_read,created_at),
  INDEX idx_user_id_desc (user_id,id),
  CONSTRAINT fk_banhang_notif_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order status change history for accurate customer timeline and admin audit.
CREATE TABLE IF NOT EXISTS tbl_order_status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  from_status VARCHAR(30) NULL,
  to_status VARCHAR(30) NOT NULL,
  actor_type ENUM('CUSTOMER','ADMIN','SYSTEM') NOT NULL DEFAULT 'ADMIN',
  actor_id INT NOT NULL DEFAULT 0,
  note VARCHAR(500) NOT NULL DEFAULT '',
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_history_order_time (order_id,created_at),
  CONSTRAINT fk_banhang_history_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill initial status row for existing orders that do not have history yet.
INSERT INTO tbl_order_status_history (order_id,from_status,to_status,actor_type,actor_id,note,is_public,created_at)
SELECT o.id, NULL, o.order_status, 'SYSTEM', 0, 'Khởi tạo lịch sử trạng thái từ dữ liệu hiện có.', 1, o.created_at
FROM tbl_orders o
WHERE NOT EXISTS (SELECT 1 FROM tbl_order_status_history h WHERE h.order_id = o.id);

-- Optional SMTP email outbox (never blocks order transactions when SMTP is unconfigured).
CREATE TABLE IF NOT EXISTS tbl_email_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NULL,
  user_id INT NULL,
  recipient_email VARCHAR(160) NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  dedup_key VARCHAR(120) NULL,
  subject VARCHAR(200) NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  body_text TEXT NOT NULL,
  status ENUM('PENDING','PROCESSING','SENT','FAILED','SKIPPED') NOT NULL DEFAULT 'PENDING',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(500) NOT NULL DEFAULT '',
  claimed_at DATETIME NULL,
  claim_token VARCHAR(40) NULL,
  next_retry_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  UNIQUE KEY uniq_email_dedup (dedup_key),
  INDEX idx_outbox_status_created (status,created_at),
  INDEX idx_outbox_claim (status,claimed_at),
  INDEX idx_outbox_retry (status,attempts,next_retry_at),
  CONSTRAINT fk_banhang_outbox_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Idempotent email outbox upgrades for atomic claiming & controlled retry.
SET @bh_outbox_has_proc=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_email_outbox' AND COLUMN_NAME='status' AND COLUMN_TYPE LIKE '%PROCESSING%');
SET @bh_outbox_enum_sql=IF(@bh_outbox_has_proc=0,
  'ALTER TABLE tbl_email_outbox MODIFY COLUMN status ENUM(''PENDING'',''PROCESSING'',''SENT'',''FAILED'',''SKIPPED'') NOT NULL DEFAULT ''PENDING''',
  'SELECT 1');
PREPARE bh_ob_enum FROM @bh_outbox_enum_sql; EXECUTE bh_ob_enum; DEALLOCATE PREPARE bh_ob_enum;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_email_outbox' AND COLUMN_NAME='claimed_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_email_outbox ADD COLUMN claimed_at DATETIME NULL AFTER last_error','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_email_outbox' AND COLUMN_NAME='claim_token');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_email_outbox ADD COLUMN claim_token VARCHAR(40) NULL AFTER claimed_at','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_missing=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_email_outbox' AND COLUMN_NAME='next_retry_at');
SET @bh_add_col=IF(@bh_missing=0,'ALTER TABLE tbl_email_outbox ADD COLUMN next_retry_at DATETIME NULL AFTER claim_token','SELECT 1');
PREPARE bh_alter FROM @bh_add_col; EXECUTE bh_alter; DEALLOCATE PREPARE bh_alter;

SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_email_outbox' AND INDEX_NAME='idx_outbox_claim');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_email_outbox ADD INDEX idx_outbox_claim (status,claimed_at)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_email_outbox' AND INDEX_NAME='idx_outbox_retry');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_email_outbox ADD INDEX idx_outbox_retry (status,attempts,next_retry_at)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

-- Immutable per-order VietQR payment snapshot (new BANK orders freeze recipient details at checkout).
-- Existing legacy orders without a snapshot are NOT backfilled with current settings.
CREATE TABLE IF NOT EXISTS tbl_order_payment_details (
  order_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  bank_id VARCHAR(20) NOT NULL,
  bank_account VARCHAR(30) NOT NULL,
  bank_account_name VARCHAR(160) NOT NULL DEFAULT '',
  expected_amount BIGINT UNSIGNED NOT NULL,
  transfer_content VARCHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_banhang_payment_details_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Customer-initiated cancellation requests requiring an administrator's review.
-- The unique order_id prevents repeated form submissions from creating duplicate requests.
CREATE TABLE IF NOT EXISTS tbl_order_cancel_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  user_id INT NOT NULL,
  reason VARCHAR(300) NOT NULL,
  status ENUM('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  admin_note VARCHAR(300) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  resolved_by INT NULL,
  UNIQUE KEY uniq_cancel_request_order (order_id),
  INDEX idx_cancel_status_time (status,created_at),
  CONSTRAINT fk_banhang_cancel_request_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inventory movement ledger (shared product-level stock at tbl_sanpham.soluong).
CREATE TABLE IF NOT EXISTS tbl_inventory_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  order_id BIGINT UNSIGNED NULL,
  movement_type ENUM('INITIAL','ADJUSTMENT','ORDER_DEDUCT','ORDER_CANCEL_RESTORE') NOT NULL,
  delta INT NOT NULL,
  stock_before INT NOT NULL,
  stock_after INT NOT NULL,
  reason VARCHAR(300) NOT NULL DEFAULT '',
  actor_type ENUM('CUSTOMER','ADMIN','SYSTEM') NOT NULL DEFAULT 'ADMIN',
  actor_id INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_inv_product_time (product_id,created_at),
  INDEX idx_inv_order (order_id),
  CONSTRAINT fk_banhang_inv_order FOREIGN KEY (order_id) REFERENCES tbl_orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Indexes to support revenue reporting by actual verification timestamps.
SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND INDEX_NAME='idx_orders_bank_verified');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_orders ADD INDEX idx_orders_bank_verified (payment_method,payment_status,payment_verified_at)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

SET @bh_index_exists=(SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_orders' AND INDEX_NAME='idx_orders_cod_paid');
SET @bh_index_sql=IF(@bh_index_exists=0,
  'ALTER TABLE tbl_orders ADD INDEX idx_orders_cod_paid (payment_method,payment_status,cod_paid_at)','SELECT 1');
PREPARE bh_idx FROM @bh_index_sql; EXECUTE bh_idx; DEALLOCATE PREPARE bh_idx;

SELECT 'tbl_sanpham' AS bang,COUNT(*) AS so_dong FROM tbl_sanpham
UNION ALL SELECT 'tbl_orders',COUNT(*) FROM tbl_orders
UNION ALL SELECT 'tbl_order_items',COUNT(*) FROM tbl_order_items
UNION ALL SELECT 'tbl_product_variants',COUNT(*) FROM tbl_product_variants
UNION ALL SELECT 'tbl_order_payment_details',COUNT(*) FROM tbl_order_payment_details
UNION ALL SELECT 'tbl_inventory_movements',COUNT(*) FROM tbl_inventory_movements
UNION ALL SELECT 'tbl_notifications',COUNT(*) FROM tbl_notifications
UNION ALL SELECT 'tbl_order_status_history',COUNT(*) FROM tbl_order_status_history
UNION ALL SELECT 'tbl_order_cancel_requests',COUNT(*) FROM tbl_order_cancel_requests
UNION ALL SELECT 'tbl_email_outbox',COUNT(*) FROM tbl_email_outbox;
SELECT setting_key, CASE WHEN setting_value='' THEN 'not configured' ELSE 'configured' END AS status FROM tbl_settings WHERE setting_key IN ('bank_id','bank_account');

-- Customer support and bounded optional AI usage.
CREATE TABLE IF NOT EXISTS tbl_support_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('OPEN','ANSWERED','CLOSED') NOT NULL DEFAULT 'OPEN',
    closed_at DATETIME NULL,
    rating TINYINT UNSIGNED NULL,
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

-- Idempotent support lifecycle upgrade, preserving existing messages and tickets.
SET @bh_support_type=(SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_support_requests' AND COLUMN_NAME='status');
SET @bh_sql=IF(LOCATE('CLOSED',UPPER(@bh_support_type))=0,'ALTER TABLE tbl_support_requests MODIFY status ENUM(''OPEN'',''ANSWERED'',''CLOSED'') NOT NULL DEFAULT ''OPEN''','SELECT 1');
PREPARE bh_support_alter FROM @bh_sql; EXECUTE bh_support_alter; DEALLOCATE PREPARE bh_support_alter;
SET @bh_sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_support_requests' AND COLUMN_NAME='closed_at')=0,'ALTER TABLE tbl_support_requests ADD COLUMN closed_at DATETIME NULL','SELECT 1');
PREPARE bh_support_alter FROM @bh_sql; EXECUTE bh_support_alter; DEALLOCATE PREPARE bh_support_alter;
SET @bh_sql=IF((SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_support_requests' AND COLUMN_NAME='rating')=0,'ALTER TABLE tbl_support_requests ADD COLUMN rating TINYINT UNSIGNED NULL','SELECT 1');
PREPARE bh_support_alter FROM @bh_sql; EXECUTE bh_support_alter; DEALLOCATE PREPARE bh_support_alter;

-- ===== Guarded local course demo: 50 products, 240 orders =====
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Legacy XAMPP tables may have utf8mb4_general_ci even when new tables
-- use utf8mb4_unicode_ci. Always normalize both sides of textual joins
-- explicitly; changing a whole customer database's collation is unsafe.
-- Default only for a fresh local/course database; explicit opt-in is required otherwise.
SET @bh_demo_enabled = IF(@bh_seed_demo IS NULL,
 DATABASE() IN ('web_mysqli','web_mysqli_demo')
 AND (SELECT COUNT(*) FROM tbl_sanpham)=0
 AND (SELECT COUNT(*) FROM tbl_orders)=0
 AND (SELECT COUNT(*) FROM tbl_dangky)=0
 AND (SELECT COUNT(*) FROM tbl_admin)=0,
 @bh_seed_demo=1);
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
WHERE @bh_demo_enabled=1 AND 1+a.n+10*b.n+100*c.n<=240;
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
DELETE FROM bh_demo_catalog WHERE @bh_demo_enabled<>1;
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
WHERE @bh_demo_enabled=1 AND p.masp LIKE 'BH-DEMO-P%'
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
 WHEN 3 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Chip (dòng máy): Exynos 2400 / Snapdragon 8 Gen 3 for Galaxy'
 WHEN 4 THEN 'Chip: Snapdragon 8 Elite for Galaxy<br>Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C'
 WHEN 5 THEN 'Chip: MediaTek Dimensity 8350<br>Màn hình: AMOLED 6,59 inch, 120 Hz<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 80 W<br>Camera: Camera chính 50 MP, camera tele 50 MP'
 WHEN 6 THEN 'Kiểu máy: Điện thoại gập vỏ sò<br>Màn hình: 6,9 inch bên trong; 4,1 inch bên ngoài<br>Camera: 50 MP chính, 12 MP góc rộng<br>Pin: 4300 mAh<br>Kết nối: 5G, USB-C'
 WHEN 7 THEN 'CPU: AMD Ryzen 7 7435HS<br>GPU: NVIDIA GeForce RTX 2050 4GB<br>RAM (dòng máy): 16 GB (FA506NFR-HN113W)<br>SSD (dòng máy): 512 GB (FA506NFR-HN113W)<br>Màn hình (dòng máy): 15,6 inch Full HD 144 Hz (FA506NFR-HN113W)'
 WHEN 8 THEN 'Kiểu máy: Laptop văn phòng<br>CPU (dòng máy): AMD Ryzen 3 7320U / Ryzen 5 7520U (E1504F)<br>RAM (dòng máy): 8 GB LPDDR5 (E1504FA-AS54-S)<br>SSD (dòng máy): 512 GB M.2 NVMe PCIe (E1504F)<br>GPU (dòng máy): AMD Radeon Graphics (E1504F)<br>Màn hình (dòng máy): 15,6 inch Full HD, LCD hoặc OLED (E1504F)'
 WHEN 9 THEN 'CPU: Intel Core i5-1334U<br>RAM (dòng máy): 16 GB (N5I5530W1)<br>SSD (dòng máy): 512 GB (N5I5530W1)<br>Màn hình (dòng máy): 15,6 inch Full HD 120 Hz (N5I5530W1)'
 WHEN 10 THEN 'CPU: Intel Core i7-1355U<br>RAM (dòng máy): 16 GB (71058806)<br>SSD (dòng máy): 512 GB (71058806)<br>Màn hình (dòng máy): 14 inch Full HD (71058806)'
 WHEN 11 THEN 'Kiểu máy: Tai nghe true wireless dạng mở<br>Chip: Apple H2<br>Chống ồn: ANC, chế độ xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Kết nối: Bluetooth'
 WHEN 12 THEN 'Kiểu máy: Tai nghe true wireless in-ear<br>Chip: Apple H2<br>Chống ồn: ANC, xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Tính năng: Theo dõi nhịp tim khi tập luyện'
 WHEN 13 THEN 'Cổng kết nối: USB-C<br>Kiểu máy: Củ sạc<br>Tương thích: Thiết bị hỗ trợ sạc USB-C'
 WHEN 14 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại Samsung theo model ốp'
 WHEN 15 THEN 'Pin: 20000 mAh<br>Kiểu máy: Pin dự phòng<br>Công suất tối đa: 20 W<br>Cổng kết nối: 3 cổng USB'
 WHEN 16 THEN 'Kiểu máy: Giá đỡ<br>Tương thích: Điện thoại di động'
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
 WHEN 30 THEN 'Màn hình: 6,1 inch Dynamic AMOLED<br>Camera: Ba camera sau<br>Pin: 3400 mAh<br>Chip (dòng máy): Exynos 9820 / Snapdragon 855'
 WHEN 31 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Chip (dòng máy): Exynos 2100 / Snapdragon 888'
 WHEN 32 THEN 'Màn hình: 6,7 inch Super AMOLED, 90 Hz<br>Camera: 50 MP chính<br>Pin: 5000 mAh<br>Sạc: 25 W<br>Kết nối (dòng máy): 4G / 5G'
 WHEN 33 THEN 'Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 7,6 inch bên trong, 6,3 inch bên ngoài<br>Pin: 4400 mAh<br>Kết nối: 5G, USB-C<br>Tính năng: Hỗ trợ S Pen Fold Edition'
 WHEN 34 THEN 'Màn hình: 6,67 inch LCD<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 45 W<br>Chip (dòng máy): Snapdragon 6s 4G Gen 1 (bản 4G)<br>Kết nối (dòng máy): 4G (bản Việt Nam)'
 WHEN 35 THEN 'CPU: Intel Core i7-1255U<br>RAM (dòng máy): 16 GB (N3520-i7U165W11BLU-FP)<br>SSD (dòng máy): 512 GB (N3520-i7U165W11BLU-FP)<br>Màn hình (dòng máy): 15,6 inch Full HD 120 Hz (N3520-i7U165W11BLU-FP)'
 WHEN 36 THEN 'Kiểu máy: Đồng hồ thông minh<br>Màn hình: Super AMOLED<br>Kết nối: Bluetooth; LTE tùy phiên bản<br>Kích thước (dòng máy): 40 hoặc 44 mm'
 WHEN 37 THEN 'Màn hình: 1,6 inch AMOLED<br>Kiểu máy: Vòng đeo theo dõi vận động<br>Kết nối: Bluetooth<br>Tính năng: Theo dõi luyện tập, giấc ngủ, thông báo'
 WHEN 38 THEN 'Chất liệu: Silicone<br>Kiểu máy: Dây thay thế<br>Tương thích: Đồng hồ có chốt dây tương thích'
 WHEN 39 THEN 'Kiểu máy: Củ sạc<br>Tương thích: Thiết bị Samsung tương thích'
 WHEN 40 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: Thiết bị USB-C'
 WHEN 41 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: iPhone phù hợp đầu cắm<br>Cổng kết nối (dòng máy): Lightning / USB-C'
 WHEN 42 THEN 'Kiểu máy: Cáp sạc USB-C<br>Tương thích: iPhone 15 và 16'
 WHEN 43 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone đúng model'
 WHEN 44 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone 17'
 WHEN 45 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại đúng kích thước'
 WHEN 46 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: iPhone tương thích'
 WHEN 47 THEN 'Kiểu máy: Bộ sạc USB-C<br>Tương thích: Thiết bị Samsung USB-C'
 WHEN 48 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị Samsung tương thích'
 WHEN 49 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị OPPO tương thích'
 WHEN 50 THEN 'Kiểu máy: Ốp bảo vệ trong suốt<br>Tương thích: Điện thoại đúng model'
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
WHERE @bh_demo_enabled=1 AND d.tendanhmuc COLLATE utf8mb4_unicode_ci IN
  ('[DEMO] Điện thoại','[DEMO] Laptop','[DEMO] Âm thanh','[DEMO] Phụ kiện')
AND NOT EXISTS (
  SELECT 1 FROM tbl_sanpham p WHERE p.id_danhmuc=d.id_danhmuc
);

INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc)
SELECT c.title,c.sku,c.demo_price,120,c.image_file,
 CASE c.n
 WHEN 1 THEN 'Chip: Apple A16 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP chính, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 2 THEN 'Chip: Apple A18<br>Màn hình: 6,1 inch OLED Super Retina XDR<br>Camera: 48 MP Fusion, 12 MP góc rộng<br>Cổng kết nối: USB-C<br>Kết nối: 5G'
 WHEN 3 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Chip (dòng máy): Exynos 2400 / Snapdragon 8 Gen 3 for Galaxy'
 WHEN 4 THEN 'Chip: Snapdragon 8 Elite for Galaxy<br>Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 50 MP chính, 12 MP góc rộng, 10 MP tele<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C'
 WHEN 5 THEN 'Chip: MediaTek Dimensity 8350<br>Màn hình: AMOLED 6,59 inch, 120 Hz<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 80 W<br>Camera: Camera chính 50 MP, camera tele 50 MP'
 WHEN 6 THEN 'Kiểu máy: Điện thoại gập vỏ sò<br>Màn hình: 6,9 inch bên trong; 4,1 inch bên ngoài<br>Camera: 50 MP chính, 12 MP góc rộng<br>Pin: 4300 mAh<br>Kết nối: 5G, USB-C'
 WHEN 7 THEN 'CPU: AMD Ryzen 7 7435HS<br>GPU: NVIDIA GeForce RTX 2050 4GB<br>RAM (dòng máy): 16 GB (FA506NFR-HN113W)<br>SSD (dòng máy): 512 GB (FA506NFR-HN113W)<br>Màn hình (dòng máy): 15,6 inch Full HD 144 Hz (FA506NFR-HN113W)'
 WHEN 8 THEN 'Kiểu máy: Laptop văn phòng<br>CPU (dòng máy): AMD Ryzen 3 7320U / Ryzen 5 7520U (E1504F)<br>RAM (dòng máy): 8 GB LPDDR5 (E1504FA-AS54-S)<br>SSD (dòng máy): 512 GB M.2 NVMe PCIe (E1504F)<br>GPU (dòng máy): AMD Radeon Graphics (E1504F)<br>Màn hình (dòng máy): 15,6 inch Full HD, LCD hoặc OLED (E1504F)'
 WHEN 9 THEN 'CPU: Intel Core i5-1334U<br>RAM (dòng máy): 16 GB (N5I5530W1)<br>SSD (dòng máy): 512 GB (N5I5530W1)<br>Màn hình (dòng máy): 15,6 inch Full HD 120 Hz (N5I5530W1)'
 WHEN 10 THEN 'CPU: Intel Core i7-1355U<br>RAM (dòng máy): 16 GB (71058806)<br>SSD (dòng máy): 512 GB (71058806)<br>Màn hình (dòng máy): 14 inch Full HD (71058806)'
 WHEN 11 THEN 'Kiểu máy: Tai nghe true wireless dạng mở<br>Chip: Apple H2<br>Chống ồn: ANC, chế độ xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Kết nối: Bluetooth'
 WHEN 12 THEN 'Kiểu máy: Tai nghe true wireless in-ear<br>Chip: Apple H2<br>Chống ồn: ANC, xuyên âm<br>Cổng kết nối: Hộp sạc USB-C<br>Tính năng: Theo dõi nhịp tim khi tập luyện'
 WHEN 13 THEN 'Cổng kết nối: USB-C<br>Kiểu máy: Củ sạc<br>Tương thích: Thiết bị hỗ trợ sạc USB-C'
 WHEN 14 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại Samsung theo model ốp'
 WHEN 15 THEN 'Pin: 20000 mAh<br>Kiểu máy: Pin dự phòng<br>Công suất tối đa: 20 W<br>Cổng kết nối: 3 cổng USB'
 WHEN 16 THEN 'Kiểu máy: Giá đỡ<br>Tương thích: Điện thoại di động'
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
 WHEN 30 THEN 'Màn hình: 6,1 inch Dynamic AMOLED<br>Camera: Ba camera sau<br>Pin: 3400 mAh<br>Chip (dòng máy): Exynos 9820 / Snapdragon 855'
 WHEN 31 THEN 'Màn hình: 6,2 inch Dynamic AMOLED 2X, 120 Hz<br>Pin: 4000 mAh<br>Kết nối: 5G, USB-C<br>Chip (dòng máy): Exynos 2100 / Snapdragon 888'
 WHEN 32 THEN 'Màn hình: 6,7 inch Super AMOLED, 90 Hz<br>Camera: 50 MP chính<br>Pin: 5000 mAh<br>Sạc: 25 W<br>Kết nối (dòng máy): 4G / 5G'
 WHEN 33 THEN 'Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 7,6 inch bên trong, 6,3 inch bên ngoài<br>Pin: 4400 mAh<br>Kết nối: 5G, USB-C<br>Tính năng: Hỗ trợ S Pen Fold Edition'
 WHEN 34 THEN 'Màn hình: 6,67 inch LCD<br>Pin: 6000 mAh<br>Sạc: SUPERVOOC 45 W<br>Chip (dòng máy): Snapdragon 6s 4G Gen 1 (bản 4G)<br>Kết nối (dòng máy): 4G (bản Việt Nam)'
 WHEN 35 THEN 'CPU: Intel Core i7-1255U<br>RAM (dòng máy): 16 GB (N3520-i7U165W11BLU-FP)<br>SSD (dòng máy): 512 GB (N3520-i7U165W11BLU-FP)<br>Màn hình (dòng máy): 15,6 inch Full HD 120 Hz (N3520-i7U165W11BLU-FP)'
 WHEN 36 THEN 'Kiểu máy: Đồng hồ thông minh<br>Màn hình: Super AMOLED<br>Kết nối: Bluetooth; LTE tùy phiên bản<br>Kích thước (dòng máy): 40 hoặc 44 mm'
 WHEN 37 THEN 'Màn hình: 1,6 inch AMOLED<br>Kiểu máy: Vòng đeo theo dõi vận động<br>Kết nối: Bluetooth<br>Tính năng: Theo dõi luyện tập, giấc ngủ, thông báo'
 WHEN 38 THEN 'Chất liệu: Silicone<br>Kiểu máy: Dây thay thế<br>Tương thích: Đồng hồ có chốt dây tương thích'
 WHEN 39 THEN 'Kiểu máy: Củ sạc<br>Tương thích: Thiết bị Samsung tương thích'
 WHEN 40 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: Thiết bị USB-C'
 WHEN 41 THEN 'Kiểu máy: Cáp sạc<br>Tương thích: iPhone phù hợp đầu cắm<br>Cổng kết nối (dòng máy): Lightning / USB-C'
 WHEN 42 THEN 'Kiểu máy: Cáp sạc USB-C<br>Tương thích: iPhone 15 và 16'
 WHEN 43 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone đúng model'
 WHEN 44 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: iPhone 17'
 WHEN 45 THEN 'Kiểu máy: Ốp bảo vệ<br>Tương thích: Điện thoại đúng kích thước'
 WHEN 46 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: iPhone tương thích'
 WHEN 47 THEN 'Kiểu máy: Bộ sạc USB-C<br>Tương thích: Thiết bị Samsung USB-C'
 WHEN 48 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị Samsung tương thích'
 WHEN 49 THEN 'Kiểu máy: Bộ sạc và cáp<br>Tương thích: Thiết bị OPPO tương thích'
 WHEN 50 THEN 'Kiểu máy: Ốp bảo vệ trong suốt<br>Tương thích: Điện thoại đúng model'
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
LEFT JOIN bh_capacity_rules r ON r.model=LOWER(TRIM(CONVERT(p.product_name USING utf8mb4))) COLLATE utf8mb4_unicode_ci
WHERE p.is_phone=1 AND (r.model IS NULL OR FIND_IN_SET(CONVERT(v.variant USING utf8mb4) COLLATE utf8mb4_unicode_ci,r.codes)>0)
AND NOT EXISTS(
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
 IF(p.is_phone=1,v.variant_code,'BASE'),
 IF(MOD(s.n+x.line_no,8)=0,2,1),
 IF(p.is_phone=1,v.price,p.base_price)
FROM bh_demo_nums s
JOIN (SELECT 1 AS line_no UNION ALL SELECT 2 UNION ALL SELECT 3) x
 ON x.line_no<=1+MOD(s.n,3)
JOIN bh_demo_products p ON p.n=1+MOD(s.n*7+x.line_no*5,50)
LEFT JOIN bh_capacity_rules r ON r.model=LOWER(TRIM(CONVERT(p.product_name USING utf8mb4))) COLLATE utf8mb4_unicode_ci
LEFT JOIN tbl_product_variants v ON v.product_id=p.product_id
 AND v.variant_code=(
   SELECT vv.variant_code FROM tbl_product_variants vv
   WHERE vv.product_id=p.product_id AND vv.is_active=1 AND vv.price>0
     AND (r.model IS NULL OR FIND_IN_SET(CONVERT(vv.variant_code USING utf8mb4) COLLATE utf8mb4_unicode_ci,r.codes)>0)
   ORDER BY MOD(FIELD(vv.variant_code,'128GB','256GB','512GB','1TB')+s.n+x.line_no,4),vv.id LIMIT 1
 );
DROP TEMPORARY TABLE IF EXISTS bh_capacity_rules;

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


-- Remaining 30 catalog SKUs (6 baseline + 24 expansion). Stable SKUs, new rows only.
-- Image assets are downloaded by deploy/catalog-download.php when needed.
DROP TEMPORARY TABLE IF EXISTS bh_extra_catalog;
DROP TEMPORARY TABLE IF EXISTS bh_extra_variants;
CREATE TEMPORARY TABLE bh_extra_catalog(
 sku VARCHAR(100) PRIMARY KEY,title VARCHAR(250),category VARCHAR(100),price BIGINT,
 stock INT,image_file VARCHAR(255),summary TEXT,description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO bh_extra_catalog VALUES
('IP15PM','iPhone 15 Pro Max','Điện thoại',29990000,15,'iphone15.jpg','Chip: Apple A17 Pro<br>Màn hình: 6,7 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: 48 MP chính, 12 MP góc rộng, 12 MP tele 5x<br>Cổng kết nối: USB-C<br>Kết nối: 5G','iPhone 15 Pro Max kết hợp khung titan với màn hình OLED 6,7 inch và chip A17 Pro. Camera tele 5x giúp mở rộng lựa chọn góc chụp ở khoảng cách xa.'),
('SSS24U','Samsung Galaxy S24 Ultra','Điện thoại',27500000,6,'s24ultra.jpg','Chip: Snapdragon 8 Gen 3 for Galaxy<br>Màn hình: 6,8 inch Dynamic AMOLED 2X, 120 Hz<br>Camera: 200 MP chính; camera tele 3x và 5x<br>Pin: 5000 mAh<br>Tính năng: S Pen<br>Kết nối: 5G, USB-C','Galaxy S24 Ultra nổi bật với màn hình Dynamic AMOLED 2X 6,8 inch và bút S Pen tích hợp. Camera chính 200 MP cùng các ống kính tele hỗ trợ chụp ảnh với nhiều tiêu cự.'),
('MBA2024','MacBook Air M3 13 inch','Laptop',26990000,6,'macbookm3.jpg','Chip: Apple M3 8 nhân<br>RAM: 8GB<br>SSD: 256GB<br>Màn hình: 13,6 inch Liquid Retina<br>Trọng lượng: 1,24 kg<br>Cổng kết nối: MagSafe 3, Thunderbolt/USB 4','MacBook Air M3 13 inch mang thiết kế mỏng nhẹ, không quạt và màn hình Liquid Retina 13,6 inch. Chip Apple M3 đáp ứng nhu cầu học tập, văn phòng và lập trình trong môi trường làm việc linh hoạt.'),
('ROG16','Laptop ASUS ROG Strix G16','Laptop',32500000,3,'asusrog.jpg','CPU: Intel Core i7-13650HX<br>GPU: NVIDIA GeForce RTX 4060 8GB<br>RAM (dòng máy): 16 GB (N4156W) / 32 GB (N3515W)<br>SSD (dòng máy): 512 GB (N4156W) / 1 TB (N3515W)<br>Màn hình (dòng máy): 16 inch FHD+ 165 Hz (N3515W) / WQXGA 240 Hz (N4156W)','ASUS ROG Strix G16 kết hợp màn hình 16 inch với card đồ họa rời, hướng đến game và công việc sáng tạo. Không gian hiển thị rộng phù hợp giải trí và xử lý nhiều ứng dụng.'),
('SNXM5','Tai nghe Sony WH-1000XM5','Tai nghe & Loa',6490000,17,'sonyxm5.jpg','Kiểu máy: Tai nghe chụp tai<br>Chống ồn: ANC<br>Pin: Tối đa 30 giờ khi bật chống ồn<br>Kết nối: Bluetooth 5.2<br>Cổng kết nối: USB-C, 3,5 mm','Sony WH-1000XM5 sở hữu thiết kế chụp tai với công nghệ chống ồn chủ động. Kết nối Bluetooth và thời lượng pin lên đến 30 giờ khi bật chống ồn phù hợp nghe nhạc trong những chuyến đi.'),
('AK20K','Sạc dự phòng Anker 20000mAh','Phụ kiện điện tử',1150000,25,'anker20k.jpg','Pin: 20000 mAh<br>Sạc: 30 W Power Delivery<br>Cổng kết nối: USB-C, USB-A','Pin dự phòng Anker dung lượng 20.000 mAh hỗ trợ bổ sung nguồn điện khi di chuyển. Các kết nối USB-C và USB-A mang đến sự linh hoạt khi sử dụng với thiết bị tương thích.'),
('BH-EXT-78','MacBook Pro 14 inch M1 Pro – Space Gray','Laptop',25990000,18,'bh-ext-78.webp','Chip: Apple M1 Pro<br>Màn hình: 14,2 inch Liquid Retina XDR 3024 × 1964, ProMotion 120 Hz<br>Cổng kết nối: MagSafe 3, Thunderbolt 4, HDMI, SDXC<br>CPU (dòng máy): M1 Pro 8 hoặc 10 nhân<br>GPU (dòng máy): 14 hoặc 16 nhân<br>RAM (dòng máy): 16 hoặc 32 GB bộ nhớ hợp nhất<br>SSD (dòng máy): 512 GB / 1 TB / 2 TB / 4 TB / 8 TB<br>Pin: 70 Wh','MacBook Pro 14 inch M1 Pro kết hợp chip Apple M1 Pro và màn hình Liquid Retina XDR. Hệ thống cổng kết nối đa dạng thuận tiện cho công việc sáng tạo, lập trình và xử lý nhiều ứng dụng.'),
('BH-EXT-79','ASUS Zenbook Pro Duo','Laptop',23990000,13,'bh-ext-79.webp','Kiểu máy: Laptop hai màn hình<br>Tính năng: ScreenPad Plus<br>Màn hình (dòng máy): 15,6 inch OLED 4K cảm ứng (UX581)','ASUS Zenbook Pro Duo nổi bật với thiết kế hai màn hình và ScreenPad Plus. Không gian hiển thị bổ sung giúp bố trí công cụ, tài liệu và ứng dụng linh hoạt khi sáng tạo nội dung.'),
('BH-EXT-80','Huawei MateBook X Pro','Laptop',19990000,16,'bh-ext-80.webp','Kiểu máy: Laptop mỏng nhẹ','Huawei MateBook X Pro hướng đến người dùng yêu thích thiết kế laptop mỏng nhẹ. Dòng máy phù hợp công việc di động, soạn thảo tài liệu và giải trí trong không gian linh hoạt.'),
('BH-EXT-81','Lenovo Yoga 920','Laptop',9990000,12,'bh-ext-81.webp','Kiểu máy: Laptop xoay gập 2 trong 1<br>GPU: Intel UHD Graphics 620<br>CPU (dòng máy): Intel Core i5-8250U / i7-8550U, 4 nhân 8 luồng<br>RAM (dòng máy): 8 hoặc 16 GB DDR4-2400<br>SSD (dòng máy): 256 GB / 512 GB / 1 TB PCIe<br>Màn hình (dòng máy): 13,9 inch cảm ứng, Full HD hoặc UHD<br>Pin (dòng máy): 70 Wh<br>Cổng kết nối (dòng máy): 2 × Thunderbolt 3, USB-A, jack 3,5 mm','Lenovo Yoga 920 nổi bật với bản lề xoay 360 độ và màn hình cảm ứng 13,9 inch. Thiết kế 2 trong 1 giúp chuyển đổi linh hoạt giữa chế độ laptop, trình chiếu và máy tính bảng, phù hợp học tập, làm việc và giải trí khi di chuyển.'),
('BH-EXT-82','Dell XPS 13 9300','Laptop',13990000,20,'bh-ext-82.webp','Kiểu máy: Laptop mỏng nhẹ<br>CPU (dòng máy): Intel Core i3-1005G1 / i5-1035G1 / i7-1065G7<br>RAM (dòng máy): 4 / 8 / 16 / 32 GB LPDDR4/LPDDR4X 3733 MHz, hàn trên bo mạch<br>SSD (dòng máy): M.2 PCIe NVMe, hỗ trợ đến 2 TB<br>Màn hình (dòng máy): 13,4 inch FHD+ 1920 × 1200 hoặc UHD+ 3840 × 2400<br>GPU (dòng máy): Intel UHD Graphics / Intel Iris Plus Graphics<br>Pin (dòng máy): 52 Wh<br>Cổng kết nối (dòng máy): 2 × Thunderbolt 3, microSD, jack 3,5 mm<br>Trọng lượng (dòng máy): Tối đa 1,307 kg','Dell XPS 13 9300 kết hợp thiết kế nhỏ gọn với màn hình 13,4 inch tỷ lệ 16:10. Không gian hiển thị thuận tiện cho đọc tài liệu, soạn thảo và làm việc di động.'),
('BH-EXT-123','iPhone 13 Pro','Điện thoại',11990000,28,'bh-ext-123.webp','Chip: Apple A15 Bionic<br>Màn hình: 6,1 inch OLED Super Retina XDR, ProMotion 120 Hz<br>Camera: Ba camera 12 MP, LiDAR<br>Kết nối: 5G, Lightning','iPhone 13 Pro sở hữu chip A15 Bionic và màn hình OLED ProMotion 6,1 inch. Hệ thống ba camera cùng LiDAR hướng đến trải nghiệm chụp ảnh và quay video linh hoạt.'),
('BH-EXT-125','OPPO A57','Điện thoại',2490000,42,'bh-ext-125.webp','Màn hình: 6,56 inch LCD (bản A57 2022)<br>Chip (dòng máy): MediaTek Helio G35 (A57 2022)<br>Pin (dòng máy): 5000 mAh (A57 2022)<br>Sạc (dòng máy): 33 W SUPERVOOC (A57 2022)','OPPO A57 hướng đến nhu cầu liên lạc, học tập và giải trí thường ngày. Đây là dòng điện thoại phổ thông dành cho người dùng ưu tiên các tác vụ thiết yếu.'),
('BH-EXT-126','OPPO F19 Pro+','Điện thoại',4490000,25,'bh-ext-126.webp','Chip: MediaTek Dimensity 800U<br>Màn hình: 6,43 inch AMOLED<br>Camera: 48 MP chính<br>Pin: 4310 mAh<br>Sạc: 50 W<br>Kết nối: 5G','OPPO F19 Pro+ kết hợp chip Dimensity 800U với màn hình AMOLED 6,43 inch. Kết nối 5G và công nghệ sạc 50 W hỗ trợ trải nghiệm sử dụng linh hoạt.'),
('BH-EXT-128','realme C35','Điện thoại',2690000,36,'bh-ext-128.webp','Chip: Unisoc T616<br>Màn hình: 6,6 inch Full HD+<br>Camera: 50 MP chính<br>Pin: 5000 mAh<br>Sạc: 18 W<br>RAM (dòng máy): 4 hoặc 6 GB','realme C35 sở hữu màn hình Full HD+ 6,6 inch cùng pin 5000 mAh. Camera chính 50 MP và không gian hiển thị rộng phù hợp nhu cầu học tập, giải trí và liên lạc.'),
('BH-EXT-129','realme X','Điện thoại',2990000,21,'bh-ext-129.webp','Chip: Snapdragon 710<br>Màn hình: 6,53 inch AMOLED<br>Camera: 48 MP chính; camera trước bật lên<br>Pin: 3765 mAh','realme X nổi bật với màn hình AMOLED 6,53 inch và camera trước dạng bật lên. Thiết kế màn hình liền mạch mang đến không gian thoải mái khi xem phim và đọc nội dung.'),
('BH-EXT-130','realme XT','Điện thoại',3490000,24,'bh-ext-130.webp','Chip: Snapdragon 712<br>Màn hình: 6,4 inch Super AMOLED Full HD+<br>Camera: 64 MP chính<br>Pin: 4000 mAh<br>Sạc: 20 W','realme XT kết hợp màn hình Super AMOLED 6,4 inch cùng camera chính 64 MP. Viên pin 4000 mAh hỗ trợ nhu cầu giải trí, liên lạc và chụp ảnh hằng ngày.'),
('BH-EXT-134','vivo S1','Điện thoại',2990000,27,'bh-ext-134.webp','Kiểu máy: Điện thoại thông minh<br>Chip (dòng máy): MediaTek Helio P65 (bản quốc tế 2019)<br>Màn hình (dòng máy): 6,38 inch Super AMOLED FHD+ (bản quốc tế 2019)<br>RAM (dòng máy): 4 hoặc 6 GB<br>Dung lượng (dòng máy): 64 hoặc 128 GB','vivo S1 hướng đến người dùng yêu thích chụp ảnh, xem nội dung và liên lạc. Dòng điện thoại phù hợp nhu cầu giải trí và sử dụng các ứng dụng thường ngày.'),
('BH-EXT-136','vivo X21','Điện thoại',2490000,15,'bh-ext-136.webp','Chip: Snapdragon 660<br>Màn hình: 6,28 inch Super AMOLED<br>Camera: Camera kép phía sau','vivo X21 sở hữu màn hình Super AMOLED 6,28 inch cùng hệ thống camera kép phía sau. Thiết kế hướng đến trải nghiệm xem nội dung, giải trí và chụp ảnh.'),
('BH-EXT-99','Amazon Echo Plus','Tai nghe & Loa',1990000,20,'bh-ext-99.webp','Kiểu máy: Loa thông minh<br>Tính năng: Trợ lý Alexa, điều khiển thiết bị tương thích<br>Kết nối: Wi-Fi, Bluetooth','Amazon Echo Plus mang đến trải nghiệm loa thông minh cho không gian sinh hoạt. Kết nối Wi-Fi và Bluetooth hỗ trợ nghe nội dung và tương tác với hệ sinh thái thiết bị tương thích.'),
('BH-EXT-101','Apple AirPods Max – Silver','Tai nghe & Loa',10990000,17,'bh-ext-101.webp','Kiểu máy: Tai nghe chụp tai<br>Chống ồn: ANC và xuyên âm<br>Kết nối: Bluetooth<br>Màu sắc: Bạc<br>Cổng sạc (dòng máy): Lightning / USB-C (theo thế hệ)','AirPods Max màu bạc kết hợp thiết kế chụp tai với khả năng chống ồn chủ động và xuyên âm. Sản phẩm hướng đến trải nghiệm nghe nhạc và giải trí trong hệ sinh thái Apple.'),
('BH-EXT-103','Apple HomePod mini – Xám','Tai nghe & Loa',2490000,29,'bh-ext-103.webp','Kiểu máy: Loa thông minh<br>Chip: Apple S5<br>Kết nối: Wi-Fi, AirPlay<br>Tính năng: Siri, điều khiển nhà thông minh tương thích','HomePod mini có thiết kế nhỏ gọn phù hợp nhiều không gian trong nhà. Kết nối AirPlay cùng trợ lý Siri hỗ trợ trải nghiệm nghe nhạc và tương tác với thiết bị tương thích.'),
('BH-EXT-105','Apple MagSafe Battery Pack','Phụ kiện điện tử',1690000,25,'bh-ext-105.webp','Kiểu máy: Pin gắn từ tính<br>Tương thích: iPhone hỗ trợ MagSafe tương thích<br>Cổng kết nối: Lightning','Apple MagSafe Battery Pack là phụ kiện pin dự phòng gắn từ tính dành cho iPhone tương thích. Thiết kế gọn gàng giúp bổ sung năng lượng trong lúc di chuyển.'),
('BH-EXT-106','Apple Watch Series 4 – Gold','Đồng hồ',3990000,14,'bh-ext-106.webp','Chip: Apple S4<br>Màn hình: OLED Retina<br>Kiểu máy: Đồng hồ thông minh<br>Kích thước (dòng máy): 40 hoặc 44 mm<br>Kết nối (dòng máy): GPS / GPS + Cellular','Apple Watch Series 4 màu vàng sở hữu màn hình OLED Retina và chip Apple S4. Đồng hồ hỗ trợ theo dõi hoạt động thường ngày và nhận thông báo từ iPhone tương thích.'),
('BH-EXT-107','Beats Flex Wireless','Tai nghe & Loa',1090000,34,'bh-ext-107.webp','Kiểu máy: Tai nghe in-ear dây vòng cổ<br>Chip: Apple W1<br>Kết nối: Bluetooth<br>Pin: Tối đa 12 giờ theo công bố hãng<br>Cổng kết nối: USB-C','Beats Flex Wireless có thiết kế in-ear với dây nối hai bên, thuận tiện mang theo. Chip Apple W1 và kết nối Bluetooth hướng đến trải nghiệm nghe nhạc linh hoạt.'),
('BH-EXT-108','Ốp iPhone 12 Silicone MagSafe – Plum','Phụ kiện điện tử',490000,45,'bh-ext-108.webp','Chất liệu: Silicone<br>Tương thích: iPhone 12/12 Pro đúng kích thước<br>Tính năng: MagSafe<br>Màu sắc: Mận','Ốp silicone MagSafe màu mận dành cho iPhone 12 mang đến diện mạo tinh tế cho điện thoại. Thiết kế hỗ trợ bảo vệ máy và kết nối phụ kiện MagSafe tương thích.'),
('BH-EXT-109','Chân máy ảnh Monopod','Phụ kiện điện tử',390000,31,'bh-ext-109.webp','Kiểu máy: Chân máy một trụ<br>Tương thích: Thiết bị có ngàm phù hợp','Chân máy ảnh Monopod hỗ trợ giữ thiết bị khi chụp ảnh hoặc quay video. Thiết kế một trụ thuận tiện mang theo khi di chuyển và tác nghiệp.'),
('BH-EXT-110','Đèn LED selfie gắn điện thoại','Phụ kiện điện tử',159000,55,'bh-ext-110.webp','Kiểu máy: Đèn LED hỗ trợ chụp ảnh<br>Tương thích: Điện thoại phù hợp ngàm kẹp','Đèn LED selfie là phụ kiện bổ sung ánh sáng cho nhu cầu chụp ảnh và quay video bằng điện thoại. Thiết kế gắn điện thoại thuận tiện khi tạo nội dung hoặc gọi video.'),
('BH-EXT-159','iPad mini 2021 – Starlight','Máy tính bảng',9990000,22,'bh-ext-159.webp','Chip: Apple A15 Bionic<br>Màn hình: 8,3 inch Liquid Retina<br>Camera: 12 MP sau, 12 MP trước<br>Cổng kết nối: USB-C<br>Tính năng: Hỗ trợ Apple Pencil thế hệ 2<br>Dung lượng (dòng máy): 64 hoặc 256 GB<br>Kết nối (dòng máy): Wi-Fi / Wi-Fi + Cellular','iPad mini 2021 sở hữu màn hình Liquid Retina 8,3 inch cùng chip A15 Bionic. Thiết kế nhỏ gọn và khả năng hỗ trợ Apple Pencil thế hệ 2 phù hợp đọc, ghi chú và giải trí.'),
('BH-EXT-160','Samsung Galaxy Tab S8+ – Grey','Máy tính bảng',10990000,19,'bh-ext-160.webp','Chip: Snapdragon 8 Gen 1<br>Màn hình: 12,4 inch Super AMOLED, 120 Hz<br>Pin: 10090 mAh<br>Tính năng: Hỗ trợ S Pen','Galaxy Tab S8+ kết hợp màn hình Super AMOLED 12,4 inch 120 Hz với chip Snapdragon 8 Gen 1. Khả năng hỗ trợ S Pen giúp thao tác ghi chú, đọc tài liệu và làm việc linh hoạt.');
DELETE FROM bh_extra_catalog WHERE @bh_demo_enabled<>1;
CREATE TEMPORARY TABLE bh_extra_variants(
 sku VARCHAR(100),variant VARCHAR(20),price BIGINT,PRIMARY KEY(sku,variant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO bh_extra_variants VALUES
('IP15PM','256GB',31990000),
('IP15PM','512GB',34990000),
('IP15PM','1TB',39990000),
('SSS24U','256GB',29500000),
('SSS24U','512GB',32500000),
('SSS24U','1TB',37500000),
('BH-EXT-123','128GB',11990000),
('BH-EXT-123','256GB',13490000),
('BH-EXT-125','128GB',2490000),
('BH-EXT-126','128GB',4490000),
('BH-EXT-128','128GB',2690000),
('BH-EXT-129','128GB',2990000),
('BH-EXT-130','128GB',3490000),
('BH-EXT-134','128GB',2990000),
('BH-EXT-136','128GB',2490000);
START TRANSACTION;
INSERT INTO tbl_danhmuc(tendanhmuc,thutu)
SELECT c.category,1000 FROM (SELECT DISTINCT category FROM bh_extra_catalog) c
WHERE NOT EXISTS(SELECT 1 FROM tbl_danhmuc d WHERE d.tendanhmuc COLLATE utf8mb4_unicode_ci=c.category COLLATE utf8mb4_unicode_ci);
-- Only new SKUs; preserve all existing product fields and stock.
DELETE c FROM bh_extra_catalog c JOIN tbl_sanpham p ON p.masp COLLATE utf8mb4_unicode_ci=c.sku COLLATE utf8mb4_unicode_ci;
INSERT INTO tbl_sanpham(tensanpham,masp,giasp,soluong,hinhanh,tomtat,noidung,tinhtrang,id_danhmuc)
SELECT c.title,c.sku,c.price,c.stock,c.image_file,c.summary,c.description,1,
 (SELECT MIN(d.id_danhmuc) FROM tbl_danhmuc d WHERE d.tendanhmuc COLLATE utf8mb4_unicode_ci=c.category COLLATE utf8mb4_unicode_ci)
FROM bh_extra_catalog c;
INSERT IGNORE INTO tbl_product_variants(product_id,variant_code,price,is_active)
SELECT p.id_sanpham,v.variant,v.price,1 FROM bh_extra_variants v
JOIN bh_extra_catalog c ON c.sku=v.sku
JOIN tbl_sanpham p ON p.masp COLLATE utf8mb4_unicode_ci=c.sku COLLATE utf8mb4_unicode_ci;
INSERT INTO tbl_danhmucbaiviet(tendanhmuc_baiviet,thutu)
SELECT c.title,c.n FROM (SELECT 'Tin công nghệ' title,1 n UNION ALL SELECT 'Đánh giá sản phẩm',2 UNION ALL SELECT 'Khuyến mãi',3)c
WHERE @bh_demo_enabled=1 AND NOT EXISTS(SELECT 1 FROM tbl_danhmucbaiviet d WHERE d.tendanhmuc_baiviet COLLATE utf8mb4_unicode_ci=c.title COLLATE utf8mb4_unicode_ci);
COMMIT;
DROP TEMPORARY TABLE IF EXISTS bh_extra_catalog;
DROP TEMPORARY TABLE IF EXISTS bh_extra_variants;
SELECT IF(@bh_demo_enabled=1,'Demo initialization enabled','Schema upgrade only') AS import_mode,
 (SELECT COUNT(*) FROM tbl_sanpham WHERE tinhtrang=1) AS active_products,
 (SELECT COUNT(*) FROM tbl_orders WHERE order_code LIKE 'BHDEMO%') AS simulated_orders;
SET @bh_seed_demo=NULL;
SET @bh_demo_enabled=0;
