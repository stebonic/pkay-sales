<?php
require_once __DIR__ . '/../includes/header.php';

// All cart mutations via POST + CSRF only — no GET-based mutations
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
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
            }
        }
        header('Location: ?page=cart');
        exit;
    }

    if ($action === 'remove' && !empty($_POST['key'])) {
        unset($_SESSION['cart'][$_POST['key']]);
        header('Location: ?page=cart');
        exit;
    }

    if ($action === 'update') {
        foreach ($_POST['qty'] ?? [] as $k => $v) {
            if (isset($_SESSION['cart'][$k])) {
                if ((int)$v <= 0) unset($_SESSION['cart'][$k]);
                else $_SESSION['cart'][$k]['qty'] = max(1, (int)$v);
            }
        }
        header('Location: ?page=cart');
        exit;
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        header('Location: ?page=cart');
        exit;
    }

    if ($action === 'promo') {
        $_SESSION['promo'] = trim($_POST['promo'] ?? '');
        $code = strtoupper($_SESSION['promo']);
        if ($code === strtoupper($settings['promo_code'])) {
            $msg = '✓ ' . strtoupper($_SESSION['promo']) . ' applied';
        } else {
            $msg = 'That code is not valid';
            unset($_SESSION['promo']);
        }
    }

    if ($action === 'delivery') {
        $allowedDelivery = ['pickup', 'standard', 'express', 'nationwide'];
        $choice = (string)($_POST['delivery'] ?? 'standard');
        $_SESSION['delivery'] = in_array($choice, $allowedDelivery, true) ? $choice : 'standard';
        unset($_SESSION['delivery_fee'], $_SESSION['delivery_label']);
        header('Location: ?page=cart');
        exit;
    }
}

$t = cartTotals($pdo, $_SESSION['cart'] ?? [], $settings);
?>
<h1 class="text-3xl font-extrabold">Cart</h1><?php if (!empty($msg)) echo "<div class='bg-green-100 p-3 rounded mt-2'>".e($msg)."</div>";?>
<?php if (!$t['lines']):?>
<p class="mt-4">Your cart is empty.</p><?php else:?>
<div class="grid lg:grid-cols-3 gap-4 mt-4">
<div class="lg:col-span-2 space-y-3">
<?php foreach ($t['lines'] as $k => $ln): $p = $ln['product']; $key = $p['id'] . '_' . $ln['mode']; ?>
<div class="card flex gap-3">
<img src="<?=e(productImage($p['image_key'] ?? null))?>" data-fallback="/assets/img/pillar.png" class="w-20 h-20 object-cover rounded">
<div class="flex-1">
<b><?=e($p['name'])?></b>
<div class="text-sm"><?=e(ucfirst($ln['mode']))?> • <?=money($ln['unit'])?> each<?php if ($ln['mode'] === 'carton') echo " • {$ln['qty']} carton(s) = {$ln['pcs']} pcs • " . money($ln['unit']) . " / carton"; ?></div>
<form method="post" class="mt-2 flex gap-1">
<?= csrf_field() ?>
<input type="hidden" name="action" value="update">
<input type="hidden" name="key" value="<?=e($key)?>">
<input type="number" name="qty[<?=e($key)?>]" value="<?=e($ln['qty'])?>" min="1" class="input !w-20 inline">
<button type="submit" class="btn-outline btn-sm text-xs">Update</button>
</form>
</div>
<div class="font-bold"><?=money($ln['line_total'])?></div>
<form method="post" class="mt-2">
<?= csrf_field() ?>
<input type="hidden" name="action" value="remove">
<input type="hidden" name="key" value="<?=e($key)?>">
<button type="submit" class="text-red-600 text-sm">Remove</button>
</form>
</div>
<?php endforeach; ?>
</div>
<div>
<div class="card">
<h2 class="font-bold">Order Summary</h2>
<div class="flex justify-between mt-2"><span>Subtotal</span><b><?=money($t['subtotal'])?></b></div>
<div class="flex justify-between"><span>Bulk savings</span><b><?=money($t['savings'])?></b></div>
<div class="flex justify-between"><span>Promo (<?=e($settings['promo_code'])?>)</span><b>-<?=money($t['promo'])?></b></div>
<div class="flex justify-between"><span>Delivery</span><b><?=money($t['delivery'])?></b></div>
<div class="flex justify-between text-xl mt-2"><span>Total</span><b><?=money($t['total'])?></b></div>

<form method="post" class="mt-3 flex gap-2">
<?= csrf_field() ?>
<input type="hidden" name="action" value="promo">
<input name="promo" placeholder="Try PKAY10" class="input">
<button class="btn-outline">Apply</button>
</form>

<form method="post" class="mt-3 space-y-1">
<?php
$currentDelivery = $_SESSION['delivery'] ?? 'standard';
$fees = [['Pickup Free', 'pickup', 0], ['Standard', 'standard', $settings['standard_fee']], ['Express', 'express', $settings['express_fee']], ['Nationwide', 'nationwide', $settings['nationwide_fee']]];
foreach ($fees as $f):
?>
<label class="flex gap-2">
<input type="radio" name="delivery" value="<?=e($f[1])?>" <?= $currentDelivery === $f[1] ? 'checked' : '' ?> data-autosubmit="1">
<?=e($f[0])?> — <?=money((float)$f[2])?>
</label>
<?php endforeach; ?>
<input type="hidden" name="action" value="delivery">
<?= csrf_field() ?>
</form>
<a href="?page=checkout" class="btn-accent block text-center mt-2">Proceed to Checkout</a>
</div>
</div>
</div>
<?php endif; ?>
