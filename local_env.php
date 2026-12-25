<?php
declare(strict_types=1);

/**
 * Read a small, local-only dotenv file. No shell evaluation, variable expansion,
 * arbitrary environment keys or dependencies. Existing server variables win,
 * including explicitly empty values. Do not print or log configuration values.
 */
function bh_local_env_parse(string $contents): array
{
    if (strlen($contents) > 32768 || str_contains($contents, "\0")) {
        throw new RuntimeException('Invalid local environment file.');
    }
    $allowed = array_fill_keys([
        'DB_HOST','DB_PORT','DB_NAME','DB_USER','DB_PASS','ADMIN_PASSWORD',
        'CHAT_AI_ENABLED','CHAT_API_URL','CHAT_API_KEY','CHAT_MODEL',
        'SMTP_HOST','SMTP_PORT','SMTP_SECURE','SMTP_USER','SMTP_PASS',
        'SMTP_FROM_EMAIL','SMTP_FROM_NAME',
    ], true);
    $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
    $values = [];
    foreach (preg_split('/\r\n|\n|\r/', $contents) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/D', $line, $m)) {
            throw new RuntimeException('Invalid local environment assignment.');
        }
        [$unused, $key, $value] = $m;
        // Unknown keys cannot enable integration tests, bootstrap, or PHP settings.
        if (!isset($allowed[$key])) continue;
        if (array_key_exists($key, $values)) {
            throw new RuntimeException('Duplicate local environment assignment.');
        }
        if (str_starts_with($value, "'")) {
            if (!preg_match("/^'([^']*)'(?:\\s+#.*)?$/D", $value, $v))
                throw new RuntimeException('Invalid quoted environment value.');
            $value = $v[1];
        } elseif (str_starts_with($value, '"')) {
            if (!preg_match('/^"((?:[^"\\\\]|\\\\["\\\\])*)"(?:\s+#.*)?$/D', $value, $v))
                throw new RuntimeException('Invalid quoted environment value.');
            $value = strtr($v[1], ['\\"'=>'"', '\\\\'=>'\\']);
        } elseif (str_starts_with($value, '#')) {
            $value = '';
        } else {
            $value = trim(preg_replace('/\s+#.*$/', '', $value));
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new RuntimeException('Invalid local environment value.');
        }
        $values[$key] = $value;
    }
    return $values;
}

function bh_load_local_env(string $path): void
{
    if (!file_exists($path) && !is_link($path)) return;
    if (!is_file($path) || is_link($path)) {
        throw new RuntimeException('Invalid local environment file.');
    }
    $contents = @file_get_contents($path, false, null, 0, 32769);
    if ($contents === false) throw new RuntimeException('Cannot read local environment file.');
    // Parse the entire file before applying any values.
    $values = bh_local_env_parse($contents);
    foreach ($values as $key=>$value) {
        if (getenv($key) !== false) continue;
        if (!putenv($key.'='.$value)) throw new RuntimeException('Cannot apply local environment.');
    }
}

function bh_bootstrap_local_env(): void
{
    static $loaded = false;
    if ($loaded) return;
    try {
        bh_load_local_env(__DIR__.'/.env');
        $loaded = true;
    } catch (Throwable $e) {
        // Do not log exception traces, file contents, or credentials.
        error_log('[BanHang] Local environment file is invalid or unreadable.');
        if (PHP_SAPI !== 'cli') http_response_code(500);
        echo "Cấu hình môi trường cục bộ không hợp lệ. Kiểm tra file .env.\n";
        exit(1);
    }
}
