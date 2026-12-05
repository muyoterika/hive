<?php
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/env_config.php';

// Support either discrete DB_* env vars or a single DB_URL / MYSQL_URL connection URI
$dbUrl = (string) hive_config('DB_URL', hive_config('MYSQL_URL', ''));
if ($dbUrl !== '') {
    $parsed = parse_url($dbUrl);
    $host     = $parsed['host'] ?? 'localhost';
    $port     = (int) ($parsed['port'] ?? 3306);
    $username = isset($parsed['user']) ? urldecode($parsed['user']) : 'root';
    $password = isset($parsed['pass']) ? urldecode($parsed['pass']) : '';
    $database = isset($parsed['path']) ? ltrim($parsed['path'], '/') : 'hive_pup_db';
} else {
    $host     = (string) hive_config('DB_HOST', 'localhost');
    $username = (string) hive_config('DB_USER', 'root');
    $password = (string) hive_config('DB_PASS', '', true);
    $database = (string) hive_config('DB_NAME', 'hive_pup_db');
    $port     = (int) hive_config('DB_PORT', 3306);
}

$conn = mysqli_init();
if (!$conn) {
    http_response_code(500);
    die('Database initialization failed.');
}

// Enable SSL/TLS automatically for remote cloud MySQL/MariaDB hosts (Aiven, TiDB Cloud, Railway)
$sslMode     = strtolower((string) hive_config('DB_SSL_MODE', ''));
$isLocalHost = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true);
$useSsl      = in_array($sslMode, ['1', 'true', 'required', 'require', 'verify_ca', 'verify_identity'], true)
    || (!$isLocalHost && $sslMode !== 'disabled' && $sslMode !== 'false' && $sslMode !== '0');

$connectFlags = 0;
if ($useSsl) {
    $caValue = (string) hive_config('DB_SSL_CA', '');
    $caPath  = null;
    if ($caValue !== '') {
        if (strpos($caValue, '-----BEGIN') !== false) {
            $tmpCa = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hive-mysql-ca.pem';
            if (!is_file($tmpCa) || @file_get_contents($tmpCa) !== $caValue) {
                @file_put_contents($tmpCa, $caValue);
            }
            $caPath = $tmpCa;
        } elseif (is_file($caValue)) {
            $caPath = $caValue;
        }
    }
    $conn->ssl_set(null, null, $caPath, null, null);
    $connectFlags = ($caPath !== null && in_array($sslMode, ['verify_ca', 'verify_identity'], true))
        ? MYSQLI_CLIENT_SSL
        : MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
}

if (!@$conn->real_connect($host, $username, $password, $database, $port, null, $connectFlags)) {
    error_log('HIVE DB Connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection failed. Please check environment configuration.');
}

// Set character encoding to support special characters (e.g., ₱)
$conn->set_charset('utf8mb4');
?>