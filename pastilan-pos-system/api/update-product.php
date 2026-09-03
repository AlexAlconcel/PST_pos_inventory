<?php
require_once '../config.php';
requireLogin();
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');
$category = trim($_POST['category'] ?? '');
$price = $_POST['price'] ?? 0;
$quantity = $_POST['quantity'] ?? 0;
$low_stock_threshold = $_POST['low_stock_threshold'] ?? 5;
$expiry_date = $_POST['expiry_date'] ?? null;
$supplier = trim($_POST['supplier'] ?? '');

if (!$id || $name === '' || $category === '' || !is_numeric($price) || !is_numeric($quantity)) {
    echo json_encode(['success' => false, 'error' => 'Missing or invalid required fields.']);
    exit;
}

try {
    $query = "UPDATE products SET name = :name, category = :category, quantity = :quantity, price = :price,
              expiry_date = :expiry_date, supplier = :supplier, low_stock_threshold = :low WHERE id = :id";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':name' => $name,
        ':category' => $category,
        ':quantity' => (int)$quantity,
        ':price' => (float)$price,
        ':expiry_date' => $expiry_date ?: null,
        ':supplier' => $supplier ?: null,
        ':low' => (int)$low_stock_threshold,
        ':id' => (int)$id
    ]);

    $stmt = $pdo->prepare("SELECT id, name, category, quantity, price, low_stock_threshold, expiry_date, supplier FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'product' => $product]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
