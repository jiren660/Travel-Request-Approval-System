<?php

require_once __DIR__ . '/database.php';

/**
 * Signed-cookie PHP session handler for stateless UI/UX Demo Mode (no external DB needed).
 */
class CookieSessionHandler implements SessionHandlerInterface
{
    private const COOKIE_NAME = 'travel_demo_sess';
    private string $secret;
    private bool $isHttps;

    public function __construct(bool $isHttps)
    {
        $this->isHttps = $isHttps;
        $this->secret = getenv('SESSION_SECRET') ?: hash('sha256', __DIR__ . '|travel-demo-session-key');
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
        $raw = $_COOKIE[self::COOKIE_NAME] ?? '';
        if ($raw === '' || strpos($raw, '.') === false) {
            return '';
        }

        [$sig, $payload] = explode('.', $raw, 2);
        $expected = hash_hmac('sha256', $payload, $this->secret);
        if (!hash_equals($expected, $sig)) {
            return '';
        }

        $decoded = base64_decode($payload, true);
        return $decoded === false ? '' : $decoded;
    }

    public function write(string $id, string $data): bool
    {
        if (headers_sent()) {
            return true;
        }

        if ($data === '') {
            unset($_COOKIE[self::COOKIE_NAME]);
            return setcookie(self::COOKIE_NAME, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $this->isHttps,
            ]);
        }

        $payload = base64_encode($data);
        $sig = hash_hmac('sha256', $payload, $this->secret);
        $value = $sig . '.' . $payload;
        $_COOKIE[self::COOKIE_NAME] = $value;

        return setcookie(self::COOKIE_NAME, $value, [
            'expires' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $this->isHttps,
        ]);
    }

    public function destroy(string $id): bool
    {
        unset($_COOKIE[self::COOKIE_NAME]);
        if (!headers_sent()) {
            setcookie(self::COOKIE_NAME, '', [
                'expires' => time() - 3600,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $this->isHttps,
            ]);
        }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return 0;
    }
}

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

    if (Database::isDemoMode()) {
        session_set_save_handler(new CookieSessionHandler($isHttps), true);
        return;
    }

    session_set_save_handler(new DatabaseSessionHandler(), true);
}
