<?php
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: "
    . "default-src 'self'; "
    . "script-src 'self' cdn.tailwindcss.com cdnjs.cloudflare.com; "
    . "style-src 'self' 'unsafe-inline' fonts.googleapis.com cdn.tailwindcss.com; "
    . "font-src fonts.gstatic.com data:; "
    . "img-src 'self' data:; "
    . "connect-src 'self'; "
    . "object-src 'none'; "
    . "base-uri 'self'; "
    . "frame-ancestors 'none'; "
    . "form-action 'self';");

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db/connection.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';

enforceHttps();
session_start();

$page = preg_replace('/[^a-z0-9_-]/i', '', $_GET['page'] ?? 'home');

$allowed = ['home','shop','product','wholesale','cart','checkout','orders','help','wishlist'];

if (!in_array($page, $allowed, true)) {
    $page = 'home';
}

$pageFile = __DIR__ . "/pages/{$page}.php";
if (!is_file($pageFile)) {
    $page = 'home';
    $pageFile = __DIR__ . '/pages/home.php';
}

require $pageFile;
require_once __DIR__ . '/includes/footer.php';
