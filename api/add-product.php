<?php
require_once '../config.php';
requireLogin();
header('Content-Type: application/json');

$name = trim($_POST['name'] ?? '');
$category = trim($_POST['category'] ?? '');
$priceInput = trim($_POST['price'] ?? '');
$quantity = $_POST['quantity'] ?? 0;
$low_stock_threshold = $_POST['low_stock_threshold'] ?? 5;
$expiry_date = $_POST['expiry_date'] ?? null;
$supplier = trim($_POST['supplier'] ?? '');

if ($name === '' || $category === '' || $priceInput === '' || !is_numeric($priceInput) || !is_numeric($quantity)) {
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

// Validate quantity must be greater than 0
if ($quantity <= 0) {
    echo json_encode(['success' => false, 'error' => 'Quantity must be greater than 0.']);
    exit;
}

try {
    // Normalize expiry date: treat empty/0000-00-00 as NULL
    $normalizedExpiry = $expiry_date ?: null;
    if ($normalizedExpiry === '0000-00-00') {
        $normalizedExpiry = null;
    }

    // Try to find an existing product with the same name, category, price, and expiry date
    if ($normalizedExpiry === null) {
        $findSql = "SELECT id, quantity FROM products 
                    WHERE name = :name 
                      AND category = :category 
                      AND price = :price
                      AND (expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '') 
                    LIMIT 1";
        $findStmt = $pdo->prepare($findSql);
        $findStmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':price' => $price,
        ]);
    } else {
        $findSql = "SELECT id, quantity FROM products 
                    WHERE name = :name 
                      AND category = :category 
                      AND price = :price
                      AND expiry_date = :expiry 
                    LIMIT 1";
        $findStmt = $pdo->prepare($findSql);
        $findStmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':price' => $price,
            ':expiry' => $normalizedExpiry,
        ]);
    }

    $existing = $findStmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Merge: add quantity to existing product instead of creating a new row
        $newQty = (int)$existing['quantity'] + (int)$quantity;
        $update = $pdo->prepare("UPDATE products 
                                 SET quantity = :qty, low_stock_threshold = :low, supplier = :supplier 
                                 WHERE id = :id");
        $update->execute([
            ':qty' => $newQty,
            ':low' => (int)$low_stock_threshold,
            ':supplier' => $supplier ?: null,
            ':id' => (int)$existing['id'],
        ]);

        $id = (int)$existing['id'];
    } else {
        // No existing match: insert new product
        $query = "INSERT INTO products (name, category, quantity, price, expiry_date, supplier, low_stock_threshold)
                  VALUES (:name, :category, :quantity, :price, :expiry_date, :supplier, :low)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            ':name' => $name,
            ':category' => $category,
            ':quantity' => $quantity,
            ':price' => $price,
            ':expiry_date' => $normalizedExpiry,
            ':supplier' => $supplier ?: null,
            ':low' => (int)$low_stock_threshold
        ]);

        $id = (int)$pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("SELECT id, name, category, quantity, price, low_stock_threshold, expiry_date, supplier FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'product' => $product]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
