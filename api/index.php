<?php
/**
 * api/index.php — Vercel Serverless PHP Front Controller.
 *
 * Routes incoming HTTP requests through an explicit PHP endpoint allowlist so
 * only public/app entry points execute while internal config/helper files
 * stay unreachable directly over HTTP.
 */

$projectRoot = dirname(__DIR__);
chdir($projectRoot);

// Register DB-backed serverless session handler before any target calls session_start()
require_once $projectRoot . '/session_bootstrap.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$trimmedPath = ltrim($requestPath, '/');

if ($trimmedPath === '' || $trimmedPath === 'index.php') {
    require $projectRoot . '/index.php';
    return;
}

$allowedRoutes = [
    'login.php'           => 'login.php',
    'register.php'        => 'register.php',
    'logout.php'          => 'logout.php',
    'hives_hub.php'       => 'hives_hub.php',
    'beestie.php'         => 'beestie.php',
    'post_listing.php'    => 'post_listing.php',
    'post_room.php'       => 'post_listing.php',
    'my_listings.php'     => 'my_listings.php',
    'room_details.php'    => 'room_details.php',
    'chat.php'            => 'chat.php',
    'settings.php'        => 'settings.php',
    'admin_dashboard.php' => 'admin_dashboard.php',
    'terms.php'           => 'terms.php',
    'chatbot_api.php'     => 'chatbot_api.php',
];

$routeKey = basename($trimmedPath);

if (!isset($allowedRoutes[$routeKey])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    return;
}

$targetFile = $projectRoot . '/' . $allowedRoutes[$routeKey];
if (!is_file($targetFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo '404 Not Found';
    return;
}

// Keep navbar active tab detection ($_SERVER['PHP_SELF']) aligned with target script
$_SERVER['SCRIPT_NAME'] = '/' . $allowedRoutes[$routeKey];
$_SERVER['PHP_SELF']    = '/' . $allowedRoutes[$routeKey];

require $targetFile;
