<?php
require_once __DIR__ . '/_guard.php';

$msg = '';
$edit = null;
$editId = (int)($_GET['edit'] ?? 0);
$categories = ['Electrical & Lighting','Heavy Duty Electrical Materials','Phones & Tablets','Electronics','Fashion','Beauty','Home & Furniture','Vehicle Parts','Spare Parts','Building Materials','Tools & Machinery','Food & Agriculture','Babies & Kids','Commercial Equipment','Services'];

// Load edit product
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=:id");
    $stmt->execute(['id'=>$editId]);
    $edit = $stmt->fetch();
}

// Handle image upload (runs as part of the Save Product submission)
$uploadMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    verify_csrf(); // before any filesystem side effect
    $file = $_FILES['product_image'] ?? null;
    $err  = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($file && $err === UPLOAD_ERR_OK) {
        $targetDir = __DIR__ . '/../assets/img/';
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $allowed, true)) {
            $uploadMsg = 'error:Invalid image type. Use JPG, PNG, WEBP or GIF.';
        } elseif ((int)$file['size'] > 5 * 1024 * 1024) {
            $uploadMsg = 'error:Image is larger than 5 MB.';
        } elseif (@getimagesize($file['tmp_name']) === false) {
            $uploadMsg = 'error:The uploaded file is not a valid image.';
        } else {
            $newName = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $targetDir . $newName)) {
                $uploadMsg = 'ok:Image uploaded: ' . $newName;
                $_POST['image_key'] = $newName; // New upload wins over the hidden field
                unset($_POST['remove_img']);
            } else {
                $uploadMsg = 'error:Failed to upload image.';
            }
        }
    } elseif ($file && $err !== UPLOAD_ERR_NO_FILE) {
        $uploadMsg = 'error:Upload failed (code ' . (int)$err . ').';
    }
}

// Handle POST (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product']) && !str_starts_with($uploadMsg, 'error:')) {
    verify_csrf();
    $data = [
        'sku'             => trim($_POST['sku'] ?? ''),
        'name'            => trim($_POST['name'] ?? ''),
        'model'           => trim($_POST['model'] ?? ''),
        'brand'           => trim($_POST['brand'] ?? ''),
        'category'        => trim($_POST['category'] ?? ''),
        'subcategory'     => trim($_POST['subcategory'] ?? ''),
        'condition'       => trim($_POST['condition'] ?? 'Brand New'),
        'price'           => $_POST['price'] ?? '',
        'old_price'       => $_POST['old_price'] ?? null,
        'retail_price'    => $_POST['retail_price'] ?? '',
        'wholesale_price' => $_POST['wholesale_price'] ?? null,
        'carton_price'    => $_POST['carton_price'] ?? null,
        'pcs_box'         => (int)($_POST['pcs_box'] ?? 1),
        'box_ctn'         => (int)($_POST['box_ctn'] ?? 1),
        'moq'             => max(1,(int)($_POST['moq'] ?? 1)),
        'stock'           => max(0,(int)($_POST['stock'] ?? 0)),
        'wattage'         => trim($_POST['wattage'] ?? '') ?: null,
        'image_key'       => !empty($_POST['remove_img'])
                                ? null
                                : (trim($_POST['image_key'] ?? '') ?: null),
        'emoji'           => trim($_POST['emoji'] ?? '💡'),
        'description'     => trim($_POST['description'] ?? ''),
        'is_electrical'   => !empty($_POST['is_electrical']),
        'wholesale'       => !empty($_POST['wholesale']),
        'active'          => !empty($_POST['active']) ? 1 : 0,
        'rating'          => (float)($_POST['rating'] ?? 4.8),
    ];

    if (!$data['name'] || !$data['price'] || !$data['category'] || !$data['sku']) {
        $msg = 'error:Please fill in name, SKU, price and category.';
    } else {
        $data['price']        = (float)$data['price'];
        $data['retail_price'] = $data['price'];
        try {
            $pid = (int)($_POST['product_id'] ?? 0);
            saveProduct($pdo, $data, $pid ?: null);
            $msg = 'ok:Product saved.';
            $edit = null;
            $editId = 0;
        } catch (PDOException $e) {
            error_log('Admin product save failed: ' . $e->getMessage());
            $msg = 'error:Could not save. Check that the SKU is unique and all required fields are valid.';
        }
    }
}

// Duplicate (POST + CSRF only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dup_product'])) {
    verify_csrf();
    $src = $pdo->prepare("SELECT * FROM products WHERE id=:id");
    $src->execute(['id' => (int)$_POST['dup_product']]);
    $row = $src->fetch();
    if ($row) {
        unset($row['id'],$row['pcs_per_carton'],$row['created_at'],$row['updated_at']);
        $base = $row['sku'] . '-COPY';
        $sku  = $base;
        $n    = 2;
        $check = $pdo->prepare("SELECT 1 FROM products WHERE sku = ?");
        while (true) {
            $check->execute([$sku]);
            if (!$check->fetchColumn()) {
                break;
            }
            $sku = $base . $n;
            $n++;
        }
        $row['sku']  = $sku;
        $row['name'] = $row['name'] . ' — Copy';
        try { saveProduct($pdo, $row); $msg='ok:Product duplicated.'; } catch (PDOException $e) { $msg='error:SKU already exists. Edit the duplicate SKU.'; }
    }
}

// Delete (soft) — POST + CSRF only
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['del_product'])) {
    verify_csrf();
    deleteProduct($pdo, (int)$_POST['del_product']);
    $msg = 'ok:Product deactivated.';
}

// Products list
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 100")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Products — Admin PKAY Sales</title><script src="https://cdn.tailwindcss.com"></script>
<script src="/assets/js/tailwind.config.js"></script>
<style>
body{font-family:'Manrope',system-ui,sans-serif;background:#F6F7F2;}
.input{width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem .75rem;font-size:.85rem;outline:none;}
.input:focus{border-color:#0B3D2E;}
.label{display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.25rem;}
.img-preview{width:100%;height:200px;object-fit:cover;border-radius:.5rem;border:1px dashed #d1d5db;background:#f3f4f6;}
.file-input{border:2px dashed #d1d5db;border-radius:.5rem;padding:2rem;text-align:center;cursor:pointer;transition:all .2s;}
.file-input:hover{border-color:#0B3D2E;background:#f0fdf4;}
</style>
</head><body>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="max-w-7xl mx-auto px-4 py-6">
  <h1 class="text-2xl font-extrabold text-gray-800 mb-4">🛍️ Products</h1>

  <?php if ($msg): ?>
  <?php [$st,$m] = explode(':',$msg,2); ?>
  <div class="rounded-lg px-4 py-3 mb-4 text-sm <?= $st==='ok'?'bg-green-50 text-green-700 border border-green-200':'bg-red-50 text-red-700 border border-red-200' ?>"><?= $st==='ok'?'✅':'❌' ?> <?= htmlspecialchars($m) ?></div>
  <?php endif; ?>
  <?php if ($uploadMsg): ?>
  <?php [$st,$m] = explode(':',$uploadMsg,2); ?>
  <div class="rounded-lg px-4 py-3 mb-4 text-sm <?= $st==='ok'?'bg-green-50 text-green-700 border border-green-200':'bg-red-50 text-red-700 border border-red-200' ?>"><?= $st==='ok'?'✅':'❌' ?> <?= htmlspecialchars($m) ?></div>
  <?php endif; ?>

  <div class="grid md:grid-cols-4 gap-6">
    <!-- Form -->
    <div class="md:col-span-2 xl:col-span-3">
      <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1.5rem;">
        <h2 class="font-bold text-gray-700 mb-4"><?= $edit ? 'Edit: '.htmlspecialchars(substr($edit['name'],0,30)) : 'Add New Product' ?></h2>
        <form method="POST" action="/admin/products.php" enctype="multipart/form-data" class="space-y-3">
          <?= csrf_field() ?>
          <input type="hidden" name="save_product" value="1">
          <input type="hidden" name="product_id" value="<?= $edit ? (int)$edit['id'] : '' ?>">
          
          <div><label class="label">SKU *</label><input name="sku" value="<?= htmlspecialchars($edit['sku']??'') ?>" class="input" required placeholder="PKAY-EL-074"></div>
          <div><label class="label">Product Name *</label><input name="name" value="<?= htmlspecialchars($edit['name']??'') ?>" class="input" required></div>
          <div><label class="label">Model</label><input name="model" value="<?= htmlspecialchars($edit['model']??'') ?>" class="input"></div>
          <div><label class="label">Brand</label><input name="brand" value="<?= htmlspecialchars($edit['brand']??'ANT') ?>" class="input"></div>
          <div><label class="label">Category *</label>
            <select name="category" class="input">
              <?php foreach ($categories as $c): ?><option value="<?= htmlspecialchars($c) ?>" <?= ($edit['category']??'')===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div><label class="label">Subcategory</label><input name="subcategory" value="<?= htmlspecialchars($edit['subcategory']??'') ?>" class="input" placeholder="Pillar, Flood, Panel…"></div>
          
          <div class="grid grid-cols-2 gap-2">
            <div><label class="label">Price (retail) *</label><input name="price" type="number" step="0.01" value="<?= htmlspecialchars($edit['price']??'') ?>" class="input" required></div>
            <div><label class="label">Old Price</label><input name="old_price" type="number" step="0.01" value="<?= htmlspecialchars($edit['old_price']??'') ?>" class="input"></div>
            <div><label class="label">Wholesale/pc</label><input name="wholesale_price" type="number" step="0.0001" value="<?= htmlspecialchars($edit['wholesale_price']??'') ?>" class="input"></div>
            <div><label class="label">Carton Price</label><input name="carton_price" type="number" step="0.01" value="<?= htmlspecialchars($edit['carton_price']??'') ?>" class="input"></div>
            <div><label class="label">Stock</label><input name="stock" type="number" value="<?= (int)($edit['stock']??0) ?>" class="input" min="0"></div>
            <div><label class="label">MOQ</label><input name="moq" type="number" value="<?= (int)($edit['moq']??1) ?>" class="input" min="1"></div>
            <div><label class="label">Pcs/Box</label><input name="pcs_box" type="number" value="<?= (int)($edit['pcs_box']??1) ?>" class="input" min="1"></div>
            <div><label class="label">Box/CTN</label><input name="box_ctn" type="number" value="<?= (int)($edit['box_ctn']??1) ?>" class="input" min="1"></div>
          </div>
          
          <div><label class="label">Wattage</label><input name="wattage" value="<?= htmlspecialchars($edit['wattage']??'') ?>" class="input" placeholder="3W, 12W…"></div>
          
          <!-- Image Upload Section -->
          <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 mb-3">
            <div class="flex flex-col items-center text-center mb-3">
              <label class="label block text-sm">Product Image</label>
              <input type="file" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
              <p class="text-xs text-gray-500 mt-1">JPG, PNG, WEBP, GIF — auto-resized to fit</p>
            </div>
            
            <?php if (!empty($edit['image_key'])): ?>
            <div class="flex items-center gap-4 mb-3">
              <img src="<?= htmlspecialchars(productImage($edit['image_key'])) ?>" class="img-preview" onerror="this.src='/assets/img/pillar.png'">
              <div class="flex-1">
                <p class="text-xs text-gray-500">Current image: <?= htmlspecialchars($edit['image_key']) ?></p>
                <button type="button" onclick="document.getElementById('remove_img').value='1'; document.getElementById('img_remove_msg').textContent='Will remove image on save';" class="text-xs text-red-600 hover:text-red-800 underline">Remove image</button>
                <input type="hidden" name="remove_img" id="remove_img" value="0">
                <p id="img_remove_msg" class="text-xs text-red-600"></p>
              </div>
            </div>
            <?php endif; ?>

            <div class="mt-2">
              <label class="label">Image key (filename)</label>
              <input name="image_key" value="<?= htmlspecialchars($edit['image_key'] ?? '') ?>" class="input" placeholder="pillar.png">
              <p class="text-xs text-gray-500 mt-1">Leave blank to use the emoji fallback. Uploading a file overrides this.</p>
            </div>
          </div>
          
          <div><label class="label">Emoji</label><input name="emoji" value="<?= htmlspecialchars($edit['emoji']??'💡') ?>" class="input" maxlength="8" placeholder="💡"></div>
          <div><label class="label">Description</label><textarea name="description" rows="3" class="input resize-none"><?= htmlspecialchars($edit['description']??'') ?></textarea></div>
          <div class="flex gap-4 text-sm">
            <label><input type="checkbox" name="is_electrical" value="1" <?= !empty($edit['is_electrical'])?'checked':'' ?>> Electrical</label>
            <label><input type="checkbox" name="wholesale" value="1" <?= !empty($edit['wholesale'])?'checked':'' ?>> Wholesale</label>
            <label><input type="checkbox" name="active" value="1" <?= (!$edit || !empty($edit['active']))?'checked':'' ?>> Active</label>
          </div>
          <button type="submit" class="w-full py-2.5 font-semibold text-white rounded-lg" style="background:#0B3D2E">💾 Save Product</button>
          <?php if ($edit): ?><a href="/admin/products.php" class="block text-center text-sm text-gray-400 mt-2">Cancel Edit</a><?php endif; ?>
        </form>
      </div>
    </div>

    <!-- Products table -->
    <div class="md:col-span-2 overflow-x-auto">
      <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;">
        <table class="w-full text-sm">
          <thead><tr class="text-left text-gray-400 text-xs border-b border-gray-100" style="background:#f9fafb">
            <th class="p-3">Image</th><th class="p-3">SKU</th><th class="p-3">Name</th><th class="p-3">Price</th><th class="p-3">Stock</th><th class="p-3">Status</th><th class="p-3">Actions</th>
          </tr></thead>
          <tbody class="divide-y divide-gray-50">
            <?php foreach ($products as $p): ?>
            <tr class="hover:bg-gray-50 <?= $p['id']===$editId?'bg-yellow-50':'' ?>">
              <td class="p-3">
                <img src="<?= htmlspecialchars(productImage($p['image_key'] ?? null)) ?>" class="w-12 h-12 object-cover rounded" onerror="this.src='/assets/img/pillar.png'">
              </td>
              <td class="p-3 font-mono text-xs text-gray-400"><?= htmlspecialchars($p['sku']) ?></td>
              <td class="p-3 font-semibold text-gray-800 max-w-[180px] truncate"><?= htmlspecialchars($p['name']) ?></td>
              <td class="p-3 font-bold"><?= money((float)$p['price']) ?></td>
              <td class="p-3 <?= (int)$p['stock']<=10?'text-red-600 font-bold':'' ?>"><?= (int)$p['stock'] ?></td>
              <td class="p-3"><span class="badge <?= $p['active']?'bg-green-100 text-green-700':'bg-gray-100 text-gray-400' ?>"><?= $p['active']?'Active':'Hidden' ?></span></td>
              <td class="p-3">
                <div class="flex gap-1">
                  <a href="?edit=<?= (int)$p['id'] ?>" class="text-xs px-2 py-1 rounded" style="background:#eff6ff;color:#1d4ed8">Edit</a>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Duplicate this product?')">
                    <?= csrf_field() ?>
                    <button type="submit" name="dup_product" value="<?= (int)$p['id'] ?>" class="text-xs px-2 py-1 rounded" style="background:#fefce8;color:#a16207">Dup</button>
                  </form>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Deactivate this product?')">
                    <?= csrf_field() ?>
                    <button type="submit" name="del_product" value="<?= (int)$p['id'] ?>" class="text-xs px-2 py-1 rounded" style="background:#fef2f2;color:#dc2626">Del</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body></html>
