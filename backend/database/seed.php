<?php
declare(strict_types=1);

// Створює (перестворює) SQLite-базу та заповнює її з seed-data.json.
// Використання: php database/seed.php
require dirname(__DIR__) . '/src/Database.php';

$path = Database::path();
@mkdir(dirname($path), 0777, true);
if (is_file($path)) {
    unlink($path);
}

$pdo = new PDO('sqlite:' . $path);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

$items = json_decode(file_get_contents(__DIR__ . '/seed-data.json'), true, 512, JSON_THROW_ON_ERROR);

$pdo->beginTransaction();
$catIds = [];
$insCat = $pdo->prepare('INSERT INTO categories (name) VALUES (:n)');
$insSvc = $pdo->prepare(
    'INSERT INTO services (id, category_id, name, price, image, badge, specs)
     VALUES (:id, :cat, :name, :price, :image, :badge, :specs)'
);
foreach ($items as $it) {
    if (!isset($catIds[$it['category']])) {
        $insCat->execute([':n' => $it['category']]);
        $catIds[$it['category']] = (int) $pdo->lastInsertId();
    }
    $insSvc->execute([
        ':id' => $it['id'], ':cat' => $catIds[$it['category']], ':name' => $it['name'],
        ':price' => $it['price'], ':image' => $it['image'],
        ':badge' => $it['badge'] ?? null, ':specs' => $it['specs'] ?? '',
    ]);
}
$promo = $pdo->prepare('INSERT INTO promo_codes (code, percent) VALUES (:c, :p)');
foreach (['STO10' => 10, 'NEW5' => 5] as $code => $percent) {
    $promo->execute([':c' => $code, ':p' => $percent]);
}
$pdo->commit();

printf("База створена: %s (%d послуг, %d категорій)\n", $path, count($items), count($catIds));
