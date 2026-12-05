<?php
require_once __DIR__ . '/env_config.php';

function verify_turnstile(string $token): bool {
    if (empty($token)) {
        return false;
    }

    $secret = (string) hive_config(
        'TURNSTILE_SECRET_KEY',
        hive_config('CF_TURNSTILE_SECRET_KEY', '')
    );
    if ($secret === '') {
        error_log('HIVE Turnstile Error: TURNSTILE_SECRET_KEY is not configured.');
        return false;
    }

    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $data = [
        'secret'   => $secret,
        'response' => $token,
        'remoteip' => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? ''
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) {
        return false;
    }

    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}