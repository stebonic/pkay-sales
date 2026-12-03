<?php
// Handle logout (POST + CSRF only — cannot be triggered by <img src>).
// Must run before any output so the header() redirect can send.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['logout'])) {
    verify_csrf();
    session_destroy();
    header('Location: /admin/login.php');
    exit;
}
?>
<header style="background:#0B3D2E;color:#fff;padding:.75rem 1rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;position:sticky;top:0;z-index:50">
  <div style="font-weight:800;font-size:1.1rem;display:flex;align-items:center;gap:.4rem">
    ⚡ PKAY<span style="color:#FF6B00">SALES</span> <span style="font-size:.7rem;font-weight:400;opacity:.6">Admin</span>
  </div>
  <nav style="display:flex;gap:.5rem;flex-wrap:wrap">
    <?php
    $navItems = [
      ['/admin/index.php','📊 Dashboard'],
      ['/admin/products.php','🛍️ Products'],
      ['/admin/orders.php','📦 Orders'],
      ['/admin/quotes.php','📋 Quotes'],
      ['/admin/messages.php','✉️ Messages'],
      ['/admin/settings.php','⚙️ Settings'],
      ['/','🏪 Storefront'],
    ];
    foreach ($navItems as [$href,$label]):
    ?>
    <a href="<?= htmlspecialchars($href) ?>" style="font-size:.8rem;padding:.35rem .6rem;border-radius:.35rem;background:rgba(255,255,255,0.1);color:#fff;text-decoration:none;white-space:nowrap"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="POST" action="" style="margin:0" onsubmit="return confirm('Logout?')">
    <?= csrf_field() ?>
    <input type="hidden" name="logout" value="1">
    <button type="submit" style="font-size:.8rem;padding:.35rem .6rem;border-radius:.35rem;background:rgba(255,255,255,0.1);color:#fff;border:none;cursor:pointer;white-space:nowrap">🚪 Logout</button>
  </form>
</header>

