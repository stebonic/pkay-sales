<?php
require_once __DIR__ . '/_guard.php';
$messages = getMessages($pdo);
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Messages Admin</title><script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script><style>body{font-family:'Manrope',system-ui;background:#F6F7F2;}</style></head><body>
<?php include __DIR__.'/_nav.php'; ?>
<div class="max-w-5xl mx-auto px-4 py-6">
<h1 class="text-2xl font-extrabold mb-4">✉️ Messages</h1>
<?php if (!$messages): ?>
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:3rem;text-align:center">
<div class="text-4xl mb-2">✉️</div><p class="text-gray-400">No messages yet.</p></div>
<?php else: ?>
<div class="space-y-3">
<?php foreach ($messages as $m): ?>
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.25rem;">
  <div class="flex justify-between items-start mb-2">
    <div>
      <span class="font-bold text-gray-800"><?= htmlspecialchars($m['name']) ?></span>
      <?php if ($m['phone']): ?><span class="text-xs text-gray-400 ml-2"><?= htmlspecialchars($m['phone']) ?></span><?php endif; ?>
      <?php if ($m['topic']): ?><span class="badge bg-blue-100 text-blue-700 ml-2 text-xs"><?= htmlspecialchars($m['topic']) ?></span><?php endif; ?>
    </div>
    <span class="text-xs text-gray-400"><?= date('d M Y H:i', strtotime($m['created_at'])) ?></span>
  </div>
  <p class="text-sm text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($m['message'])) ?></p>
  <?php if ($m['phone']): ?>
  <div class="mt-2">
    <a href="https://wa.me/<?= preg_replace('/\D/','',$m['phone']) ?>" target="_blank"
       class="text-xs font-semibold px-3 py-1.5 rounded-lg" style="background:#25D366;color:#fff">Reply on WhatsApp</a>
  </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div></body></html>
