<?php
require_once __DIR__ . '/_guard.php';

// Real SQL stats
$revenue     = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders")->fetchColumn();
$orderCount  = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$productCount= (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=true")->fetchColumn();
$elecCount   = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=true AND category='Electrical & Lighting'")->fetchColumn();
$lowStock    = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE active=true AND stock<=10")->fetchColumn();
$quoteCount  = (int)$pdo->query("SELECT COUNT(*) FROM quotes WHERE status='New'")->fetchColumn();
$msgCount    = (int)$pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();

// Real chart: revenue by day of week
$chartRows = $pdo->query("SELECT EXTRACT(DOW FROM created_at) as dow, COALESCE(SUM(total),0) as rev FROM orders GROUP BY dow ORDER BY dow")->fetchAll();
$chartData = array_fill(0, 7, 0);
foreach ($chartRows as $r) $chartData[(int)$r['dow']] = round((float)$r['rev'], 2);
$chartLabels = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
$chartMax = max(max(array_merge([0], $chartData)), 1);

// Recent orders
$recentOrders = getOrders($pdo, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard — PKAY Sales</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script>
<style>body{font-family:'Manrope',system-ui,sans-serif;background:#F6F7F2;}</style>
</head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="max-w-6xl mx-auto px-4 py-6">
  <h1 class="text-2xl font-extrabold text-gray-800 mb-6">📊 Dashboard</h1>

  <!-- Stats -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <?php
    $stats = [
      ['💰','Total Revenue',    money($revenue),   'text-green-600'],
      ['📦','Total Orders',     $orderCount,        'text-blue-600'],
      ['🛍️','Products',        $productCount,      'text-purple-600'],
      ['💡','Electrical Lines', $elecCount,         'text-orange-600'],
      ['⚠️','Low Stock',       $lowStock,          'text-red-600'],
      ['📋','Pending Quotes',  $quoteCount,        'text-yellow-600'],
      ['✉️','Messages',        $msgCount,          'text-gray-600'],
      ['⚡','New Today',       0,                  'text-green-600'],
    ];
    foreach ($stats as [$ico,$label,$val,$col]):
    ?>
    <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.25rem;">
      <div class="text-2xl mb-1"><?= $ico ?></div>
      <div class="text-xs text-gray-500"><?= $label ?></div>
      <div class="font-extrabold text-xl <?= $col ?>"><?= is_string($val)?htmlspecialchars($val):$val ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Chart -->
  <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.5rem;" class="mb-6">
    <h2 class="font-bold text-gray-700 mb-4">📈 Revenue by Day of Week</h2>
    <?php if ($orderCount === 0): ?>
    <div class="text-center text-gray-400 py-8">No orders yet — chart will fill as orders are placed.</div>
    <?php else: ?>
    <div class="flex items-end gap-2 h-32">
      <?php foreach ($chartData as $i => $val): ?>
      <div class="flex flex-col items-center flex-1">
        <div class="text-xs text-gray-500 mb-1"><?= $val > 0 ? money($val) : '' ?></div>
        <div class="w-full rounded-t-lg" style="background:#0B3D2E;height:<?= round(($val/$chartMax)*100) ?>%;min-height:<?= $val>0?'4px':'2px' ?>"></div>
        <div class="text-xs text-gray-400 mt-1"><?= $chartLabels[$i] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Recent orders -->
  <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.5rem;">
    <div class="flex justify-between items-center mb-4">
      <h2 class="font-bold text-gray-700">Recent Orders</h2>
      <a href="/admin/orders.php" class="text-sm font-semibold" style="color:#FF6B00">View all →</a>
    </div>
    <?php if (!$recentOrders): ?>
    <p class="text-gray-400 text-sm">No orders yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="text-left text-gray-400 text-xs border-b border-gray-100">
          <th class="pb-2">Order #</th><th class="pb-2">Customer</th><th class="pb-2">Town</th><th class="pb-2">Total</th><th class="pb-2">Status</th>
        </tr></thead>
        <tbody class="divide-y divide-gray-50">
          <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td class="py-2 font-mono text-xs"><?= htmlspecialchars($o['order_number']) ?></td>
            <td class="py-2"><?= htmlspecialchars($o['customer_name']) ?></td>
            <td class="py-2 text-gray-400"><?= htmlspecialchars($o['town']) ?></td>
            <td class="py-2 font-bold"><?= money((float)$o['total']) ?></td>
            <td class="py-2"><span class="badge <?= match($o['status']){
              'Delivered'=>'bg-green-100 text-green-700',
              'Shipped'=>'bg-blue-100 text-blue-700',
              'Cancelled'=>'bg-red-100 text-red-700',
              default=>'bg-yellow-100 text-yellow-700'
            } ?>"><?= htmlspecialchars($o['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
</body></html>
