<?php
require_once __DIR__ . '/_guard.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])) {
    verify_csrf();
    $oid = (int)$_POST['order_id'];
    $ns  = $_POST['new_status'] ?? '';
    $allowed = ['Pending','Confirmed','Shipped','Delivered','Cancelled'];
    if (in_array($ns,$allowed)) {
        $st = $pdo->prepare("UPDATE orders SET status=:s WHERE id=:id");
        $st->execute(['s'=>$ns,'id'=>$oid]);
        $msg = 'ok:Order status updated.';
    }
}
$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Orders Admin</title><script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script><style>body{font-family:'Manrope',system-ui;background:#F6F7F2;}</style></head><body>
<?php include __DIR__.'/_nav.php'; ?>
<div class="max-w-6xl mx-auto px-4 py-6">
<h1 class="text-2xl font-extrabold mb-4">📦 Orders</h1>
<?php if ($msg): ?><?php [$st,$m]=explode(':',$msg,2);?>
<div class="rounded-lg px-4 py-3 mb-4 text-sm <?= $st==='ok'?'bg-green-50 text-green-700 border border-green-200':'bg-red-50 text-red-700' ?>"><?= htmlspecialchars($m) ?></div>
<?php endif; ?>
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden">
<table class="w-full text-sm"><thead><tr class="text-left text-gray-400 text-xs border-b border-gray-100" style="background:#f9fafb">
<th class="p-3">Order #</th><th class="p-3">Customer</th><th class="p-3">Town</th><th class="p-3">Payment</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Date</th><th class="p-3">Action</th>
</tr></thead><tbody class="divide-y divide-gray-50">
<?php foreach ($orders as $o): ?>
<tr class="hover:bg-gray-50">
<td class="p-3 font-mono text-xs"><?= htmlspecialchars($o['order_number']) ?></td>
<td class="p-3 font-semibold"><?= htmlspecialchars($o['customer_name']) ?><br><span class="text-xs text-gray-400"><?= htmlspecialchars($o['phone']) ?></span></td>
<td class="p-3 text-gray-600"><?= htmlspecialchars($o['town']) ?></td>
<td class="p-3 text-xs text-gray-500"><?= htmlspecialchars($o['payment_method']) ?></td>
<td class="p-3 font-bold"><?= money((float)$o['total']) ?></td>
<td class="p-3"><span class="badge text-xs <?= match($o['status']){'Delivered'=>'bg-green-100 text-green-700','Shipped'=>'bg-blue-100 text-blue-700','Cancelled'=>'bg-red-100 text-red-700',default=>'bg-yellow-100 text-yellow-700'} ?>"><?= htmlspecialchars($o['status']) ?></span></td>
<td class="p-3 text-xs text-gray-400"><?= date('d M Y',strtotime($o['created_at'])) ?></td>
<td class="p-3">
<form method="POST" class="flex gap-1">
<?= csrf_field() ?><input type="hidden" name="update_status" value="1"><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
<select name="new_status" class="text-xs border border-gray-200 rounded px-1 py-1">
<?php foreach (['Pending','Confirmed','Shipped','Delivered','Cancelled'] as $s): ?>
<option <?= $o['status']===$s?'selected':'' ?>><?= $s ?></option>
<?php endforeach; ?>
</select>
<button type="submit" class="text-xs px-2 py-1 rounded font-medium" style="background:#0B3D2E;color:#fff">Save</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
</div></body></html>
