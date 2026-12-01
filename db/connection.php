<?php
require_once __DIR__ . '/../config.php';

function getPDO(): \PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    if (!defined('DB_DSN')) {
        require_once dirname(__DIR__) . '/config.php';
    }
    try {
        $pdo = new \PDO(DB_DSN, DB_USER, DB_PASS, [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (\PDOException $e) {
        error_log("PDO Error: " . $e->getMessage());
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        die('<h1 style="font-family:sans-serif;padding:2rem">Database unavailable — check your .env configuration.<br><small style="color:#666">DSN=' . htmlspecialchars(DB_DSN ?? 'UNDEFINED') . ', User=' . htmlspecialchars(DB_USER ?? 'UNDEFINED') . ', Pass=' . htmlspecialchars(DB_PASS ?? 'UNDEFINED') . ', Error=' . htmlspecialchars($e->getMessage()) . '</small></h1>');
    }
    return $pdo;
}
