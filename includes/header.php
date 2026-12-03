<?php
// Buffer output so POST handlers that run after the layout header can still
// send Location/status headers (e.g. add-to-cart, delivery, checkout).
ob_start();
require_once dirname(__DIR__) . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/db/connection.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$pdo = getPDO();
$settings = getSettings($pdo);
$cartCnt = cartCount();
$wishCnt = wishlistCount();
$currentPage = $_GET['page'] ?? 'home';
$announcement = $settings['announcement'] ?? '';

$categories = [
    ['name'=>'All Categories',       'icon'=>'🏪','slug'=>''],
    ['name'=>'Phones & Tablets',     'icon'=>'📱','slug'=>'Phones & Tablets'],
    ['name'=>'Electronics',          'icon'=>'💻','slug'=>'Electronics'],
    ['name'=>'Fashion',              'icon'=>'👗','slug'=>'Fashion'],
    ['name'=>'Beauty',               'icon'=>'💄','slug'=>'Beauty'],
    ['name'=>'Home & Furniture',     'icon'=>'🛋️','slug'=>'Home & Furniture'],
    ['name'=>'Electrical & Lighting','icon'=>'💡','slug'=>'Electrical & Lighting'],
    ['name'=>'Vehicle Parts',        'icon'=>'🔧','slug'=>'Vehicle Parts'],
    ['name'=>'Spare Parts',          'icon'=>'⚙️','slug'=>'Spare Parts'],
    ['name'=>'Building Materials',   'icon'=>'🏗️','slug'=>'Building Materials'],
    ['name'=>'Heavy Duty Electrical','icon'=>'⚡','slug'=>'Heavy Duty Electrical Materials'],
    ['name'=>'Tools & Machinery',    'icon'=>'🔨','slug'=>'Tools & Machinery'],
    ['name'=>'Food & Agriculture',   'icon'=>'🌾','slug'=>'Food & Agriculture'],
    ['name'=>'Babies & Kids',        'icon'=>'🍼','slug'=>'Babies & Kids'],
    ['name'=>'Commercial Equipment', 'icon'=>'🏭','slug'=>'Commercial Equipment'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle ?? STORE_NAME) ?> — PKAY Sales Kumasi</title>
<meta name="description" content="PKAY Sales — One trusted seller in Kumasi, Ghana. Electrical, lighting, wholesale and retail. Fast delivery.">
<script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script>
<script src="/assets/js/app.js" defer></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Manrope', system-ui, sans-serif; background: #F6F7F2; }
  .btn-primary  { background:#0B3D2E; color:#fff; font-weight:600; padding:.6rem 1.2rem; border-radius:.5rem; transition:background .15s; display:inline-block; }
  .btn-primary:hover { background:#0E4A38; }
  .btn-accent   { background:#FF6B00; color:#fff; font-weight:600; padding:.6rem 1.2rem; border-radius:.5rem; transition:background .15s; display:inline-block; }
  .btn-accent:hover  { background:#e55f00; }
  .btn-outline  { border:2px solid #0B3D2E; color:#0B3D2E; font-weight:600; padding:.5rem 1.1rem; border-radius:.5rem; transition:.15s; display:inline-block; }
  .btn-outline:hover { background:#0B3D2E; color:#fff; }
  .btn-sm       { padding:.35rem .75rem; font-size:.85rem; border-radius:.4rem; }
  .card         { background:#fff; border-radius:.75rem; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid #e5e7eb; overflow:hidden; }
  .input        { width:100%; border:1px solid #d1d5db; border-radius:.5rem; padding:.5rem .75rem; font-size:.9rem; outline:none; }
  .input:focus  { border-color:#0B3D2E; box-shadow:0 0 0 2px rgba(11,61,46,.15); }
  .badge        { display:inline-flex; align-items:center; padding:.15rem .5rem; border-radius:999px; font-size:.75rem; font-weight:600; }
  .badge-green  { background:#0B3D2E; color:#fff; }
  .badge-orange { background:#FF6B00; color:#fff; }
  .badge-warn   { background:#FDE68A; color:#92400e; }
  .price-box    { background:#F6F7F2; border-radius:.75rem; padding:1rem; border:1px solid #e5e7eb; }
  .nav-link     { font-size:.875rem; color:#4b5563; transition:color .15s; }
  .nav-link:hover { color:#0B3D2E; }
  .logo-sq      { background:#0B3D2E; color:#fff; font-weight:800; padding:.4rem .6rem; border-radius:.5rem; font-size:1.1rem; display:inline-flex; align-items:center; gap:.2rem; }
  .logo-sq span { color:#FF6B00; }
</style>
</head>
<body class="min-h-screen">

<?php if ($announcement): ?>
<div style="background:#0B3D2E;color:#fff;text-align:center;padding:.45rem 1rem;font-size:.8rem;font-weight:500;">
  <?= esc($announcement) ?>
</div>
<?php endif; ?>

<!-- Top bar -->
<div class="bg-white border-b border-gray-200 hidden md:block">
  <div class="max-w-7xl mx-auto px-4 flex justify-between items-center py-1.5">
    <div class="flex gap-4 text-xs text-gray-500">
      <span>📍 Kumasi, Ghana</span>
      <span>✓ Verified single-seller store</span>
      <span>🔒 Secure checkout</span>
    </div>
    <div class="flex gap-4 text-xs">
      <a href="?page=help" class="nav-link">Help & FAQ</a>
      <a href="?page=orders" class="nav-link">Track Order</a>
      <a href="?page=wholesale" class="nav-link font-semibold" style="color:#FF6B00;">Wholesale</a>
      <span class="text-gray-400">|</span>
      <span class="nav-link">GH₵ GHS</span>
      <a href="admin/login.php" class="nav-link">Admin</a>
    </div>
  </div>
</div>

<!-- Main header -->
<header class="bg-white shadow-sm sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 py-3">
    <div class="flex items-center gap-4">
      <a href="/?page=home" class="flex-shrink-0">
        <div class="logo-sq">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
          PKAY<span>SALES</span>
        </div>
      </a>

      <form method="GET" action="/" class="flex-1 max-w-2xl">
        <input type="hidden" name="page" value="shop">
        <div class="flex">
          <input type="text" name="q" value="<?= esc($_GET['q'] ?? '') ?>"
            placeholder="Search products, SKU, brand…"
            class="input rounded-r-none flex-1" autocomplete="off">
          <button type="submit" class="btn-primary rounded-l-none px-5">🔍</button>
        </div>
      </form>

      <div class="flex items-center gap-3 flex-shrink-0">
        <a href="?page=wishlist" class="nav-link relative text-xl" title="Wishlist">
          🤍
          <?php if ($wishCnt > 0): ?>
          <span class="absolute -top-1 -right-1 badge badge-orange" style="font-size:.6rem;padding:.1rem .3rem"><?= $wishCnt ?></span>
          <?php endif; ?>
        </a>
        <a href="?page=cart" class="relative flex items-center gap-1.5 btn-outline btn-sm">
          🛒
          <?php if ($cartCnt > 0): ?>
          <span class="badge badge-orange" style="margin-left:.2rem"><?= $cartCnt ?></span>
          <?php endif; ?>
          <span class="hidden sm:inline">Cart</span>
        </a>
      </div>
    </div>

    <nav class="mt-2 flex gap-1 overflow-x-auto scrollbar-hide text-sm pb-1">
      <?php foreach ($categories as $cat): ?>
        <?php if (!$cat['slug']) continue; ?>
        <a href="?page=shop&category=<?= urlencode($cat['slug']) ?>"
           class="flex-shrink-0 px-3 py-1.5 rounded-full border border-gray-200 hover:border-pgreen hover:text-pgreen transition-all whitespace-nowrap text-xs text-gray-600 <?= ($currentPage === 'shop' && ($_GET['category'] ?? '') === $cat['slug']) ? 'bg-pgreen text-white border-pgreen' : '' ?>"
           style="<?= ($currentPage === 'shop' && ($_GET['category'] ?? '') === $cat['slug']) ? 'background:#0B3D2E;color:#fff;border-color:#0B3D2E' : '' ?>">
          <?= $cat['icon'] ?> <?= esc($cat['name']) ?>
        </a>
      <?php endforeach; ?>
      <a href="?page=wholesale" class="flex-shrink-0 px-3 py-1.5 rounded-full border-2 border-orange-500 text-xs font-semibold whitespace-nowrap" style="color:#FF6B00;border-color:#FF6B00;">
        📦 Wholesale
      </a>
    </nav>
  </div>
</header>
