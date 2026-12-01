<?php
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/connection.php';

$pdo = getPDO();
echo "Connected to database.\n";

// Seed admin
$hash = password_hash('pkay123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO admins (email, password_hash) VALUES (:e, :h) ON CONFLICT (email) DO UPDATE SET password_hash=:h");
$stmt->execute(['e' => 'admin@pkaysales.com', 'h' => $hash]);
echo "Admin user seeded (admin@pkaysales.com / pkay123).\n";

// Seed settings
$pdo->exec("INSERT INTO settings (id, store_name, whatsapp, announcement, pickup_fee, standard_fee, express_fee, nationwide_fee, promo_code, promo_percent)
  SELECT 1,'PKAY Sales','+233551234567','Free delivery in Kumasi on orders over GH₵500.00 • Cash on Delivery available • Electrical Wholesale from GH₵2.14/pc',0,25,45,60,'PKAY10',10
  WHERE NOT EXISTS (SELECT 1 FROM settings WHERE id=1)");
echo "Settings seeded.\n";

// Seed products only if table is empty
$count = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
if ($count > 0) {
    echo "Products already seeded ($count rows). Skipping.\n";
} else {
    $sqlFile = __DIR__ . '/seed_products.sql';
    if (!file_exists($sqlFile)) {
        echo "ERROR: seed_products.sql not found.\n";
        exit(1);
    }
    $sql = file_get_contents($sqlFile);
    $statements = array_filter(array_map('trim', explode(";\n", $sql)));
    $n = 0;
    $pdo->beginTransaction();
    try {
        foreach ($statements as $s) {
            if ($s) { $pdo->exec($s); $n++; }
        }
        $pdo->commit();
        echo "Seeded $n products.\n";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Error seeding products: " . $e->getMessage() . "\n";
    }
}

echo "Seed complete.\n";
