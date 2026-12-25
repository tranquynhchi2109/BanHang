<?php
declare(strict_types=1);

// Credentials exist only in the server environment. No DB fallback.
function env_admin_password(): ?string
{
    $value = getenv('ADMIN_PASSWORD');
    return is_string($value) && $value !== '' && strlen($value) <= 1024 ? $value : null;
}

function env_admin_stamp(string $password): string
{
    return hash('sha256', 'banhang-env-admin-v1:' . $password);
}

// Keep a single active identity for audit logs and existing foreign keys.
// Existing rows are retained, but no administrator credential is stored here.
function ensure_env_admin_identity(PDO $pdo): int
{
    $lock = 'bh_admin_identity_' . substr(hash('sha256', (string)$pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 32);
    $q = $pdo->prepare('SELECT GET_LOCK(?, 15)');
    $q->execute([$lock]);
    if ((int)$q->fetchColumn() !== 1) throw new RuntimeException('Could not acquire admin identity lock.');
    try {
        $pdo->beginTransaction();
        $id = (int)$pdo->query("SELECT id_admin FROM tbl_admin ORDER BY (username='admin') DESC, (admin_status=1) DESC, id_admin ASC LIMIT 1 FOR UPDATE")->fetchColumn();
        if (!$id) {
            $pdo->exec("INSERT INTO tbl_admin(username,password,admin_status) VALUES ('admin','',1)");
            $id = (int)$pdo->lastInsertId();
        }
        $q = $pdo->prepare("UPDATE tbl_admin SET password='',admin_status=0 WHERE id_admin<>? AND (password<>'' OR admin_status<>0)");
        $q->execute([$id]);
        $q = $pdo->prepare("UPDATE tbl_admin SET username='admin',password='',admin_status=1 WHERE id_admin=?");
        $q->execute([$id]);
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    } finally {
        $q = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $q->execute([$lock]);
    }
}
