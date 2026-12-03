<?php
require_once __DIR__ . '/../config.php';

/**
 * Open a PDO connection. Throws on failure so callers (e.g. db/migrate.php)
 * can retry while the database is still starting up.
 */
function dbConnect(): \PDO {
    static $pdo = null;
    if ($pdo instanceof \PDO) {
        return $pdo;
    }
    $pdo = new \PDO(DB_DSN, DB_USER, DB_PASS, [
        \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        \PDO::ATTR_EMULATE_PREPARES   => false,
        \PDO::ATTR_TIMEOUT            => 10,
    ]);
    return $pdo;
}

/**
 * Request-safe connection wrapper. On failure logs the real error and serves
 * a generic 503 page so credentials / DSN never leak to visitors.
 */
function getPDO(): \PDO {
    try {
        return dbConnect();
    } catch (\Throwable $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        die('<h1 style="font-family:sans-serif;padding:2rem">Service temporarily unavailable</h1>'
            . '<p style="color:#666;font-family:sans-serif;padding:0 2rem">The store database could not be reached. Please try again shortly.</p>');
    }
}
