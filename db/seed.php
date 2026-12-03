<?php
require_once dirname(__DIR__) . '/config.php';
require_once __DIR__ . '/connection.php';

$pdo = getPDO();
echo "Connected to database.\n";

// Seed admin. This script runs on every container boot, so never overwrite an
// existing password here: an upsert would silently reset a changed password.
$adminEmail = getenv('ADMIN_EMAIL') ?: 'admin@pkaysales.com';
$adminPassword = getenv('ADMIN_PASSWORD');
$generatedPassword = false;
if ($adminPassword === false || $adminPassword === '') {
    $adminPassword = bin2hex(random_bytes(8));
    $generatedPassword = true;
}
$stmt = $pdo->prepare("INSERT INTO admins (email, password_hash) VALUES (:e, :h) ON CONFLICT (email) DO NOTHING");
$stmt->execute(['e' => $adminEmail, 'h' => password_hash($adminPassword, PASSWORD_DEFAULT)]);
if ($stmt->rowCount() > 0) {
    echo "Admin user created ({$adminEmail}).\n";
    if ($generatedPassword) {
        echo "Temporary admin password: {$adminPassword}\n";
        echo "Set ADMIN_PASSWORD before seeding or change it in Admin → Settings immediately.\n";
    }
} else {
    echo "Admin user already exists; password left unchanged.\n";
}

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
        fwrite(STDERR, "ERROR: seed_products.sql not found.\n");
        exit(1);
    }
    $sql = (string)file_get_contents($sqlFile);
    // Split on a semicolon at end of line (CRLF-safe); skip empty chunks.
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
    $n = 0;
    $pdo->beginTransaction();
    try {
        foreach ($statements as $s) {
            $s = trim($s);
            if ($s !== '') { $pdo->exec($s); $n++; }
        }
        $pdo->commit();
        echo "Seeded $n products.\n";
    } catch (\Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, "Error seeding products: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Seed complete.\n";
