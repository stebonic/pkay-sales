<?php
require_once dirname(__DIR__) . '/config.php';
session_start();
enforceHttps();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdn.tailwindcss.com; style-src 'self' 'unsafe-inline' cdn.tailwindcss.com; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self';");

require_once dirname(__DIR__) . '/db/connection.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

if (!empty($_SESSION['admin'])) {
    header('Location: /admin/index.php'); exit;
}

$error = '';
$MAX_ATTEMPTS = 5;
$LOCKOUT = 300;

$attempts = $_SESSION['login_attempts'] ?? 0;
$lastFail = $_SESSION['login_last_fail'] ?? 0;

if ($attempts >= $MAX_ATTEMPTS && (time() - $lastFail) < $LOCKOUT) {
    $wait = $LOCKOUT - (time() - $lastFail);
    $error = "Too many failed attempts. Try again in $wait seconds.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT id, password_hash FROM admins WHERE email = :e");
        $stmt->execute(['e' => $email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin']          = true;
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['login_attempts'] = 0;
            header('Location: /admin/index.php');
            exit;
        } else {
            $_SESSION['login_attempts'] = ($attempts + 1);
            $_SESSION['login_last_fail'] = time();
            $error = 'Use the demo email and password shown above.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Login — PKAY Sales</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>body{font-family:'Manrope',system-ui,sans-serif;background:#F6F7F2;}</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-sm">
  <div class="text-center mb-8">
    <div class="inline-flex items-center gap-1 px-3 py-2 rounded-xl font-extrabold text-xl mb-2" style="background:#0B3D2E;color:#fff">
      ⚡PKAY<span style="color:#FF6B00">SALES</span>
    </div>
    <div class="text-gray-500 text-sm">Admin Dashboard</div>
  </div>
  <div style="background:#fff;border-radius:1rem;box-shadow:0 2px 16px rgba(0,0,0,.08);padding:2rem">
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 mb-4 text-sm">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 mb-5 text-xs text-blue-700">
      <strong>Demo credentials:</strong><br>
      Email: admin@pkaysales.com<br>
      Password: pkay123
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input type="email" name="email" value="admin@pkaysales.com" required
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2" style="focus:ring-color:#0B3D2E">
      </div>
      <div class="mb-5">
        <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
        <input type="password" name="password" required
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none">
      </div>
      <button type="submit" class="w-full py-2.5 font-semibold text-white rounded-lg" style="background:#0B3D2E">Login to Admin</button>
    </form>
    <a href="/" class="block text-center text-sm text-gray-400 mt-4 hover:text-gray-600">← Back to storefront</a>
  </div>
</div>
</body></html>
