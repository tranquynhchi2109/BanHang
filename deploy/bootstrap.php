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
    echo 'BanHang demo initialized: '.count($cfg['tables']).' tables; '.(int)$pdo->query('SELECT COUNT(*) FROM tbl_sanpham')->fetchColumn()." products.\n";
} catch (Throwable $ex) {
    // Avoid exposing connection credentials or SQL contents in build logs.
    fwrite(STDERR, "BanHang database initialization stopped: ".($ex instanceof PDOException ? 'database connection/query error (SQLSTATE '.$ex->getCode().')' : $ex->getMessage())."\n");
    exit(1);
} finally {
    if ($locked && $pdo) $pdo->query("SELECT RELEASE_LOCK('banhang_demo_bootstrap_v1')");
}
