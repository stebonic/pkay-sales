<?php
require_once __DIR__ . '/../includes/header.php';

$t = cartTotals($pdo, $_SESSION['cart'] ?? [], $settings);

// Checkout rate limit: 10 attempts per 5 minutes per plan fix #7
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place'])) {
    if (!rate_limit('checkout', 10, 300)) {
        $err = 'Too many checkout attempts. Please wait a few minutes before trying again.';
    } else {
        verify_csrf();
        $name   = mb_substr(trim($_POST['customer_name'] ?? ''), 0, 100);
        $phone  = mb_substr(trim($_POST['phone'] ?? ''), 0, 50);
        $wa     = mb_substr(trim($_POST['whatsapp'] ?? ''), 0, 50);
        $region = mb_substr(trim($_POST['region'] ?? 'Ashanti'), 0, 50);
        $town   = mb_substr(trim($_POST['town'] ?? ''), 0, 100);
        $addr   = mb_substr(trim($_POST['address'] ?? ''), 0, 255);
        $pm     = $_POST['payment_method'] ?? 'Cash on Delivery';

        $allowed_pm = ['Cash on Delivery', 'MTN MoMo', 'Telecel Cash', 'AirtelTigo Money', 'Bank Transfer', 'Card (confirm on WhatsApp)'];
        if (!in_array($pm, $allowed_pm)) $pm = 'Cash on Delivery';

        $err = '';
        if (!$name || !$phone || !$town || !$addr) {
            $err = 'Please complete your name, phone, town and address.';
        } elseif (empty($t['lines'])) {
            $err = 'Your cart is empty.';
        } else {
            try {
                $items = [];
                foreach ($t['lines'] as $ln) {
                    $items[] = [
                        'product_id' => $ln['product_id'],
                        'product_name' => $ln['product']['name'],
                        'mode' => $ln['mode'],
                        'qty' => $ln['qty'],
                        'total_pcs' => $ln['pcs'],
                        'unit_price' => $ln['unit'],
                        'line_total' => $ln['line_total'],
                    ];
                }
                $orderId = createOrder($pdo, [
                    'customer_name' => $name,
                    'phone' => $phone,
                    'whatsapp' => $wa ?: null,
                    'region' => $region,
                    'town' => $town,
                    'address' => $addr,
                    'payment_method' => $pm,
                    'subtotal' => $t['subtotal'],
                    'delivery_fee' => $t['delivery'],
                    'discount' => $t['promo'],
                    'total' => $t['total'],
                ], $items);

                $onStmt = $pdo->prepare("SELECT order_number FROM orders WHERE id=:id");
                $onStmt->execute(['id' => $orderId]);
                $on = $onStmt->fetchColumn();
                $_SESSION['cart'] = [];
                $_SESSION['last_order'] = $on;
                $_SESSION['my_orders'] = array_values(array_unique(array_merge($_SESSION['my_orders'] ?? [], [$orderId])));
                unset($_SESSION['promo'], $_SESSION['delivery']);
                header('Location: ?page=orders&placed=1');
                exit;
            } catch (\Throwable $e) {
                $err = 'Order could not be saved. Please try again.';
            }
        }
    }
}


?>
<h1 class="text-3xl font-extrabold">Checkout</h1><?php if (!empty($err)) echo "<div class='bg-red-100 p-3 rounded mt-2'>".e($err)."</div>"; if (!$t['lines']) echo "<p class='mt-4'>Your cart is empty</p>"; else {?>
<form method="post" class="grid md:grid-cols-2 gap-4 mt-4">
<?= csrf_field() ?>
<input type="hidden" name="place" value="1">
<div class="card space-y-2">
<label class="label">Full Name *</label>
<input name="customer_name" required class="input" placeholder="Kwame Asante">
<label class="label">Phone Number *</label>
<input name="phone" required class="input" placeholder="+233 24 XXX XXXX">
<label class="label">WhatsApp (optional)</label>
<input name="whatsapp" class="input" placeholder="If different from phone">
<label class="label">Region</label>
<input name="region" value="Ashanti" class="input">
<label class="label">Town / City *</label>
<input name="town" required class="input" placeholder="Kumasi">
<label class="label">Delivery Address *</label>
<textarea name="address" required class="input"></textarea>
<label class="label">Payment Method</label>
<select name="payment_method" class="input">
<option>Cash on Delivery</option><option>MTN MoMo</option><option>Telecel Cash</option><option>AirtelTigo Money</option><option>Bank Transfer</option><option>Card (confirm on WhatsApp)</option>
</select>
<p class="text-xs text-gray-500 mt-1">Online payment is not automated. We confirm MoMo, bank, and card payments on WhatsApp before dispatch.</p>
<button type="submit" class="btn-accent w-full mt-2">Place Order</button>
</div>
<div class="card">
<h2 class="font-bold">Order Summary</h2>
<p>Subtotal <?=money($t['subtotal'])?> • Promo -<?=money($t['promo'])?> • Delivery <?=money($t['delivery'])?> • <b>Total <?=money($t['total'])?></b></p>
<?php foreach ($t['lines'] as $ln) echo "<div class='text-sm'>".e($ln['product']['name'])." x ".e($ln['qty'])." = ".money($ln['line_total'])."</div>"; ?>
</div>
</form><?php } ?>
