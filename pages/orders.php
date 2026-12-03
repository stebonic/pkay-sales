<?php
$pageTitle = 'My Orders — PKAY Sales';
require_once __DIR__ . '/../includes/header.php';
$placed = !empty($_GET['placed']);
$lastOrder = $_SESSION['last_order'] ?? null;
$orders = getOrdersByIds($pdo, $_SESSION['my_orders'] ?? [], 20);
?>
<h1 class="text-3xl font-extrabold">My Orders</h1>
<?php if ($placed && $lastOrder): ?>
<div class="bg-green-50 border border-green-300 rounded-xl p-4 mb-6">
<div class="flex items-center gap-3">
<span class="text-3xl">🎉</span>
<div>
<div class="font-bold text-green-800">Order placed successfully!</div>
<div class="text-green-700 text-sm">✓ Order <strong><?= esc($lastOrder) ?></strong> saved. We'll confirm via WhatsApp shortly.</div>
</div>
</div>
</div>
<?php endif; ?>
<?php if (!$orders): ?>
<div class="card p-16 text-center">
<div class="text-5xl mb-3">📦</div>
<h2 class="text-xl font-bold text-gray-700 mb-2">No orders yet</h2>
<p class="text-gray-400 mb-4">Place an order and it will appear here.</p>
<a href="/?page=shop" class="btn-primary">Shop Now</a>
</div>
<?php else: ?>
<div class="space-y-4">
<?php foreach ($orders as $order): ?>
<?php
$items = json_decode($order['items'] ?? '[]', true) ?: [];
$statusColor = match($order['status']) {
    'Delivered' => 'bg-green-100 text-green-800',
    'Shipped' => 'bg-blue-100 text-blue-800',
    'Confirmed' => 'bg-purple-100 text-purple-800',
    'Cancelled' => 'bg-red-100 text-red-800',
    default => 'bg-yellow-100 text-yellow-800',
};
?>
<div class="card p-5">
<div class="flex flex-wrap justify-between items-start gap-3 mb-3">
<div>
<div class="font-bold text-gray-800 text-sm"><?= esc($order['order_number']) ?></div>
<div class="text-xs text-gray-400"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></div>
</div>
<span class="badge <?= $statusColor ?> text-xs"><?= esc($order['status']) ?></span>
</div>
<div class="text-sm text-gray-600 mb-2">
<span class="font-medium"><?= esc($order['customer_name']) ?></span> • <?= esc($order['town']) ?> • <?= esc($order['payment_method']) ?>
</div>
<?php if ($items && $items[0]): ?>
<div class="text-xs text-gray-500 mb-3 space-y-0.5">
<?php foreach (array_slice($items, 0, 3) as $it): ?>
<?php if (!$it || !isset($it['product_name'])) continue; ?>
<div>· <?= esc($it['product_name']) ?> (<?= esc($it['mode'] ?? '') ?> × <?= (int)($it['qty'] ?? 0) ?>) — <?= money((float)($it['line_total'] ?? 0)) ?></div>
<?php endforeach; ?>
<?php if (count($items) > 3): ?><div class="text-gray-400">+ <?= count($items) - 3 ?> more item(s)</div><?php endif; ?>
</div>
<?php endif; ?>
<div class="flex justify-between items-center border-t border-gray-100 pt-3">
<div class="text-xs text-gray-400">Delivery: <?= money((float)$order['delivery_fee']) ?></div>
<div class="font-extrabold text-gray-900"><?= money((float)$order['total']) ?></div>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
