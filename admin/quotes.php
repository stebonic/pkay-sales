<?php
require_once __DIR__ . '/_guard.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_quote'])) {
    verify_csrf();
    $qid=$_POST['quote_id']; $ns=$_POST['new_status'];
    if (in_array($ns,['New','Approved','Rejected'])) {
        $st=$pdo->prepare("UPDATE quotes SET status=:s WHERE id=:id"); $st->execute(['s'=>$ns,'id'=>(int)$qid]);
        $msg='ok:Quote updated.';
    }
}
$quotes = getQuotes($pdo);
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Quotes Admin</title><script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script><style>body{font-family:'Manrope',system-ui;background:#F6F7F2;}</style></head><body>
<?php include __DIR__.'/_nav.php'; ?>
<div class="max-w-6xl mx-auto px-4 py-6">
<h1 class="text-2xl font-extrabold mb-4">📋 RFQ / Bulk Quotes</h1>
<?php if ($msg): ?><?php [$st,$m]=explode(':',$msg,2);?>
<div class="rounded-lg px-4 py-3 mb-4 text-sm bg-green-50 text-green-700 border border-green-200"><?= htmlspecialchars($m) ?></div>
<?php endif; ?>
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden">
<table class="w-full text-sm"><thead><tr class="text-left text-gray-400 text-xs border-b border-gray-100" style="background:#f9fafb">
<th class="p-3">Product</th><th class="p-3">Qty</th><th class="p-3">Customer</th><th class="p-3">Phone</th><th class="p-3">Town</th><th class="p-3">Note</th><th class="p-3">Status</th><th class="p-3">Date</th><th class="p-3">Action</th>
</tr></thead><tbody class="divide-y divide-gray-50">
<?php foreach ($quotes as $q): ?>
<tr class="hover:bg-gray-50">
<td class="p-3 font-semibold text-sm max-w-[160px] truncate"><?= htmlspecialchars($q['product_name']) ?></td>
<td class="p-3 font-bold"><?= number_format((int)$q['qty']) ?></td>
<td class="p-3"><?= htmlspecialchars($q['customer_name']) ?></td>
<td class="p-3 text-xs text-gray-500"><?= htmlspecialchars($q['phone']) ?></td>
<td class="p-3 text-xs text-gray-500"><?= htmlspecialchars($q['town']??'') ?></td>
<td class="p-3 text-xs text-gray-400 max-w-[120px] truncate"><?= htmlspecialchars($q['note']??'') ?></td>
<td class="p-3"><span class="badge text-xs <?= match($q['status']){'Approved'=>'bg-green-100 text-green-700','Rejected'=>'bg-red-100 text-red-700',default=>'bg-yellow-100 text-yellow-700'} ?>"><?= htmlspecialchars($q['status']) ?></span></td>
<td class="p-3 text-xs text-gray-400"><?= date('d M Y',strtotime($q['created_at'])) ?></td>
<td class="p-3">
<form method="POST" class="flex gap-1">
<?= csrf_field() ?><input type="hidden" name="update_quote" value="1"><input type="hidden" name="quote_id" value="<?= (int)$q['id'] ?>">
<select name="new_status" class="text-xs border border-gray-200 rounded px-1 py-1">
<?php foreach (['New','Approved','Rejected'] as $s): ?><option <?= $q['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
</select>
<button type="submit" class="text-xs px-2 py-1 rounded font-medium" style="background:#0B3D2E;color:#fff">Save</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
</div></body></html>
