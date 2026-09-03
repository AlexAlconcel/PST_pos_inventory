<?php
require_once '../config.php';
requireLogin();
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');
$category = trim($_POST['category'] ?? '');
$priceInput = trim($_POST['price'] ?? '');
$quantity = $_POST['quantity'] ?? 0;
$low_stock_threshold = $_POST['low_stock_threshold'] ?? 5;
$expiry_date = $_POST['expiry_date'] ?? null;
$supplier = trim($_POST['supplier'] ?? '');

if (!$id || $name === '' || $category === '' || $priceInput === '' || !is_numeric($priceInput) || !is_numeric($quantity)) {
    echo json_encode(['success' => false, 'error' => 'Missing or invalid required fields.']);
    exit;
}

// Validate price format: reject leading zeros followed by digits (e.g., "05", "007")
// But allow decimal values starting with 0 (e.g., "0.5", "0.50")
if (preg_match('/^0[0-9]+(\.|$)/', $priceInput)) {
    echo json_encode(['success' => false, 'error' => 'Invalid price format. Do not use leading zeros (e.g., use "5" instead of "05").']);
    exit;
}

// Convert to proper numeric types
$price = (float)$priceInput;
$quantity = (int)$quantity;

// Validate price must be greater than 0
if ($price <= 0 || !is_finite($price)) {
    echo json_encode(['success' => false, 'error' => 'Price must be greater than 0.']);
    exit;
}

// Validate quantity must be greater than or equal to 0 (allow 0 when editing to clear stock)
// But we'll allow 0 for editing purposes since admin might want to set stock to 0

try {
    $query = "UPDATE products SET name = :name, category = :category, quantity = :quantity, price = :price,
              expiry_date = :expiry_date, supplier = :supplier, low_stock_threshold = :low WHERE id = :id";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':name' => $name,
        ':category' => $category,
        ':quantity' => $quantity,
        ':price' => $price,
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
