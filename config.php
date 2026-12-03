<?php
// ============================================================
// config.php — PKAY Sales configuration
// Load environment variables and define app constants
// ============================================================

// Load .env file if it exists (local dev / VPS without system env vars)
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

// Keys we accept from the real process environment (Render, Docker, systemd…).
// NOTE: PHP's default variables_order is "GPCS" (no "E"), so $_ENV is empty on
// most hosts. getenv() reads the actual process environment regardless, which
// is why we must use it here — this was the reason DATABASE_URL never reached
// the app on Render.
$envKeys = [
    'DATABASE_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD',
    'APP_ENV', 'APP_URL', 'WHATSAPP', 'PORT', 'PGSSLMODE', 'DB_CONNECT_RETRIES',
];
foreach ($envKeys as $k) {
    $v = getenv($k);
    if ($v !== false && $v !== '') {
        $env[$k] = $v;
    }
}
// Fallbacks for SAPIs that expose env vars via $_ENV / $_SERVER only.
foreach ([$_ENV, $_SERVER] as $source) {
    foreach ($envKeys as $k) {
        if (isset($source[$k]) && is_string($source[$k]) && $source[$k] !== '') {
            $env[$k] = $source[$k];
        }
    }
}

/**
 * Build the PDO DSN + credentials from DATABASE_URL or individual DB_* vars.
 *
 * SSL policy:
 *  - An explicit `?sslmode=` in DATABASE_URL wins.
 *  - Otherwise PGSSLMODE wins.
 *  - Otherwise: require SSL for Render's external hostname
 *    (*.render.com), and "prefer" for Render's internal hostname
 *    (dpg-xxxx-a) and localhost. "prefer" negotiates SSL when available and
 *    falls back to plaintext, which works for both internal Render Postgres
 *    and a local dev server.
 */
function buildDsn(array $env): array {
    $url = trim((string)($env['DATABASE_URL'] ?? ''));

    if ($url !== '') {
        $p = parse_url($url);
        if ($p === false || empty($p['host'])) {
            throw new RuntimeException('DATABASE_URL is set but could not be parsed.');
        }

        $host = $p['host'];
        $port = $p['port'] ?? 5432;
        $name = ltrim((string)($p['path'] ?? ''), '/');
        if ($name === '') {
            $name = $env['DB_NAME'] ?? 'pkay_sales';
        }

        $sslmode = null;
        if (!empty($p['query'])) {
            parse_str($p['query'], $query);
            if (!empty($query['sslmode'])) {
                $sslmode = (string)$query['sslmode'];
            }
        }
        if ($sslmode === null && !empty($env['PGSSLMODE'])) {
            $sslmode = (string)$env['PGSSLMODE'];
        }
        if ($sslmode === null) {
            $sslmode = str_contains($host, '.render.com') ? 'require' : 'prefer';
        }

        return [
            'dsn'  => "pgsql:host={$host};port={$port};dbname={$name};sslmode={$sslmode}",
            'user' => isset($p['user']) ? rawurldecode($p['user']) : '',
            'pass' => isset($p['pass']) ? rawurldecode($p['pass']) : '',
        ];
    }

    $host = $env['DB_HOST'] ?? '127.0.0.1';
    $port = $env['DB_PORT'] ?? '5432';
    $name = $env['DB_NAME'] ?? 'pkay_sales';
    $user = $env['DB_USER'] ?? 'pkay_user';
    $pass = $env['DB_PASSWORD'] ?? '';
    $sslmode = $env['PGSSLMODE'] ?? (str_contains($host, '.render.com') ? 'require' : 'prefer');

    return [
        'dsn'  => "pgsql:host={$host};port={$port};dbname={$name};sslmode={$sslmode}",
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

/**
 * Redirect to HTTPS and send HSTS in production. No-op in CLI so migrations
 * and seed scripts are never blocked by the web-only redirect.
 */
function enforceHttps(): void {
    if (PHP_SAPI === 'cli' || APP_ENV !== 'production') {
        return;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on');
    if (!$isHttps) {
        $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
        $uri  = (string)($_SERVER['REQUEST_URI'] ?? '/');
        if ($uri === '' || $uri[0] !== '/') {
            $uri = '/';
        }
        header('Location: https://' . $host . $uri, true, 301);
        exit;
    }
    header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
}

// Session security settings — hard requirements (must be set before session_start)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    if (APP_ENV === 'production') {
        ini_set('session.cookie_secure', 1);
    }
}
