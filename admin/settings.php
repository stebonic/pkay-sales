<?php
require_once __DIR__ . '/_guard.php';
$msg = '';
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
}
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
</div></body></html>
