<?php
/**
 * session_bootstrap.php — Serverless-safe PHP session initialization.
 *
 * On Vercel (stateless serverless containers), default file sessions in /tmp are
 * container-local and lost across invocations. When DB_HOST is configured under
 * VERCEL (or DB_SESSION_ENABLED=1), sessions are persisted in MySQL/MariaDB.
 */

require_once __DIR__ . '/env_config.php';

if (!class_exists('HiveDbSessionHandler')) {
    class HiveDbSessionHandler implements SessionHandlerInterface
    {
        private mysqli $conn;
        private int $ttlSeconds;

        public function __construct(mysqli $conn, int $ttlSeconds = 86400)
        {
            $this->conn = $conn;
            $this->ttlSeconds = $ttlSeconds;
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
            $stmt = $this->conn->prepare('SELECT data FROM php_sessions WHERE id = ? AND updated_at >= ? LIMIT 1');
            if (!$stmt) {
                return '';
            }
            $cutoff = time() - $this->ttlSeconds;
            $stmt->bind_param('si', $id, $cutoff);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            return is_array($row) ? (string) $row['data'] : '';
        }

        public function write(string $id, string $data): bool
        {
            $stmt = $this->conn->prepare(
                'INSERT INTO php_sessions (id, data, updated_at) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)'
            );
            if (!$stmt) {
                return false;
            }
            $now = time();
            $stmt->bind_param('ssi', $id, $data, $now);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        }

        public function destroy(string $id): bool
        {
            $stmt = $this->conn->prepare('DELETE FROM php_sessions WHERE id = ?');
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('s', $id);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        }

        public function gc(int $max_lifetime): int|false
        {
            $stmt = $this->conn->prepare('DELETE FROM php_sessions WHERE updated_at < ?');
            if (!$stmt) {
                return false;
            }
            $cutoff = time() - $max_lifetime;
            $stmt->bind_param('i', $cutoff);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();
            return $affected >= 0 ? $affected : 0;
        }
    }
}

$useDbSessions = (hive_config('DB_SESSION_ENABLED', '') === '1' || hive_config('VERCEL', '') !== '')
    && hive_config('DB_HOST', '') !== '';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if ($useDbSessions) {
        try {
            require_once __DIR__ . '/db_connect.php';
            if (isset($conn) && $conn instanceof mysqli) {
                $conn->query(
                    'CREATE TABLE IF NOT EXISTS php_sessions (
                        id VARCHAR(128) NOT NULL PRIMARY KEY,
                        data MEDIUMTEXT NOT NULL,
                        updated_at INT UNSIGNED NOT NULL,
                        INDEX idx_php_sessions_updated (updated_at)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
                );
                $handler = new HiveDbSessionHandler($conn);
                session_set_save_handler($handler, true);
            }
        } catch (Throwable $e) {
            error_log('HIVE DB session setup fallback: ' . $e->getMessage());
        }
    }
}
