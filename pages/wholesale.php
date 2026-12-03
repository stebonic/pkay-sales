<?php
require_once __DIR__ . '/../includes/header.php';

// RFQ rate limit: 5 attempts per 5 minutes per plan fix #7
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rfq'])) {
    if (!rate_limit('rfq', 5, 300)) {
        $msg = 'Too many RFQ requests. Please wait a few minutes before trying again.';
    } else {
        verify_csrf();
        $qty   = (int)($_POST['qty'] ?? 0);
        $pid   = (int)($_POST['product_id'] ?? 0);
        $name  = mb_substr(trim($_POST['name'] ?? ''), 0, 100);
        $phone = mb_substr(trim($_POST['phone'] ?? ''), 0, 50);
        if ($qty < 1) {
            $msg = 'Qty must be >= 1';
        } elseif ($name === '' || $phone === '') {
            $msg = 'Please enter your name and phone.';
        } else {
            $pr = getProductById($pdo, $pid);
            if ($pr) {
                $moq = (int)$pr['moq'];
                if ($qty < $moq) $qty = $moq;
                createQuote($pdo, [
                    'product_id'    => $pid,
                    'product_name'  => $pr['name'],
                    'qty'           => $qty,
                    'customer_name' => $name,
                    'phone'         => $phone,
                    'town'          => mb_substr(trim($_POST['town'] ?? 'Kumasi'), 0, 100),
                    'note'          => mb_substr(trim($_POST['note'] ?? ''), 0, 500),
                ]);
                $msg = 'Bulk quote request sent';
            } else {
                $msg = 'Product not found';
            }
        }
    }
}

$all = $pdo->query("SELECT * FROM products WHERE category='Electrical & Lighting' ORDER BY sold DESC")->fetchAll();
$quotes = $pdo->query("SELECT product_name, qty, status FROM quotes ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<h1 class="text-3xl font-extrabold">Bulk buying, without the middlemen.</h1>
<p>Order for your shop, school, church, NGO or event. Transparent tier pricing, one invoice, one delivery.</p>
<?php if ($msg) echo "<div class='bg-green-100 p-3 rounded mt-3'>".e($msg)."</div>"; ?>

<div class="grid md:grid-cols-2 gap-4 mt-4">
<div class="card">
<h2 class="font-bold">Carton Calculator</h2>
<form method="get" class="mt-2">
<input type="hidden" name="page" value="wholesale">
<select name="calc_id" class="input">
<?php foreach ($all as $a): ?>
<option value="<?= e($a['id']) ?>" <?= (($_GET['calc_id'] ?? '') == $a['id']) ? 'selected' : '' ?>><?= e($a['name']) ?> — <?= money($a['carton_price']) ?>/carton</option>
<?php endforeach; ?>
</select>
<input type="number" name="cartons" value="<?= e($_GET['cartons'] ?? 1) ?>" min="1" class="input mt-2">
<button class="btn-primary mt-2">Calculate</button>
</form>
<?php if (isset($_GET['calc_id'])):
    $cp = getProductById($pdo, (int)$_GET['calc_id']);
    $ct = max(1, (int)($_GET['cartons'] ?? 1));
    if ($cp):
        $pcsPerCtn = (int)($cp['pcs_per_carton'] ?? ((int)$cp['pcs_box'] * (int)$cp['box_ctn']));
        $pcs   = $pcsPerCtn * $ct;
        $disc  = cartonDiscount($ct);
        $total = (float)$cp['carton_price'] * $ct * (1 - $disc); ?>
<div class="mt-3">
<?= $ct ?> carton(s) = <?= $pcs ?> pcs • Discount <?= round($disc * 100) ?>% • Total <b><?= money($total) ?></b>
</div>
<form method="post" class="mt-2">
<?= csrf_field() ?>
<input type="hidden" name="action" value="add">
<input type="hidden" name="id" value="<?= (int)$cp['id'] ?>">
<input type="hidden" name="mode" value="carton">
<input type="hidden" name="qty" value="<?= $ct ?>">
<button type="submit" class="btn-accent mt-2 inline-block">Add these cartons to cart</button>
</form>
<?php else: ?>
<div class="mt-3 text-sm text-red-600">Product not found.</div>
<?php endif; ?>
<?php endif; ?>
</div>

<div class="card">
<h2 class="font-bold">Request Bulk Quote (RFQ)</h2>
<form method="post" class="mt-2 space-y-2">
<?= csrf_field() ?>
<input type="hidden" name="rfq" value="1">
<select name="product_id" class="input">
<?php foreach ($all as $a): ?>
<option value="<?= e($a['id']) ?>"><?= e($a['name']) ?> (MOQ <?= e($a['moq']) ?>)</option>
<?php endforeach; ?>
</select>
<input type="number" name="qty" required placeholder="Qty (must be >= MOQ)" class="input">
<input name="name" required placeholder="Name*" class="input">
<input name="phone" required placeholder="Phone*" class="input">
<input name="town" value="Kumasi" class="input">
<textarea name="note" placeholder="Note" class="input"></textarea>
<button name="rfq" class="btn-accent">Send RFQ</button>
</form>
</div>
</div>

<h2 class="font-bold mt-6">How it works</h2>
<p class="text-sm">1-4 pcs Retail • MOQ+ Wholesale/pc • 1 Carton Carton price • 10+ Cartons Save 5% • 50+ Cartons Save 10%</p>

<h2 class="font-bold mt-6">Recent RFQs (last 5)</h2>
<div class="card mt-2"><?php foreach ($quotes as $qq) echo "<div>".e($qq['product_name'])." — ".e((string)$qq['qty'])." pcs — ".e($qq['status'])."</div>"; ?></div>

<h2 class="font-bold mt-6">Wholesale Catalogue</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-3"><?php foreach ($all as $p) echo productCard($p); ?></div>
