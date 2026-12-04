<?php

require_once __DIR__ . '/database.php';

/**
 * MySQL-backed PHP session handler for stateless serverless environments (e.g. Vercel).
 */
class DatabaseSessionHandler implements SessionHandlerInterface
{
    private ?PDO $conn = null;
    private bool $tableReady = false;

    private function getConnection(): PDO
    {
        if ($this->conn === null) {
            $db = new Database();
            $this->conn = $db->connect();
        }

        if (!$this->tableReady) {
            $this->conn->exec(
                'CREATE TABLE IF NOT EXISTS php_sessions (
                    id VARCHAR(128) NOT NULL PRIMARY KEY,
                    data MEDIUMTEXT NOT NULL,
                    updated_at INT UNSIGNED NOT NULL,
                    INDEX idx_updated_at (updated_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
            $this->tableReady = true;
        }

        return $this->conn;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $stmt = $this->getConnection()->prepare('SELECT data FROM php_sessions WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (string) $row['data'] : '';
        } catch (Throwable $e) {
            error_log('Session read error: ' . $e->getMessage());
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $stmt = $this->getConnection()->prepare(
                'INSERT INTO php_sessions (id, data, updated_at)
                 VALUES (:id, :data, :updated_at)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)'
            );
            return $stmt->execute([
                ':id' => $id,
                ':data' => $data,
                ':updated_at' => time(),
            ]);
        } catch (Throwable $e) {
            error_log('Session write error: ' . $e->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->getConnection()->prepare('DELETE FROM php_sessions WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (Throwable $e) {
            error_log('Session destroy error: ' . $e->getMessage());
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $stmt = $this->getConnection()->prepare('DELETE FROM php_sessions WHERE updated_at < :cutoff');
            $stmt->execute([':cutoff' => time() - $max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('Session gc error: ' . $e->getMessage());
            return false;
        }
    }
}

function registerDatabaseSessionHandler(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);

    session_set_save_handler(new DatabaseSessionHandler(), true);
}
