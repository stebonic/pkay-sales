<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/db/connection.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

function money(float $v): string {
    return 'GH₵' . number_format($v, 2);
}

function retailPrice(float $wholesale): float {
    if ($wholesale < 20)      $m = 1.8;
    elseif ($wholesale <= 100) $m = 1.6;
    else                       $m = 1.45;
    return ceil($wholesale * $m * 100) / 100;
}

function pcsPerCarton(int $pcsBox, int $boxCtn): int {
    return $pcsBox * $boxCtn;
}

function cartonDiscount(int $cartonsQty): float {
    if ($cartonsQty >= 50) return 0.10;
    if ($cartonsQty >= 10) return 0.05;
    return 0.0;
}

function tierRate(int $qty): float {
    if ($qty >= 50) return 0.25;
    if ($qty >= 10) return 0.15;
    if ($qty >= 5)  return 0.08;
    return 0.0;
}

function getSettings(\PDO $pdo): array {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id=1");
    $row = $stmt->fetch();
    return $row ?: [
        'store_name'    => STORE_NAME,
        'whatsapp'      => WHATSAPP_NO,
        'announcement'  => 'Free delivery in Kumasi on orders over GH₵500.00',
        'pickup_fee'    => 0,
        'standard_fee'  => 25,
        'express_fee'   => 45,
        'nationwide_fee'=> 60,
        'promo_code'    => 'PKAY10',
        'promo_percent' => 10,
    ];
}

function saveSettings(\PDO $pdo, array $data): void {
    $stmt = $pdo->prepare("UPDATE settings SET
        announcement=:ann, whatsapp=:wa,
        pickup_fee=:pf, standard_fee=:sf, express_fee=:ef, nationwide_fee=:nf,
        promo_code=:pc, promo_percent=:pp, updated_at=NOW()
        WHERE id=1");
    $stmt->execute([
        'ann' => $data['announcement'],
        'wa'  => $data['whatsapp'],
        'pf'  => (float)$data['pickup_fee'],
        'sf'  => (float)$data['standard_fee'],
        'ef'  => (float)$data['express_fee'],
        'nf'  => (float)$data['nationwide_fee'],
        'pc'  => strtoupper(trim($data['promo_code'])),
        'pp'  => (float)$data['promo_percent'],
    ]);
}

function getProducts(\PDO $pdo, array $opts = []): array {
    $where = ['p.active = true'];
    $params = [];

    if (!empty($opts['category'])) {
        $where[] = 'p.category = :category';
        $params['category'] = $opts['category'];
    }
    if (!empty($opts['subcategory'])) {
        $where[] = 'p.subcategory = :subcategory';
        $params['subcategory'] = $opts['subcategory'];
    }
    if (!empty($opts['q'])) {
        $where[] = "(p.name ILIKE :q OR p.model ILIKE :q OR p.brand ILIKE :q OR p.sku ILIKE :q OR p.category ILIKE :q OR p.subcategory ILIKE :q)";
        $params['q'] = '%' . $opts['q'] . '%';
    }
    if (!empty($opts['brand'])) {
        $where[] = 'p.brand = :brand';
        $params['brand'] = $opts['brand'];
    }
    if (isset($opts['min_price']) && $opts['min_price'] !== '') {
        $where[] = 'p.price >= :min_price';
        $params['min_price'] = (float)$opts['min_price'];
    }
    if (isset($opts['max_price']) && $opts['max_price'] !== '') {
        $where[] = 'p.price <= :max_price';
        $params['max_price'] = (float)$opts['max_price'];
    }
    if (!empty($opts['in_stock'])) {
        $where[] = 'p.stock > 0';
    }
    if (!empty($opts['bulk_only'])) {
        $where[] = '(p.moq > 1 OR p.wholesale = true)';
    }
    if (!empty($opts['is_electrical'])) {
        $where[] = 'p.is_electrical = true';
    }
    if (isset($opts['moq_min']) && $opts['moq_min'] !== '') {
        $where[] = 'p.moq >= :moq_min';
        $params['moq_min'] = (int)$opts['moq_min'];
    }
    if (isset($opts['moq_max']) && $opts['moq_max'] !== '') {
        $where[] = 'p.moq <= :moq_max';
        $params['moq_max'] = (int)$opts['moq_max'];
    }
    if (isset($opts['min_ws']) && $opts['min_ws'] !== '') {
        $where[] = 'p.wholesale_price >= :min_ws';
        $params['min_ws'] = (float)$opts['min_ws'];
    }
    if (isset($opts['max_ws']) && $opts['max_ws'] !== '') {
        $where[] = 'p.wholesale_price <= :max_ws';
        $params['max_ws'] = (float)$opts['max_ws'];
    }
    if (!empty($opts['wattage'])) {
        $where[] = 'p.wattage = :wattage';
        $params['wattage'] = $opts['wattage'];
    }

    $sort = match($opts['sort'] ?? 'popular') {
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'rating'     => 'p.rating DESC',
        'newest'     => 'p.created_at DESC',
        'moq_asc'    => 'p.moq ASC',
        'moq_desc'   => 'p.moq DESC',
        'ws_asc'     => 'p.wholesale_price ASC',
        'ws_desc'    => 'p.wholesale_price DESC',
        default      => 'p.sold DESC',
    };

    $limit  = max(1, (int)($opts['limit'] ?? 24));
    $offset = max(0, (int)($opts['offset'] ?? 0));
    $whereStr = implode(' AND ', $where);

    $sql = "SELECT p.* FROM products p WHERE $whereStr ORDER BY $sort LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $type = is_int($v) ? \PDO::PARAM_INT : \PDO::PARAM_STR;
        $stmt->bindValue($k, $v, $type);
    }
    $stmt->bindValue('limit',  $limit,  \PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function countProducts(\PDO $pdo, array $opts = []): int {
    $where = ['p.active = true'];
    $params = [];
    if (!empty($opts['category']))   { $where[] = 'p.category=:category';     $params['category']   = $opts['category']; }
    if (!empty($opts['q']))          { $where[] = "(p.name ILIKE :q OR p.model ILIKE :q OR p.brand ILIKE :q OR p.sku ILIKE :q OR p.category ILIKE :q)"; $params['q']='%'.$opts['q'].'%'; }
    if (!empty($opts['brand']))      { $where[] = 'p.brand=:brand';            $params['brand']      = $opts['brand']; }
    if (!empty($opts['in_stock']))   { $where[] = 'p.stock>0'; }
    if (!empty($opts['bulk_only']))  { $where[] = '(p.moq>1 OR p.wholesale=true)'; }
    if (!empty($opts['is_electrical'])) { $where[] = 'p.is_electrical=true'; }
    if (isset($opts['moq_min']) && $opts['moq_min']!=='') { $where[]='p.moq>=:moq_min'; $params['moq_min']=(int)$opts['moq_min']; }
    if (isset($opts['moq_max']) && $opts['moq_max']!=='') { $where[]='p.moq<=:moq_max'; $params['moq_max']=(int)$opts['moq_max']; }
    if (isset($opts['min_price']) && $opts['min_price']!=='') { $where[]='p.price>=:min_price'; $params['min_price']=(float)$opts['min_price']; }
    if (isset($opts['max_price']) && $opts['max_price']!=='') { $where[]='p.price<=:max_price'; $params['max_price']=(float)$opts['max_price']; }
    $whereStr = implode(' AND ', $where);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereStr");
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, is_int($v) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
    }
    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

function getProductById(\PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=:id AND active=true");
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

function getProductBySku(\PDO $pdo, string $sku): ?array {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE sku=:sku AND active=true");
    $stmt->execute(['sku' => $sku]);
    return $stmt->fetch() ?: null;
}

function saveProduct(\PDO $pdo, array $data, ?int $id = null): int {
    $fields = [
        'name','model','brand','category','subcategory','condition','price','old_price',
        'retail_price','wholesale_price','carton_price','pcs_box','box_ctn','moq',
        'wattage','image_key','emoji','description','stock','is_electrical','wholesale',
        'active','rating','sku'
    ];
    if ($id) {
        $sets = implode(',', array_map(fn($f) => "$f=:$f", $fields));
        $stmt = $pdo->prepare("UPDATE products SET $sets, updated_at=NOW() WHERE id=:id");
        $data['id'] = $id;
    } else {
        $cols = implode(',', $fields);
        $vals = implode(',', array_map(fn($f) => ":$f", $fields));
        $stmt = $pdo->prepare("INSERT INTO products ($cols) VALUES ($vals) RETURNING id");
    }
    foreach ($fields as $f) {
        $v = $data[$f] ?? null;
        if (in_array($f, ['is_electrical','wholesale','active'])) {
            $stmt->bindValue($f, (bool)$v, \PDO::PARAM_BOOL);
        } elseif (in_array($f, ['pcs_box','box_ctn','moq','stock'])) {
            $stmt->bindValue($f, (int)($v ?? 0), \PDO::PARAM_INT);
        } elseif (in_array($f, ['price','old_price','retail_price','wholesale_price','carton_price','rating'])) {
            $stmt->bindValue($f, $v !== null && $v !== '' ? (float)$v : null);
        } else {
            $stmt->bindValue($f, $v !== '' ? $v : null);
        }
    }
    if ($id) { $stmt->bindValue('id', $id, \PDO::PARAM_INT); $stmt->execute(); return $id; }
    $stmt->execute();
    return (int)$pdo->lastInsertId();
}

function deleteProduct(\PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("UPDATE products SET active=false WHERE id=:id");
    $stmt->execute(['id' => $id]);
}

function createOrder(\PDO $pdo, array $order, array $items): int {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO orders
            (order_number,customer_name,phone,whatsapp,region,town,address,
             payment_method,subtotal,delivery_fee,discount,total,status)
            VALUES (:on,:cn,:ph,:wa,:rg,:tw,:ad,:pm,:sub,:df,:dc,:tot,'Pending')
            RETURNING id");
        $stmt->execute([
            'on'  => 'PKAY-' . bin2hex(random_bytes(4)),
            'cn'  => $order['customer_name'],
            'ph'  => $order['phone'],
            'wa'  => $order['whatsapp'] ?? null,
            'rg'  => $order['region'] ?? 'Ashanti',
            'tw'  => $order['town'],
            'ad'  => $order['address'],
            'pm'  => $order['payment_method'],
            'sub' => $order['subtotal'],
            'df'  => $order['delivery_fee'],
            'dc'  => $order['discount'],
            'tot' => $order['total'],
        ]);
        $orderId = (int)$stmt->fetchColumn();

        foreach ($items as $item) {
            $si = $pdo->prepare("INSERT INTO order_items
                (order_id,product_id,product_name,mode,qty,total_pcs,unit_price,line_total)
                VALUES (:oid,:pid,:pn,:md,:qty,:tpcs,:up,:lt)");
            $si->execute([
                'oid'  => $orderId,
                'pid'  => $item['product_id'] ?? null,
                'pn'   => $item['product_name'],
                'md'   => $item['mode'],
                'qty'  => $item['qty'],
                'tpcs' => $item['total_pcs'] ?? $item['qty'],
                'up'   => $item['unit_price'],
                'lt'   => $item['line_total'],
            ]);

            if (!empty($item['product_id'])) {
                $totalPcs = $item['total_pcs'] ?? $item['qty'];
                $su = $pdo->prepare("UPDATE products SET stock=stock-:pcs WHERE id=:id AND stock>=:pcs");
                $su->execute(['pcs' => $totalPcs, 'id' => $item['product_id']]);
                if ($su->rowCount() === 0) {
                    throw new \RuntimeException("Out of stock: " . $item['product_name']);
                }
            }
        }

        $pdo->commit();
        return $orderId;
    } catch (\Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getOrders(\PDO $pdo, ?int $limit = null): array {
    $sql = "SELECT o.*, json_agg(json_build_object(
        'product_name',oi.product_name,'mode',oi.mode,'qty',oi.qty,
        'total_pcs',oi.total_pcs,'unit_price',oi.unit_price,'line_total',oi.line_total
    )) as items
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    GROUP BY o.id ORDER BY o.created_at DESC";
    if ($limit) $sql .= " LIMIT $limit";
    return $pdo->query($sql)->fetchAll();
}

function createQuote(\PDO $pdo, array $data): int {
    $stmt = $pdo->prepare("INSERT INTO quotes
        (product_id,product_name,qty,customer_name,phone,town,note)
        VALUES (:pid,:pn,:qty,:cn,:ph,:tw,:note) RETURNING id");
    $stmt->execute([
        'pid'  => $data['product_id'] ?? null,
        'pn'   => $data['product_name'],
        'qty'  => (int)$data['qty'],
        'cn'   => $data['customer_name'],
        'ph'   => $data['phone'],
        'tw'   => $data['town'] ?? 'Kumasi',
        'note' => $data['note'] ?? null,
    ]);
    return (int)$stmt->fetchColumn();
}

function getQuotes(\PDO $pdo, ?int $limit = null): array {
    $sql = "SELECT q.*, p.name as product_full_name FROM quotes q LEFT JOIN products p ON p.id=q.product_id ORDER BY q.created_at DESC";
    if ($limit) $sql .= " LIMIT $limit";
    return $pdo->query($sql)->fetchAll();
}

function createMessage(\PDO $pdo, array $data): void {
    $stmt = $pdo->prepare("INSERT INTO messages (name,phone,topic,message) VALUES (:n,:p,:t,:m)");
    $stmt->execute(['n'=>$data['name'],'p'=>$data['phone']??null,'t'=>$data['topic']??null,'m'=>$data['message']]);
}

function getMessages(\PDO $pdo): array {
    return $pdo->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
}

function cartCount(): int {
    $cart = $_SESSION['cart'] ?? [];
    return array_sum(array_column($cart, 'qty'));
}

function wishlistCount(): int {
    return count($_SESSION['wishlist'] ?? []);
}

function imageUrl(string $key): string {
    return '/assets/img/' . basename($key);
}

function categoryComingSoon(string $cat): bool {
    return in_array($cat, ['Vehicle Parts','Spare Parts','Building Materials']);
}

function esc(mixed $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
