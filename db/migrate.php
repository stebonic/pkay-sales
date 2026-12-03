<?php
/**
 * db/migrate.php — idempotent database bootstrap for container platforms.
 *
 * Runs on every container boot:
 *   1. Wait for PostgreSQL to accept connections (retry loop).
 *   2. Apply db/schema.sql (all statements are CREATE TABLE IF NOT EXISTS).
 *   3. Run db/seed.php (seeds admin/settings, products only if empty).
 *
 * Safe to run repeatedly; the schema and seed logic are idempotent.
 */
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/connection.php';

$retries = max(1, (int)(getenv('DB_CONNECT_RETRIES') ?: 30));
$delay   = 2;

$pdo = null;
for ($attempt = 1; $attempt <= $retries; $attempt++) {
    try {
        $pdo = dbConnect();
        break;
    } catch (\Throwable $e) {
        fwrite(STDERR, sprintf("[migrate] DB connect attempt %d/%d failed: %s\n", $attempt, $retries, $e->getMessage()));
        if ($attempt === $retries) {
            fwrite(STDERR, "[migrate] giving up — database unreachable\n");
            exit(1);
        }
        sleep($delay);
    }
}

/**
 * Execute every statement in a .sql file.
 */
function runSqlFile(\PDO $pdo, string $path): int {
    if (!is_file($path)) {
        throw new RuntimeException("SQL file not found: {$path}");
    }
    $sql = (string)file_get_contents($path);
    // Strip full-line `--` comments so they don't get glued to statements.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    // Split on a semicolon at end of line (or end of file). The schema and
    // seed files contain no semicolons inside string literals.
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    $count = 0;
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
        $count++;
    }
    return $count;
}

try {
    $applied = runSqlFile($pdo, __DIR__ . '/schema.sql');
    echo "[migrate] schema applied ({$applied} statements)\n";
} catch (\Throwable $e) {
    fwrite(STDERR, '[migrate] schema failed: ' . $e->getMessage() . "\n");
    exit(1);
}

try {
    require __DIR__ . '/seed.php';
} catch (\Throwable $e) {
    fwrite(STDERR, '[migrate] seed failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "[migrate] database ready\n";
