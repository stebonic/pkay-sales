<?php
require_once __DIR__ . '/../includes/header.php';

$pageTitle = 'PKAY Sales — Electrical Wholesale & Retail, Kumasi Ghana';

$lowMoqProducts = getProducts($pdo, ['category' => 'Electrical & Lighting', 'moq_min' => 10, 'moq_max' => 49, 'limit' => 8, 'sort' => 'popular']);
$cartonProducts = getProducts($pdo, ['category' => 'Electrical & Lighting', 'moq_min' => 500, 'limit' => 8, 'sort' => 'popular']);
$featuredProducts = getProducts($pdo, ['category' => 'Electrical & Lighting', 'limit' => 8, 'sort' => 'popular']);

$catCounts = [];
try {
    $rows = $pdo->query("SELECT category, COUNT(*) as cnt FROM products WHERE active=true GROUP BY category")->fetchAll();
    foreach ($rows as $r) $catCounts[$r['category']] = $r['cnt'];
} catch (\Exception $e) {}

$allCategories = [
    ['name' => 'Electrical & Lighting', 'icon' => '💡', 'slug' => 'Electrical & Lighting'],
    ['name' => 'Heavy Duty Electrical', 'icon' => '⚡', 'slug' => 'Heavy Duty Electrical Materials'],
    ['name' => 'Phones & Tablets', 'icon' => '📱', 'slug' => 'Phones & Tablets'],
    ['name' => 'Electronics', 'icon' => '💻', 'slug' => 'Electronics'],
    ['name' => 'Fashion', 'icon' => '👗', 'slug' => 'Fashion'],
    ['name' => 'Home & Furniture', 'icon' => '🛋️', 'slug' => 'Home & Furniture'],
    ['name' => 'Beauty', 'icon' => '💄', 'slug' => 'Beauty'],
    ['name' => 'Tools & Machinery', 'icon' => '🔨', 'slug' => 'Tools & Machinery'],
    ['name' => 'Food & Agriculture', 'icon' => '🌾', 'slug' => 'Food & Agriculture'],
    ['name' => 'Babies & Kids', 'icon' => '🍼', 'slug' => 'Babies & Kids'],
    ['name' => 'Commercial Equipment', 'icon' => '🏭', 'slug' => 'Commercial Equipment'],
    ['name' => 'Vehicle Parts', 'icon' => '🔧', 'slug' => 'Vehicle Parts'],
    ['name' => 'Spare Parts', 'icon' => '⚙️', 'slug' => 'Spare Parts'],
    ['name' => 'Building Materials', 'icon' => '🏗️', 'slug' => 'Building Materials'],
];

function productCard(array $p): string {
    $img = '<div style="background:linear-gradient(135deg,#0B3D2E22,#FF6B0022);min-height:140px;" class="flex items-center justify-center text-5xl">' . esc($p['emoji'] ?? '💡') . '</div>';
    $isElec = !empty($p['is_electrical']);
    $ws = (float)($p['wholesale_price'] ?? 0);
    $ret = (float)($p['retail_price'] ?? $p['price']);
    $ctn = (float)($p['carton_price'] ?? 0);
    $moq = (int)($p['moq'] ?? 1);
    $pcsCtn = (int)($p['pcs_per_carton'] ?? ($p['pcs_box'] * $p['box_ctn']));

    $url = '/?page=product&id=' . (int)$p['id'];

    $priceHtml = $isElec
        ? '<div class="text-xs text-gray-500 mb-1">Retail: <span class="font-semibold text-gray-700">' . money($ret) . '</span></div>
           <div class="text-xs text-gray-500 mb-1">Wholesale: <span class="font-bold" style="color:#0B3D2E">' . money($ws) . '/pc</span> (MOQ ' . $moq . ')</div>
           <div class="font-extrabold text-base" style="color:#FF6B00">' . money($ctn) . ' / carton</div>'
        : '<div class="font-bold text-lg text-gray-800">' . money((float)$p['price']) . '</div>';

    $moqBadge = $moq > 1 ? '<span class="badge badge-green absolute top-2 left-2">MOQ ' . esc((string)$moq) . '</span>' : '';

    return '<a href="' . esc($url) . '" class="card flex flex-col hover:shadow-md transition-shadow">
      <div class="relative">' . $img . $moqBadge . '</div>
      <div class="p-3 flex flex-col flex-1">
        <div class="text-xs text-gray-400 mb-1">' . esc($p['brand'] ?? '') . ' · ' . esc($p['subcategory'] ?? '') . '</div>
        <div class="text-sm font-semibold text-gray-800 leading-tight mb-2 line-clamp-2">' . esc($p['name']) . '</div>
        ' . $priceHtml . '
        <div class="text-xs text-gray-400 mt-2">⭐ ' . esc((string)$p['rating']) . ' · ' . esc((string)$p['sold']) . ' sold</div>
        <form method="post" action="?page=cart" class="mt-3">
        ' . csrf_field() . '
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="id" value="' . (int)$p['id'] . '">
        <input type="hidden" name="mode" value="retail">
        <input type="hidden" name="qty" value="1">
        <button type="submit" class="btn-primary btn-sm flex-1 text-center text-xs w-full">Add to Cart</button>
        </form>
      </div>
    </a>';
}
?>
<div class="max-w-7xl mx-auto px-4 py-6">
<div class="flex gap-6">
<aside class="hidden lg:block w-56 flex-shrink-0">
<div class="card p-4 sticky top-24">
<h3 class="font-bold text-sm mb-3" style="color:#0B3D2E">SHOP BY CATEGORY</h3>
<ul class="space-y-1">
<?php foreach ($allCategories as $cat): ?>
<li>
<a href="/?page=shop&category=<?= urlencode($cat['slug']) ?>" class="flex items-center justify-between text-sm py-1.5 px-2 rounded hover:bg-green-50 transition-colors group">
<span><?= $cat['icon'] ?> <?= esc($cat['name']) ?></span>
<span class="text-xs text-gray-400"><?= $catCounts[$cat['slug']] ?? 0 ?></span>
</a>
</li>
<?php endforeach; ?>
</ul>
</div>
</aside>
<main class="flex-1 min-w-0">
<div class="rounded-2xl mb-6 overflow-hidden relative" style="background:linear-gradient(135deg,#0B3D2E 0%,#1a5c45 60%,#0E4A38 100%);min-height:280px;">
<div class="absolute inset-0 opacity-10" style="background-image:radial-gradient(circle,#fff 1px,transparent 1px);background-size:24px 24px;"></div>
<div class="relative z-10 p-8 md:p-12">
<div class="inline-flex items-center gap-2 text-xs font-semibold mb-4 px-3 py-1.5 rounded-full" style="background:rgba(255,107,0,0.2);color:#FF6B00;">
⚡ ONE TRUSTED SELLER • KUMASI, GHANA
</div>
<h1 class="text-2xl md:text-4xl font-extrabold text-white leading-tight mb-3">
Everything for home,<br>shop & site —<br>
<span style="color:#FF6B00;">retail + wholesale.</span>
</h1>
<p class="text-green-200 text-sm mb-6 max-w-md">Electrical, lighting, fans, solar & more. Checked quality, transparent pricing, fast Kumasi delivery.</p>
<div class="flex flex-wrap gap-3">
<a href="/?page=wholesale" class="btn-accent">📦 Shop Electrical Wholesale</a>
<a href="/?page=wholesale#rfq" class="btn-outline" style="border-color:#fff;color:#fff">Get Bulk Quote</a>
</div>
<div class="mt-6 flex gap-6 text-xs text-green-300">
<span>✓ 73 electrical product lines</span>
<span>✓ MOQ from 10 pcs</span>
<span>✓ Same-day Kumasi delivery</span>
</div>
</div>
</div>

<?php
$promoCode = $settings['promo_code'] ?? 'PKAY10';
$promoPercent = $settings['promo_percent'] ?? 10;
?>
<div class="rounded-xl mb-6 p-4 flex flex-wrap items-center justify-between gap-3" style="background:#FFF7ED;border:2px solid #FF6B00;">
<div class="flex items-center gap-3">
<span class="text-2xl">🏷️</span>
<div>
<div class="font-bold text-gray-800">Use code <span style="color:#FF6B00;font-family:monospace"><?= esc($promoCode) ?></span> for <?= (int)$promoPercent ?>% off your order</div>
<div class="text-xs text-gray-500">Applied at checkout • All categories • Single-use per order</div>
</div>
</div>
<a href="/?page=shop" class="btn-accent btn-sm">Shop Now</a>
</div>

<?php if ($lowMoqProducts): ?>
<section class="mb-8">
<div class="flex items-center justify-between mb-3">
<h2 class="text-xl font-bold text-gray-800">⚡ LOW MOQ DEALS <span class="text-sm font-normal text-gray-500 ml-2">MOQ 10–49 pcs</span></h2>
<a href="/?page=shop&category=Electrical+%26+Lighting&moq_min=10&moq_max=49" class="text-sm font-semibold" style="color:#FF6B00;">See all →</a>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3">
<?php foreach (array_slice($lowMoqProducts, 0, 4) as $p): echo productCard($p); endforeach; ?>
</div>
</section>
<?php endif; ?>

<?php if ($cartonProducts): ?>
<section class="mb-8">
<div class="flex items-center justify-between mb-3">
<h2 class="text-xl font-bold text-gray-800">📦 FACTORY CARTON DEALS <span class="text-sm font-normal text-gray-500 ml-2">MOQ 500 pcs</span></h2>
<a href="/?page=shop&category=Electrical+%26+Lighting&moq_min=500" class="text-sm font-semibold" style="color:#FF6B00;">See all →</a>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3">
<?php foreach (array_slice($cartonProducts, 0, 4) as $p): echo productCard($p); endforeach; ?>
</div>
</section>
<?php endif; ?>

<section class="mb-8">
<h2 class="text-xl font-bold text-gray-800 mb-4">🏪 Browse by Category</h2>
<div class="grid grid-cols-3 md:grid-cols-5 gap-3">
<?php foreach ($allCategories as $cat):
$cnt = $catCounts[$cat['slug']] ?? 0;
$cs = in_array($cat['slug'], ['Vehicle Parts', 'Spare Parts', 'Building Materials']);
?>
<a href="/?page=shop&category=<?= urlencode($cat['slug']) ?>" class="card p-3 text-center hover:shadow-md transition-shadow <?= $cs ? 'opacity-60' : '' ?>">
<div class="text-3xl mb-1"><?= $cat['icon'] ?></div>
<div class="text-xs font-semibold text-gray-700 leading-tight"><?= esc($cat['name']) ?></div>
<div class="text-xs text-gray-400 mt-1"><?= $cs ? 'Coming soon' : "$cnt items" ?></div>
</a>
<?php endforeach; ?>
</div>
</section>

<section class="mb-8 rounded-xl overflow-hidden" style="background:linear-gradient(135deg,#0B3D2E,#1a5c45)">
<div class="p-6">
<h2 class="text-xl font-bold text-white mb-1">📊 Bigger Qty, Better Price</h2>
<p class="text-green-200 text-sm mb-5">Our tiered pricing — always transparent, always fair.</p>
<div class="grid grid-cols-2 md:grid-cols-5 gap-3">
<?php
$tiers = [
    ['qty' => '1 pc', 'label' => 'Retail', 'desc' => 'Walk-in price', 'color' => '#F6F7F2', 'txt' => '#0B3D2E'],
    ['qty' => 'MOQ+ pcs', 'label' => 'Wholesale/pc', 'desc' => 'Save 20–45%', 'color' => '#FF6B00', 'txt' => '#fff'],
    ['qty' => '1 Carton', 'label' => 'Carton price', 'desc' => 'Factory rate', 'color' => '#fff', 'txt' => '#0B3D2E'],
    ['qty' => '10+ Cartons', 'label' => 'Save 5%', 'desc' => 'On carton price', 'color' => '#FDE68A', 'txt' => '#92400e'],
    ['qty' => '50+ Cartons', 'label' => 'Save 10%', 'desc' => 'On carton price', 'color' => '#22C55E', 'txt' => '#fff'],
];
foreach ($tiers as $t):
?>
<div class="rounded-lg p-3 text-center" style="background:<?= $t['color'] ?>;color:<?= $t['txt'] ?>">
<div class="text-xs font-bold mb-1"><?= esc($t['qty']) ?></div>
<div class="font-extrabold text-sm"><?= esc($t['label']) ?></div>
<div class="text-xs opacity-80 mt-0.5"><?= esc($t['desc']) ?></div>
</div>
<?php endforeach; ?>
</div>
<div class="mt-4 flex gap-3">
<a href="/?page=wholesale" class="btn-accent btn-sm">View Wholesale Catalogue</a>
<a href="/?page=wholesale#calc" class="btn-outline btn-sm" style="border-color:#fff;color:#fff">Carton Calculator</a>
</div>
</div>
</section>

<section class="mb-8">
<h2 class="text-xl font-bold text-gray-800 mb-4">✅ Why PKAY Sales?</h2>
<div class="grid md:grid-cols-4 gap-3">
<?php
$whys = [
    ['icon' => '🏅', 'title' => 'Verified Seller', 'desc' => 'Single seller. No fake shops, no random vendors.'],
    ['icon' => '🚀', 'title' => 'Fast Delivery', 'desc' => 'Kumasi same-day on select orders. Nationwide 1–3 days.'],
    ['icon' => '↩️', 'title' => 'Easy Returns', 'desc' => '48-hour return window on verified quality issues.'],
    ['icon' => '🛡️', 'title' => 'Buyer Protection', 'desc' => 'Pay on delivery available. Cash, MoMo, card.'],
];
foreach ($whys as $w):
?>
<div class="card p-4 text-center">
<div class="text-3xl mb-2"><?= $w['icon'] ?></div>
<div class="font-bold text-sm text-gray-800 mb-1"><?= esc($w['title']) ?></div>
<div class="text-xs text-gray-500"><?= esc($w['desc']) ?></div>
</div>
<?php endforeach; ?>
</div>
</section>

<section class="mb-8">
<h2 class="text-xl font-bold text-gray-800 mb-4">💬 What Buyers Say</h2>
<div class="grid md:grid-cols-3 gap-4">
<?php
$testimonials = [
    ['name' => 'Ama Boateng', 'loc' => 'Kumasi', 'text' => 'Ordered 2 cartons of pillar lights. Delivered same day. Exactly as described. Will buy again!', 'rating' => 5],
    ['name' => 'Kwame Asante', 'loc' => 'Accra', 'text' => 'Got a bulk quote on WhatsApp within 10 minutes. The price ladder is very clear. No surprises.', 'rating' => 5],
    ['name' => 'Efua Mensah', 'loc' => 'Tema', 'text' => 'Flood lights arrived well-packaged. PKAY10 promo worked at checkout. Saved me good money.', 'rating' => 5],
];
foreach ($testimonials as $t):
?>
<div class="card p-4">
<div class="flex mb-2">
<?php for ($s = 0; $s < $t['rating']; $s++) echo '<span style="color:#FF6B00">★</span>'; ?>
</div>
<p class="text-sm text-gray-600 mb-3 italic">"<?= esc($t['text']) ?>"</p>
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-white text-xs" style="background:#0B3D2E"><?= strtoupper(substr($t['name'], 0, 1)) ?></div>
<div>
<div class="text-xs font-semibold text-gray-800"><?= esc($t['name']) ?></div>
<div class="text-xs text-gray-400"><?= esc($t['loc']) ?></div>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
</section>

<?php if ($featuredProducts): ?>
<section class="mb-8">
<div class="flex items-center justify-between mb-3">
<h2 class="text-xl font-bold text-gray-800">💡 Wholesale Catalogue Preview</h2>
<a href="/?page=wholesale" class="text-sm font-semibold" style="color:#FF6B00;">Full catalogue →</a>
</div>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3">
<?php foreach (array_slice($featuredProducts, 0, 8) as $p): echo productCard($p); endforeach; ?>
</div>
</section>
<?php endif; ?>

</main>
</div>
</div>
