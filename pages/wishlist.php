<?php
require_once __DIR__ . '/../includes/header.php';

// Wishlist mutations via POST + CSRF only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add' && !empty($_POST['id'])) {
        $_SESSION['wishlist'][] = (int)$_POST['id'];
        $_SESSION['wishlist'] = array_unique($_SESSION['wishlist']);
        header('Location: ?page=wishlist');
        exit;
    }
    if ($action === 'remove' && !empty($_POST['id'])) {
        $_SESSION['wishlist'] = array_values(array_diff($_SESSION['wishlist'], [(int)$_POST['id']]));
        header('Location: ?page=wishlist');
        exit;
    }
}

$ids = $_SESSION['wishlist'] ?? [];
$products = [];
if ($ids) {
    $placeholders = [];
    $params = [];
    foreach ($ids as $i => $id) {
        $ph = ':id' . $i;
        $placeholders[] = $ph;
        $params[$ph] = (int)$id;
    }
    $inSql = implode(',', $placeholders);
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($inSql) AND active=true ORDER BY name");
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}
?>
<h1 class="text-3xl font-extrabold">Wishlist</h1>
<?php if (!$products): ?>
<p class="mt-4">Your wishlist is empty.</p>
<?php else: ?>
<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
<?php foreach ($products as $p): ?>
<div class="card flex flex-col">
<a href="?page=product&id=<?= (int)$p['id'] ?>" class="block">
<div style="background:linear-gradient(135deg,#0B3D2E22,#FF6B0022);min-height:120px;" class="flex items-center justify-center text-5xl"><?= esc($p['emoji'] ?? '💡') ?></div>
</a>
<div class="p-3 flex-1 flex flex-col">
<a href="?page=product&id=<?= (int)$p['id'] ?>" class="text-sm font-semibold text-gray-800 mb-2 hover:text-green-700 line-clamp-2 flex-1"><?= esc($p['name']) ?></a>
<div class="font-bold text-sm mb-2" style="color:#0B3D2E"><?= money((float)$p['retail_price']) ?></div>
<div class="flex gap-1.5">
<form method="post" action="?page=cart" class="flex-1">
<?= csrf_field() ?>
<input type="hidden" name="action" value="add">
<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<button type="submit" class="btn-primary btn-sm flex-1 text-center text-xs">Add to Cart</button>
</form>
<form method="post" class="flex-1">
<?= csrf_field() ?>
<input type="hidden" name="action" value="remove">
<input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<button type="submit" class="btn-outline btn-sm text-xs" title="Remove">🗑️</button>
</form>
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
