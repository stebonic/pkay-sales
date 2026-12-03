<?php
$pageTitle = !empty($_GET['category']) ? trim($_GET['category']) . ' — PKAY Sales' : 'Shop All — PKAY Sales';
require_once __DIR__ . '/../includes/header.php';

$category  = trim($_GET['category']  ?? '');
$q         = trim($_GET['q']         ?? '');
$bulk_only = !empty($_GET['bulk_only']);
$in_stock  = !empty($_GET['instock']);
$sort      = $_GET['sort'] ?? 'popular';
$pageN     = max(1, (int)($_GET['p'] ?? 1));
$perPage   = 24;
$off       = ($pageN - 1) * $perPage;
$pg        = $pageN;

$pageTitle = $category ? $category . ' — PKAY Sales' : 'Shop All — PKAY Sales';

$opts = ['category' => $category, 'q' => $q, 'bulk_only' => $bulk_only, 'in_stock' => $in_stock, 'sort' => $sort, 'limit' => $perPage, 'offset' => $off];
$products = getProducts($pdo, $opts);
$total    = countProducts($pdo, $opts);
$pages    = $total > 0 ? (int)ceil($total / $perPage) : 1;
?>
<h1 class="text-3xl font-extrabold"><?= esc($pageTitle) ?></h1>
<div class="max-w-7xl mx-auto px-4 py-6">
<div class="flex gap-6">
<?php if ($category && in_array($category, ['Vehicle Parts','Spare Parts','Building Materials'])): ?>
<div class="card mt-4 border-dashed border-2 text-center py-10">
    <h2 class="text-2xl font-bold">Coming Soon — Upload Next List</h2>
    <p>This category is reserved for the next supplier list. No fake products here.</p>
    <a href="?page=shop" class="btn-primary mt-4 inline-block">Browse Available Products</a>
</div>
<?php else: ?>
<div class="flex gap-6">
<!-- Filter sidebar -->
<aside class="hidden md:block w-52 flex-shrink-0">
<form method="GET" action="/">
<input type="hidden" name="page" value="shop">
<?php if ($category): ?><input type="hidden" name="category" value="<?= esc($category) ?>"><?php endif; ?>
<div class="card p-4 space-y-5">
<div>
    <div class="font-bold text-sm text-gray-700 mb-2">Search</div>
    <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Name, SKU, brand…" class="input text-xs">
</div>
<div class="space-y-2">
    <label class="flex items-center gap-2 text-sm cursor-pointer">
        <input type="checkbox" name="bulk_only" value="1" <?= $bulk_only ? 'checked' : '' ?>> Bulk Only
    </label>
    <label class="flex items-center gap-2 text-sm cursor-pointer">
        <input type="checkbox" name="instock" value="1" <?= $in_stock ? 'checked' : '' ?>> In Stock
    </label>
</div>
<div>
    <div class="font-bold text-sm text-gray-700 mb-2">Sort By</div>
    <select name="sort" class="input text-xs">
        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popular</option>
        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price low-high</option>
        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price high-low</option>
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Rating</option>
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
    </select>
</div>
<button class="btn-primary w-full text-sm">Filter</button>
<a href="?page=shop<?= $category ? '&category=' . urlencode($category) : '' ?>" class="block text-center text-sm text-gray-500 hover:text-gray-700">Clear Filters</a>
</div>
</form>
</aside>

<!-- Products grid -->
<main class="flex-1 min-w-0">
<div class="flex items-center justify-between mb-4">
    <div class="text-sm text-gray-500">
        <?= $total ?> product<?= $total != 1 ? 's' : '' ?>
        <?= $q ? '— matching "<strong>' . esc($q) . '</strong>"' : '' ?>
    </div>
</div>

<?php if (!$products): ?>
<div class="card p-12 text-center">
    <div class="text-5xl mb-3">🔍</div>
    <h3 class="text-xl font-bold text-gray-700 mb-2">No products found</h3>
    <p class="text-gray-400 text-sm mb-4">Try a different search term or category.</p>
    <a href="?page=shop" class="btn-primary">Browse All</a>
</div>
<?php else: ?>
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 mb-6">
    <?php foreach ($products as $p):
    $isElec = !empty($p['is_electrical']);
    $ws = (float)($p['wholesale_price'] ?? 0);
    $ret = (float)($p['retail_price'] ?? $p['price']);
    $ctn = (float)($p['carton_price'] ?? 0);
    $moq = (int)($p['moq'] ?? 1);
    $pcs_ctn = (int)($p['pcs_per_carton'] ?? ($p['pcs_box'] * $p['box_ctn']));
    $disc = $p['old_price'] && (float)$p['old_price'] > (float)$p['price']
        ? round((1 - $p['price'] / $p['old_price']) * 100) : 0;
    ?>
    <div class="card flex flex-col hover:shadow-md transition-shadow">
        <a href="?page=product&id=<?= (int)$p['id'] ?>" class="relative block">
            <div style="background:linear-gradient(135deg,#0B3D2E22,#FF6B0022);min-height:140px;" class="flex items-center justify-center text-5xl"><?= esc($p['emoji'] ?? '💡') ?></div>
            <?php if ($moq > 1): ?><span class="badge badge-green absolute top-2 left-2">MOQ <?= (int)$moq ?></span><?php endif; ?>
            <?php if ($disc > 0): ?><span class="badge badge-orange absolute top-2 right-2">-<?= $disc ?>%</span><?php endif; ?>
        </a>
        <div class="p-3 flex flex-col flex-1">
            <div class="text-xs text-gray-400 mb-1"><?= esc($p['brand'] ?? '') ?> · <?= esc($p['subcategory'] ?? '') ?></div>
            <a href="?page=product&id=<?= (int)$p['id'] ?>" class="text-sm font-semibold text-gray-800 leading-tight mb-2 hover:text-green-700 line-clamp-2 flex-1"><?= esc($p['name']) ?></a>
            <?php if ($isElec): ?>
            <div class="text-xs text-gray-500 mb-0.5">Retail: <span class="font-medium text-gray-700"><?= money($ret) ?>/pc</span></div>
            <div class="text-xs text-gray-500 mb-0.5">Wholesale: <span class="font-bold" style="color:#0B3D2E"><?= money($ws) ?>/pc</span></div>
            <div class="font-extrabold" style="color:#FF6B00"><?= money($ctn) ?> <span class="text-xs font-normal text-gray-400">/ carton</span></div>
            <div class="text-xs text-gray-400 mt-1"><?= esc((string)$p['pcs_box']) ?>pc/box × <?= esc((string)$p['box_ctn']) ?> boxes/carton = <?= $pcs_ctn ?> pcs/ctn</div>
            <?php else: ?>
            <div class="font-bold text-gray-800"><?= money((float)$p['price']) ?></div>
            <?php if ($p['wholesale_price'] && $moq > 1): ?>
            <div class="text-xs text-gray-400">Bulk: <?= money($ws) ?>/pc (MOQ <?= $moq ?>)</div>
            <?php endif; ?>
            <?php endif; ?>
            <div class="text-xs text-gray-400 mt-2 mb-3">⭐ <?= esc((string)$p['rating']) ?> · <?= esc((string)$p['sold']) ?> sold</div>
            <div class="flex gap-1.5">
                <form method="post" action="?page=cart" class="flex-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="mode" value="retail">
                    <input type="hidden" name="qty" value="1">
                    <button type="submit" class="btn-primary btn-sm flex-1 text-center text-xs">Add to Cart</button>
                </form>
                <a href="?page=product&id=<?= (int)$p['id'] ?>" class="btn-outline btn-sm text-xs">View</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav class="flex justify-center gap-1 mt-4">
    <?php if ($pg > 1): ?>
    <a href="?page=shop<?= $category ? '&category=' . urlencode($category) : '' ?>&p=<?= $pg - 1 ?>" class="btn-outline btn-sm">← Prev</a>
    <?php endif; ?>
    <?php for ($i = max(1, $pg - 2); $i <= min($pages, $pg + 2); $i++): ?>
    <a href="?page=shop<?= $category ? '&category=' . urlencode($category) : '' ?>&p=<?= $i ?>" class="btn-sm <?= $i == $pg ? 'btn-primary' : 'btn-outline' ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($pg < $pages): ?>
    <a href="?page=shop<?= $category ? '&category=' . urlencode($category) : '' ?>&p=<?= $pg + 1 ?>" class="btn-outline btn-sm">Next →</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</main>
</div>
<?php endif; ?>
</div>
