<?php
// ============================================================
// includes/csrf.php — CSRF token generation and verification
// ============================================================
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES | ENT_HTML5, 'UTF-8') . '">';
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        if (!headers_sent()) http_response_code(403);
        die('<h2 style="font-family:sans-serif;padding:2rem">Invalid request. Please go back and try again.</h2>');
    }
}

function e(?string $v): string {
    return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ============================================================
// Simple session-based rate limiter for public forms
// ============================================================
function rate_limit(string $key, int $maxPerWindow = 5, int $windowSeconds = 300): bool {
    $sessionKey = 'rl_' . $key;
    $now = time();
    $hits = $_SESSION[$sessionKey] ?? [];
    // Remove hits outside the window
    $hits = array_filter($hits, fn($t) => ($now - $t) < $windowSeconds);
    if (count($hits) >= $maxPerWindow) {
        return false; // Rate limit exceeded
    }
    $hits[] = $now;
    $_SESSION[$sessionKey] = array_values($hits);
    return true; // Allowed
}
