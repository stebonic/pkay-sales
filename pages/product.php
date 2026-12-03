<?php
require_once __DIR__ . '/../includes/header.php';

// Add to cart via POST + CSRF only per plan fixes #1 and #2
$addMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    verify_csrf();
    $pid  = (int)($_POST['id'] ?? 0);
    $mode = $_POST['mode'] ?? 'retail';
    if (!in_array($mode, ['retail', 'bulk', 'carton'])) $mode = 'retail';
    $qty  = max(1, (int)($_POST['qty'] ?? 1));
    if ($pid > 0) {
        $pr = getProductById($pdo, $pid);
        if ($pr) {
            $moq   = (int)$pr['moq'];
            $pcsC  = (int)$pr['pcs_per_carton'];
            $stock = (int)$pr['stock'];
            $ctnSt = $pcsC > 0 ? (int)floor($stock / $pcsC) : 0;
            if ($mode === 'bulk' && $qty < $moq) $qty = $moq;
            if ($mode === 'carton' && $qty > $ctnSt) $qty = max(1, $ctnSt);
            $cart = $_SESSION['cart'] ?? [];
            $cartKey = $pid . '_' . $mode;
            if (isset($cart[$cartKey])) $cart[$cartKey]['qty'] += $qty;
            else $cart[$cartKey] = ['product_id' => $pid, 'mode' => $mode, 'qty' => $qty, 'name' => $pr['name']];
            $_SESSION['cart'] = $cart;
            $addMsg = 'Added to cart';
        }
    }
    header('Location: ?page=cart');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$p = getProductById($pdo, $id);
if (!$p) {
    echo "<p>Product not found.</p>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}
$pcs = pcsPerCarton((int)$p['pcs_box'], (int)$p['box_ctn']);
$maxCarton = floor($p['stock'] / $pcs);
?>
<div class="text-sm text-gray-500">Home / <?=e($p['category'])?> / <?=e($p['subcategory'])?> / <?=e($p['name'])?></div>
<div class="grid md:grid-cols-2 gap-6 mt-4">
<div><img src="/assets/img/<?=e($p['image_key'] ?: 'pillar')?>.png" onerror="this.onerror=null;this.src='/assets/img/pillar.png'" class="w-full rounded-2xl bg-white p-4"><div class="mt-2">⭐ <?=e($p['rating'])?> (<?=e($p['reviews'])?> reviews) • <?=e($p['sold'])?> sold • Stock <?=e($p['stock'])?> pcs (<?=floor($p['stock'] / max(1, $pcs))?> cartons)</div></div>
<div>
<h1 class="text-3xl font-extrabold"><?=e($p['name'])?></h1>
<p class="text-gray-500">SKU <?=e($p['sku'])?> • Model <?=e($p['model'])?> • Brand <?=e($p['brand'])?> • Wattage <?=e($p['wattage'])?></p>
<div class="price-box mt-4"><div class="grid grid-cols-3 gap-2 text-center"><div><div class="text-xs">RETAIL 1 pc</div><b class="text-xl"><?=money($p['retail_price'])?></b></div><div><div class="text-xs">WHOLESALE MOQ+</div><b class="text-xl"><?=money($p['wholesale_price'])?>/pc</b></div><div><div class="text-xs">CARTON PRICE</div><b class="text-xl text-[#FF6B00]"><?=money($p['carton_price'])?></b></div></div><p class="text-sm mt-2">✅ Verified Supplier • SHI FANG • MOQ <?=e($p['moq'])?> • <?=e($p['pcs_box'])?> pcs/box • <?=e($p['box_ctn'])?> boxes/carton = <?=$pcs?> pcs/carton</p></div>
<?php if (!empty($p['description']) && str_contains($p['description'], 'corrected')) echo "<div class='bg-[#FFFBEB] p-3 rounded mt-2 text-sm'>".e($p['description'])."</div>"; ?>
<form method="post" class="mt-4 flex flex-wrap gap-2">
<?= csrf_field() ?>
<input type="hidden" name="add_to_cart" value="1">
<input type="hidden" name="id" value="<?=e($p['id'])?>">
<label class="label">Mode</label>
<select name="mode" class="input !w-40">
<option value="retail">Retail — 1 pc</option>
<option value="bulk">Wholesale — MOQ <?=e($p['moq'])?></option>
<option value="carton">Buy by Carton</option>
</select>
<label class="label">Qty</label>
<input type="number" name="qty" value="1" min="1" max="<?=max(1, $p['stock'])?>" class="input !w-24">
<button type="submit" class="btn-primary">Add to Cart</button>
<button type="button" class="btn-accent" onclick="document.getElementById('buyNowForm').submit()">Buy Now</button>
</form>
<form id="buyNowForm" method="post" action="?page=checkout" style="display:none">
<?= csrf_field() ?>
<input type="hidden" name="action" value="place">
<input type="hidden" name="customer_name" value="">
<input type="hidden" name="phone" value="">
<input type="hidden" name="town" value="Kumasi">
<input type="hidden" name="address" value="">
<input type="hidden" name="payment_method" value="Cash on Delivery">
<input type="hidden" name="quick_add_id" value="<?=e($p['id'])?>">
<input type="hidden" name="quick_add_mode" value="retail">
<input type="hidden" name="quick_add_qty" value="1">
</form>
<p class="text-sm mt-2">Minimum Order: <?=e($p['moq'])?> pcs for wholesale. Carton max: <?=$maxCarton?> cartons.</p>
<div class="mt-4"><b>Description</b><p><?=e($p['description'])?></p></div>
<h3 class="font-bold mt-4">Specifications</h3>
<table class="w-full text-sm bg-white rounded mt-2">
<tr><td class="p-2">SKU</td><td><?=e($p['sku'])?></td></tr>
<tr><td class="p-2">Brand / Model</td><td><?=e($p['brand'])?> / <?=e($p['model'])?></td></tr>
<tr><td class="p-2">Wattage / Voltage</td><td><?=e($p['wattage'])?> / 220-240V</td></tr>
<tr><td class="p-2">Pcs/Box • Box/CTN • Pcs/Carton</td><td><?=e($p['pcs_box'])?> • <?=e($p['box_ctn'])?> • <?=$pcs?></td></tr>
<tr><td class="p-2">MOQ / Carton / Wholesale / Retail</td><td><?=e($p['moq'])?> / <?=money($p['carton_price'])?> / <?=money($p['wholesale_price'])?> / <?=money($p['retail_price'])?></td></tr>
<tr><td class="p-2">Supplier</td><td>SHI FANG • Price-list 21/05/2026</td></tr>
</table>
<h3 class="font-bold mt-4">Wholesale Price Ladder</h3>
<table class="w-full text-sm bg-white rounded mt-2">
<tr class="font-bold"><td class="p-2">Tier</td><td>Qty</td><td>Unit</td><td>Total</td></tr>
<tr><td class="p-2">Retail</td><td>1 pc</td><td><?=money($p['retail_price'])?></td><td><?=money($p['retail_price'])?></td></tr>
<tr><td class="p-2">Wholesale MOQ</td><td><?=e($p['moq'])?> pcs</td><td><?=money($p['wholesale_price'])?></td><td><?=money($p['moq'] * $p['wholesale_price'])?></td></tr>
<tr><td class="p-2">1 Carton</td><td><?=$pcs?> pcs</td><td><?=money($p['carton_price'])?>/carton</td><td><?=money($p['carton_price'])?></td></tr>
<tr><td class="p-2">10 Cartons -5%</td><td><?=10 * $pcs?> pcs</td><td><?=money($p['carton_price'] * 0.95)?></td><td><?=money($p['carton_price'] * 10 * 0.95)?></td></tr>
<tr><td class="p-2">50 Cartons -10%</td><td><?=50 * $pcs?> pcs</td><td><?=money($p['carton_price'] * 0.90)?></td><td><?=money($p['carton_price'] * 50 * 0.90)?></td></tr>
</table>
<div class="mt-4"><b>Delivery</b><p class="text-sm">Kumasi same-day on selected orders. Nationwide 1-3 working days after WhatsApp confirmation. Pickup free in Kumasi. Cash on Delivery, MTN MoMo, Telecel Cash, bank transfer or card. For carton orders, delivery is quoted by town in RFQ - Tema / Kumasi pickup available.</p></div>
</div></div>

<h2 class="text-2xl font-bold mt-8">Related products</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-3">
<?php
$st = $pdo->prepare("SELECT * FROM products WHERE category=:cat AND id!=:id LIMIT 4");
$st->execute(['cat' => $p['category'], 'id' => $p['id']]);
foreach ($st->fetchAll() as $r) echo productCard($r);
?>
</div>
