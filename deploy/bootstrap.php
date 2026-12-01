<?php
declare(strict_types=1);
// One-time initialization for a NEW empty Railway demo database only.
// No customer, administrator, payment, bank, or historical order rows are copied.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('BANHANG_BOOTSTRAP') !== '1') { echo "Bootstrap disabled.\n"; exit(0); }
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
                echo "BanHang database already initialized; no changes.\n";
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
    echo 'BanHang demo initialized: '.count($cfg['tables']).' tables; '.(int)$pdo->query('SELECT COUNT(*) FROM tbl_sanpham')->fetchColumn()." products.\n";
} catch (Throwable $ex) {
    // Avoid exposing connection credentials or SQL contents in build logs.
    fwrite(STDERR, "BanHang database initialization stopped: ".($ex instanceof PDOException ? 'database connection/query error (SQLSTATE '.$ex->getCode().')' : $ex->getMessage())."\n");
    exit(1);
} finally {
    if ($locked && $pdo) $pdo->query("SELECT RELEASE_LOCK('banhang_demo_bootstrap_v1')");
}
