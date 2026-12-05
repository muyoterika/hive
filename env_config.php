<?php
/**
 * env_config.php — Unified environment variable & local fallback loader.
 *
 * Precedence order:
 *  1. Process / platform environment variables (getenv, $_ENV, $_SERVER — Vercel Dashboard)
 *  2. Local gitignored config_secrets.php constants (local XAMPP / CLI dev only)
 *  3. Safe defaults passed by the caller
 */

if (file_exists(__DIR__ . '/config_secrets.php')) {
    @include_once __DIR__ . '/config_secrets.php';
}

if (!function_exists('hive_config')) {
    /**
     * Read a configuration value from environment variables first, then local constants.
     */
    function hive_config(string $name, $default = '', bool $allowEmptyEnv = false)
    {
        $envVal = getenv($name);
        if ($envVal !== false && ($allowEmptyEnv || $envVal !== '')) {
            return $envVal;
        }

        if (array_key_exists($name, $_ENV) && ($allowEmptyEnv || $_ENV[$name] !== '')) {
            return $_ENV[$name];
        }

        if (array_key_exists($name, $_SERVER) && ($allowEmptyEnv || $_SERVER[$name] !== '')) {
            return $_SERVER[$name];
        }

        if (defined($name)) {
            return constant($name);
        }

        return $default;
    }
}

if (!function_exists('hive_base_url')) {
    /**
     * Resolve the public base URL from APP_BASE_URL or active HTTP request host.
     */
    function hive_base_url(): string
    {
        $configured = (string) hive_config('APP_BASE_URL', '');
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '') {
            $proto = $_SERVER['HTTP_X_FORWARDED_PROTO']
                ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
            return $proto . '://' . $host;
        }

        return 'http://localhost:8000';
    }
}

// Mirror environment values into legacy constants where callers expect defined(...)
$turnstileSiteKey = hive_config(
    'CF_TURNSTILE_SITE_KEY',
    hive_config(
        'TURNSTILE_SITE_KEY',
        hive_config('VITE_TURNSTILE_SITE_KEY', '0x4AAAAAAGexE2adDHwBBf8H')
    )
);
$turnstileSecretKey = hive_config(
    'TURNSTILE_SECRET_KEY',
    hive_config('CF_TURNSTILE_SECRET_KEY', '')
);

if (!defined('CF_TURNSTILE_SITE_KEY')) {
    define('CF_TURNSTILE_SITE_KEY', $turnstileSiteKey);
}
if (!defined('CF_TURNSTILE_SECRET_KEY')) {
    define('CF_TURNSTILE_SECRET_KEY', $turnstileSecretKey);
}

$hiveDefaults = [
    'R2_ACCOUNT_ID'           => '',
    'R2_ACCESS_KEY_ID'        => '',
    'R2_SECRET_ACCESS_KEY'    => '',
    'R2_BUCKET_NAME'          => 'hive-uploads',
    'R2_ENDPOINT'             => '',
    'GEMINI_API_KEY'          => '',
    'SMTP_HOST'               => 'smtp-relay.brevo.com',
    'SMTP_PORT'               => 587,
    'SMTP_USER'               => '',
    'SMTP_PASS'               => '',
    'SMTP_FROM_EMAIL'         => '',
    'SMTP_FROM_NAME'          => 'HIVE Student Housing',
];

foreach ($hiveDefaults as $constName => $fallback) {
    if (!defined($constName)) {
        define($constName, hive_config($constName, $fallback));
    }
}
