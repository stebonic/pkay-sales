<?php
// Buffer output so handlers included after the layout (e.g. logout in _nav.php)
// can still send redirect headers.
ob_start();
// Admin authentication guard — include at top of every admin page
require_once dirname(__DIR__) . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/db/connection.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

enforceHttps();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdn.tailwindcss.com; style-src 'self' 'unsafe-inline' cdn.tailwindcss.com; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self';");

if (empty($_SESSION['admin'])) {
    header('Location: /admin/login.php');
    exit;
}
$pdo = getPDO();
$settings = getSettings($pdo);
