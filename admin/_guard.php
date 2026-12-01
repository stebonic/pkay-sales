<?php
// Admin authentication guard — include at top of every admin page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/db/connection.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

if (empty($_SESSION['admin'])) {
    header('Location: /admin/login.php');
    exit;
}
$pdo = getPDO();
$settings = getSettings($pdo);
