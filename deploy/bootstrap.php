<?php
declare(strict_types=1);
// One-time initialization for a NEW empty Railway demo database only.
// No customer, administrator, payment, bank, or historical order rows are copied.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('BANHANG_BOOTSTRAP') !== '1') { echo "Bootstrap disabled.\n"; exit(0); }

// Explicit, one-time restoration of the original bank configuration.
// Values are provided through Railway variables, not committed to Git.
function restoreBankSettings(PDO $pdo): void {
    if (getenv('BANHANG_RESTORE_BANK') !== '1') return;
    $marker = 'deployment_bank_restore_v1';
    $q = $pdo->prepare('SELECT setting_value FROM tbl_settings WHERE setting_key=?');
    $q->execute([$marker]);
    if ($q->fetchColumn() === 'complete') {
        echo "Bank restoration already completed; existing settings left unchanged.\n";
        return;
    }
    $values = [
        'bank_id' => strtoupper(trim((string)getenv('BANHANG_RESTORE_BANK_ID'))),
        'bank_account' => trim((string)getenv('BANHANG_RESTORE_BANK_ACCOUNT')),
        'bank_name' => trim((string)getenv('BANHANG_RESTORE_BANK_NAME')),
    ];
    if (!preg_match('/^[A-Z0-9]{2,15}$/', $values['bank_id']) ||
        !preg_match('/^[0-9]{6,24}$/', $values['bank_account']) ||
        $values['bank_name'] === '' || mb_strlen($values['bank_name']) > 150) {
        throw new RuntimeException('Invalid bank restoration configuration.');
    }
    $pdo->beginTransaction();
    try {
        $query = $pdo->query("SELECT setting_key, setting_value FROM tbl_settings WHERE setting_key IN ('bank_id','bank_account','bank_name') FOR UPDATE");
        $existing = $query->fetchAll(PDO::FETCH_KEY_PAIR);
        // Never replace different settings or explicitly disabled BANK settings.
        foreach ($existing as $key => $value) {
            if ((string)$value !== $values[$key]) {
                throw new RuntimeException('Bank restoration refused: existing payment settings differ; review in Admin.');
            }
        }
        $insert = $pdo->prepare('INSERT INTO tbl_settings(setting_key,setting_value) VALUES (?,?)');
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, $existing)) $insert->execute([$key,$value]);
        }
        $insert->execute([$marker,'complete']);
        $query = $pdo->query("SELECT setting_key, setting_value FROM tbl_settings WHERE setting_key IN ('bank_id','bank_account','bank_name')");
        $verified = $query->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($values as $key => $value) {
            if (($verified[$key] ?? null) !== $value) throw new RuntimeException('Bank settings verification failed.');
        }
        $pdo->commit();
        echo "Bank configuration restored and verified: 3 settings; existing orders untouched.\n";
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
}


require_once __DIR__.'/catalog-expansion.php';
require_once __DIR__.'/catalog-specifications.php';

function productionSetup(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_support_requests (\n    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,\n    user_id INT NOT NULL,\n    subject VARCHAR(150) NOT NULL,\n    message TEXT NOT NULL,\n    status ENUM('OPEN','ANSWERED','CLOSED') NOT NULL DEFAULT 'OPEN',\n    closed_at DATETIME NULL,\n    rating TINYINT UNSIGNED NULL,\n    reply TEXT NULL,\n    replied_by INT NULL,\n    replied_at DATETIME NULL,\n    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n    INDEX idx_support_user_created(user_id,created_at),\n    INDEX idx_support_status_created(status,created_at)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_chat_usage (\n    usage_day DATE NOT NULL,\n    user_id INT NOT NULL,\n    requests INT UNSIGNED NOT NULL DEFAULT 0,\n    PRIMARY KEY(usage_day,user_id)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_chat_rate (\n rate_key CHAR(64) NOT NULL, window_start BIGINT NOT NULL, hits INT UNSIGNED NOT NULL DEFAULT 0,\n PRIMARY KEY(rate_key,window_start), INDEX idx_chat_rate_window(window_start)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tbl_support_messages (\n id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, ticket_id BIGINT UNSIGNED NOT NULL,\n actor ENUM('CUSTOMER','ADMIN') NOT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,\n INDEX idx_support_thread(ticket_id,id),\n CONSTRAINT fk_support_message_ticket FOREIGN KEY(ticket_id) REFERENCES tbl_support_requests(id) ON DELETE CASCADE\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Same additive migration as banhang.sql, including existing installations.
    $supportColumns=$pdo->query("SELECT COLUMN_NAME,COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbl_support_requests'")->fetchAll(PDO::FETCH_KEY_PAIR);
    if(!str_contains(strtoupper($supportColumns['status']??''),'CLOSED'))
        $pdo->exec("ALTER TABLE tbl_support_requests MODIFY status ENUM('OPEN','ANSWERED','CLOSED') NOT NULL DEFAULT 'OPEN'");
    if(!isset($supportColumns['closed_at']))$pdo->exec('ALTER TABLE tbl_support_requests ADD COLUMN closed_at DATETIME NULL');
    if(!isset($supportColumns['rating']))$pdo->exec('ALTER TABLE tbl_support_requests ADD COLUMN rating TINYINT UNSIGNED NULL');
    // Never reset an existing admin or password on subsequent deployments.
    if (getenv('BANHANG_INIT_ADMIN') === '1') {
        $name = trim((string)getenv('BANHANG_INIT_ADMIN_USER'));
        $hash = (string)getenv('BANHANG_INIT_ADMIN_HASH');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/D', $name) || !in_array(password_get_info($hash)['algoName'], ['bcrypt','argon2id','argon2i'], true) || strlen($hash)>100) {
            throw new RuntimeException('Invalid initial admin credentials.');
        }
        $pdo->beginTransaction();
        try {
            if ((int)$pdo->query('SELECT COUNT(*) FROM tbl_admin')->fetchColumn()===0) {
                $pdo->prepare('INSERT INTO tbl_admin(username,password,admin_status) VALUES (?,?,1)')->execute([$name,$hash]);
                echo "Initial admin created; change the initial password after login.\n";
            } else {
                echo "Admin already exists; no credentials overwritten.\n";
            }
            $pdo->commit();
        } catch(Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            throw $e;
        }
    }
    // Editorial content is safe to add only to an empty news catalog.
    if ((int)$pdo->query('SELECT COUNT(*) FROM tbl_tintuc')->fetchColumn() === 0) {
        $articles = [
            ['Chọn laptop theo nhu cầu học tập','Ưu tiên pin, bàn phím và bộ nhớ phù hợp với công việc.','Hãy xác định phần mềm cần dùng trước khi chọn laptop. Với học tập và văn phòng, ưu tiên bàn phím thoải mái, màn hình dễ nhìn, RAM đủ dùng và thời lượng pin. Đối với đồ họa hoặc trò chơi, kiểm tra GPU và khả năng tản nhiệt. Xem thông số từng sản phẩm trước khi quyết định.','Asus TUF Gaming A15.jpg'],
            ['Chọn dung lượng điện thoại phù hợp','Cân nhắc dung lượng lưu trữ cho ảnh, video và ứng dụng.','Nếu thường xuyên quay video hoặc cài nhiều ứng dụng, hãy chọn dung lượng phù hợp với nhu cầu lâu dài. Kiểm tra giá của từng phiên bản trong danh mục, thay vì giả định mọi dung lượng có cùng giá.','iphone-17-pro.webp'],
            ['Tai nghe không dây: những điều nên cân nhắc','Độ vừa tai, thời lượng pin và khả năng kết nối.','Hãy cân nhắc môi trường sử dụng, độ vừa tai, khả năng chống ồn và tương thích với thiết bị hiện tại. Kiểm tra thông số và điều kiện bảo hành của model trước khi mua.','airpods-pro-3.webp'],
        ];
        $q=$pdo->prepare('INSERT INTO tbl_tintuc(tenbaiviet,tomtat,noidung,hinhanh,trangthai) VALUES (?,?,?,?,1)');
        foreach($articles as $article)$q->execute($article);
        echo "Added 3 original technology buying guides.\n";
    }
    seedExpandedCatalog($pdo,'/var/www/html/images');
    enrichProductContent($pdo);
    echo 'Production checks: active_admins='.(int)$pdo->query('SELECT COUNT(*) FROM tbl_admin WHERE admin_status=1')->fetchColumn().'; products='.(int)$pdo->query('SELECT COUNT(*) FROM tbl_sanpham')->fetchColumn().'; articles='.(int)$pdo->query('SELECT COUNT(*) FROM tbl_tintuc')->fetchColumn()."\n";
}

$pdo = null;
$locked = false;
try {
    $cfg = json_decode(file_get_contents(__DIR__ . '/bootstrap-statements.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach (['DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASS'] as $key) {
        if (getenv($key) === false || getenv($key) === '') throw new RuntimeException("Missing database configuration.");
    }
    $dsn = 'mysql:host='.getenv('DB_HOST').';port='.getenv('DB_PORT').';dbname='.getenv('DB_NAME').';charset=utf8mb4';
    for ($attempt = 0; $attempt < 12; $attempt++) {
        try {
            $pdo = new PDO($dsn, getenv('DB_USER'), getenv('DB_PASS'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            break;
        } catch (PDOException $ex) {
            if ($attempt === 11) throw $ex;
            sleep(5);
        }
    }
    $locked = (int)$pdo->query("SELECT GET_LOCK('banhang_demo_bootstrap_v1', 30)")->fetchColumn() === 1;
    if (!$locked) throw new RuntimeException("Could not acquire initialization lock.");
    $tables = $pdo->query('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_COLUMN);
    if ($tables) {
        if (!array_diff($cfg['tables'], $tables)) {
            $q=$pdo->prepare("SELECT setting_value FROM tbl_settings WHERE setting_key=?");
            $q->execute(['deployment_bootstrap_v1']);
            if ($q->fetchColumn() === 'complete') {
                restoreBankSettings($pdo);
    productionSetup($pdo);
                echo "BanHang database already initialized; no other changes.\n";
                exit(0);
            }
        }
        throw new RuntimeException("Database is not empty and lacks the initialization marker. No changes made; inspect manually.");
    }
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    foreach ($cfg['statements'] as $i => $sql) {
        try { $pdo->exec($sql); }
        catch (PDOException $ex) { throw new RuntimeException('Initialization failed at statement '.($i+1).' (SQLSTATE '.$ex->getCode().'). No destructive recovery attempted.'); }
    }
    $pdo->prepare("INSERT INTO tbl_settings(setting_key,setting_value) VALUES (?,?)")->execute(['deployment_bootstrap_v1','complete']);
    restoreBankSettings($pdo);
    productionSetup($pdo);
    echo 'BanHang demo initialized: '.count($cfg['tables']).' tables; '.(int)$pdo->query('SELECT COUNT(*) FROM tbl_sanpham')->fetchColumn()." products.\n";
} catch (Throwable $ex) {
    // Avoid exposing connection credentials or SQL contents in build logs.
    fwrite(STDERR, "BanHang database initialization stopped: ".($ex instanceof PDOException ? 'database connection/query error (SQLSTATE '.$ex->getCode().')' : $ex->getMessage())."\n");
    exit(1);
} finally {
    if ($locked && $pdo) $pdo->query("SELECT RELEASE_LOCK('banhang_demo_bootstrap_v1')");
}
