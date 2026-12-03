<?php
// ============================================================
// config.php — PKAY Sales configuration
// Load environment variables and define app constants
// ============================================================

// Load .env file if it exists (dev/VPS without system env vars)
$env = [];
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v);
        }
    }
}

// System environment variables override .env file (for Render/Platform deployment)
foreach ($_ENV as $k => $v) {
    $env[$k] = $v;
}

// DB connection — parse DATABASE_URL if set, else use individual vars
function buildDsn(array $env): array {
    $url = $env['DATABASE_URL'] ?? '';
    if ($url) {
        $p = parse_url($url);
        $dsn = "pgsql:host={$p['host']};port=" . ($p['port'] ?? 5432) . ";dbname=" . ltrim($p['path'], '/');
        // Render's managed PostgreSQL requires SSL
        if (str_contains($p['host'] ?? '', 'render.com')) {
            $dsn .= ';sslmode=verify-full;sslrootcert=/etc/ssl/certs/ca-certificates.crt';
        }
        return [
            'dsn'  => $dsn,
            'user' => $p['user'] ?? '',
            'pass' => $p['pass'] ?? '',
        ];
    }
    $host = $env['DB_HOST'] ?? '127.0.0.1';
    $port = $env['DB_PORT'] ?? '5432';
    $name = $env['DB_NAME'] ?? 'pkay_sales';
    $user = $env['DB_USER'] ?? 'pkay_user';
    $pass = $env['DB_PASSWORD'] ?? '';
    return [
        'dsn'  => "pgsql:host={$host};port={$port};dbname={$name}",
        'user' => $user,
        'pass' => $pass,
    ];
}

$dbConfig = buildDsn($env);
define('DB_DSN',  $dbConfig['dsn']);
define('DB_USER', $dbConfig['user']);
define('DB_PASS', $dbConfig['pass']);

// Store constants
define('STORE_NAME',   'PKAY Sales');
define('STORE_TAGLINE','One trusted seller in Kumasi, Ghana. Retail and wholesale, checked quality, fast delivery.');
define('WHATSAPP_NO',  $env['WHATSAPP'] ?? '+233551234567');
define('APP_ENV',      $env['APP_ENV'] ?? 'development');
define('APP_URL',      $env['APP_URL'] ?? 'http://localhost:8000');

// Session security settings — hard requirements (must be set before session_start)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    if (APP_ENV === 'production') {
        ini_set('session.cookie_secure', 1);
    }
}
