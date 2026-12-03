<?php
require_once __DIR__ . '/_guard.php';
$msg = '';

// Detect the shipped default password so we can warn the owner. The seeder
// deliberately does not overwrite an existing hash (see db/seed.php).
$usingDefaultPassword = false;
try {
    $adminStmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = :id");
    $adminStmt->execute(['id' => $_SESSION['admin_id'] ?? 0]);
    $adminRow = $adminStmt->fetch();
    $usingDefaultPassword = $adminRow && password_verify('pkay123', $adminRow['password_hash']);
} catch (\Throwable $e) {
    error_log('admin password check failed: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    verify_csrf();
    try {
        saveSettings($pdo, [
            'announcement'  => trim($_POST['announcement'] ?? ''),
            'whatsapp'      => trim($_POST['whatsapp'] ?? ''),
            'pickup_fee'    => $_POST['pickup_fee'] ?? 0,
            'standard_fee'  => $_POST['standard_fee'] ?? 25,
            'express_fee'   => $_POST['express_fee'] ?? 45,
            'nationwide_fee'=> $_POST['nationwide_fee'] ?? 60,
            'promo_code'    => strtoupper(trim($_POST['promo_code'] ?? 'PKAY10')),
            'promo_percent' => $_POST['promo_percent'] ?? 10,
        ]);
        $settings = getSettings($pdo);
        $msg = 'ok:Settings saved and live on the storefront.';
    } catch (PDOException $e) {
        $msg = 'error:Could not save. Please try again.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    verify_csrf();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    try {
        $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = :id");
        $stmt->execute(['id' => $_SESSION['admin_id'] ?? 0]);
        $row = $stmt->fetch();
        if (!$row) {
            $msg = 'error:Admin account not found.';
        } elseif (!password_verify($current, $row['password_hash'])) {
            $msg = 'error:Current password is incorrect.';
        } elseif (strlen($new) < 10) {
            $msg = 'error:New password must be at least 10 characters.';
        } elseif ($new !== $confirm) {
            $msg = 'error:New passwords do not match.';
        } elseif ($new === $current) {
            $msg = 'error:New password must be different from the current password.';
        } else {
            $upd = $pdo->prepare("UPDATE admins SET password_hash = :h WHERE id = :id");
            $upd->execute([
                'h'  => password_hash($new, PASSWORD_DEFAULT),
                'id' => $_SESSION['admin_id'],
            ]);
            session_regenerate_id(true);
            $usingDefaultPassword = false;
            $msg = 'ok:Password updated. Use the new password next time you log in.';
        }
    } catch (\Throwable $e) {
        error_log('admin password change failed: ' . $e->getMessage());
        $msg = 'error:Could not update password. Please try again.';
    }
}

$waDigits = preg_replace('/\D/', '', $settings['whatsapp'] ?? '');
$waPlaceholder = ($waDigits === '' || $waDigits === '233551234567');
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Settings Admin</title><script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script>
<style>body{font-family:'Manrope',system-ui;background:#F6F7F2;}.input{width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem .75rem;font-size:.9rem;outline:none;}.input:focus{border-color:#0B3D2E;}.label{display:block;font-size:.85rem;font-weight:600;color:#374151;margin-bottom:.25rem;}</style>
</head><body>
<?php include __DIR__.'/_nav.php'; ?>
<div class="max-w-2xl mx-auto px-4 py-6">
<h1 class="text-2xl font-extrabold mb-4">⚙️ Store Settings</h1>
<?php if ($msg): ?><?php [$st,$m]=explode(':',$msg,2); ?>
<div class="rounded-lg px-4 py-3 mb-4 text-sm <?= $st==='ok'?'bg-green-50 text-green-700 border border-green-200':'bg-red-50 text-red-700 border border-red-200' ?>"><?= $st==='ok'?'✅':'❌' ?> <?= htmlspecialchars($m) ?></div>
<?php endif; ?>
<form method="POST" action="/admin/settings.php">
<?= csrf_field() ?>
<input type="hidden" name="save_settings" value="1">
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.5rem;" class="space-y-5">
  <div>
    <label class="label">Announcement Bar (shown site-wide)</label>
    <textarea name="announcement" rows="2" class="input resize-none"><?= htmlspecialchars($settings['announcement']) ?></textarea>
  </div>
  <div>
    <label class="label">WhatsApp Number</label>
    <input name="whatsapp" value="<?= htmlspecialchars($settings['whatsapp']) ?>" class="input" placeholder="+233551234567">
    <?php if ($waPlaceholder): ?>
    <p class="text-xs text-amber-700 mt-1">This is still the placeholder number. The storefront hides the WhatsApp button until you set a real number.</p>
    <?php endif; ?>
  </div>
  <div>
    <label class="label font-bold text-gray-700 text-base mb-2">Delivery Fees (GH₵)</label>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="label">Pickup (Kumasi)</label><input name="pickup_fee" type="number" step="0.01" value="<?= htmlspecialchars($settings['pickup_fee']) ?>" class="input"></div>
      <div><label class="label">Standard</label><input name="standard_fee" type="number" step="0.01" value="<?= htmlspecialchars($settings['standard_fee']) ?>" class="input"></div>
      <div><label class="label">Express</label><input name="express_fee" type="number" step="0.01" value="<?= htmlspecialchars($settings['express_fee']) ?>" class="input"></div>
      <div><label class="label">Nationwide</label><input name="nationwide_fee" type="number" step="0.01" value="<?= htmlspecialchars($settings['nationwide_fee']) ?>" class="input"></div>
    </div>
  </div>
  <div class="grid grid-cols-2 gap-3">
    <div>
      <label class="label">Promo Code</label>
      <input name="promo_code" value="<?= htmlspecialchars($settings['promo_code']) ?>" class="input" placeholder="PKAY10" style="font-family:monospace;font-weight:700">
    </div>
    <div>
      <label class="label">Promo Discount (%)</label>
      <input name="promo_percent" type="number" step="0.01" min="0" max="100" value="<?= htmlspecialchars($settings['promo_percent']) ?>" class="input">
    </div>
  </div>
  <button type="submit" class="w-full py-3 font-semibold text-white rounded-lg text-base" style="background:#0B3D2E">💾 Save Settings</button>
</div>
</form>

<hr class="my-8 border-gray-200">

<h2 class="text-xl font-extrabold mb-4">🔑 Change Admin Password</h2>
<?php if ($usingDefaultPassword): ?>
<div class="rounded-lg px-4 py-3 mb-4 text-sm bg-red-50 text-red-700 border border-red-200">
  ⚠️ You are still using the default password. Change it now before sharing the store.
</div>
<?php endif; ?>
<form method="POST" action="/admin/settings.php">
<?= csrf_field() ?>
<input type="hidden" name="change_password" value="1">
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.5rem;" class="space-y-4">
  <div>
    <label class="label">Current Password</label>
    <input type="password" name="current_password" required autocomplete="current-password" class="input">
  </div>
  <div>
    <label class="label">New Password (minimum 10 characters)</label>
    <input type="password" name="new_password" required minlength="10" autocomplete="new-password" class="input">
  </div>
  <div>
    <label class="label">Confirm New Password</label>
    <input type="password" name="confirm_password" required minlength="10" autocomplete="new-password" class="input">
  </div>
  <button type="submit" class="w-full py-3 font-semibold text-white rounded-lg text-base" style="background:#FF6B00">🔑 Update Password</button>
</div>
</form>
</div></body></html>
