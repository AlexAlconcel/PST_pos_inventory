<?php
require_once '../config.php';
requireLogin();
header('Content-Type: application/json');

// product_id required
$product_id = $_POST['product_id'] ?? null;
$qty_change = isset($_POST['qty_change']) ? (int)$_POST['qty_change'] : null;
$reason = trim($_POST['reason'] ?? '');
$category = trim($_POST['category'] ?? '');
$price = isset($_POST['price']) ? $_POST['price'] : null;
$low_stock_threshold = isset($_POST['low_stock_threshold']) ? (int)$_POST['low_stock_threshold'] : null;
$expiry_date = $_POST['expiry_date'] ?? null;

if (!$product_id) {
    echo json_encode(['success' => false, 'error' => 'Missing product id.']);
    exit;
}

// resolve user id from session (works with either key)
$userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
if (!$userId) $userId = 0;

try {
    $pdo->beginTransaction();

    // get current product
    $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id = ? FOR UPDATE");
    $stmt->execute([(int)$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Product not found.']);
        exit;
    }
    $currentQty = (int)$product['quantity'];

    // apply qty change if provided
    if ($qty_change !== null) {
        $newQty = $currentQty + $qty_change;
        if ($newQty < 0) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Resulting quantity cannot be negative.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE products SET quantity = :q WHERE id = :id");
        $stmt->execute([':q' => $newQty, ':id' => (int)$product_id]);

        // record adjustment
        $stmt = $pdo->prepare("INSERT INTO stock_adjustments (product_id, qty_change, reason, user_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([(int)$product_id, (int)$qty_change, $reason ?: null, (int)$userId]);
    }

    // optional product field updates
    $updateFields = [];
    $updateParams = [];
    if ($category !== '') {
        $updateFields[] = "category = :category";
        $updateParams[':category'] = $category;
    }
    if ($price !== null && is_numeric($price)) {
        $updateFields[] = "price = :price";
        $updateParams[':price'] = (float)$price;
    }
    if ($low_stock_threshold !== null) {
        $updateFields[] = "low_stock_threshold = :low";
        $updateParams[':low'] = (int)$low_stock_threshold;
    }
    if ($expiry_date !== null) {
        $updateFields[] = "expiry_date = :expiry";
        $updateParams[':expiry'] = $expiry_date ?: null;
    }

    if (!empty($updateFields)) {
        $updateParams[':id'] = (int)$product_id;
        $stmt = $pdo->prepare("UPDATE products SET " . implode(', ', $updateFields) . " WHERE id = :id");
        $stmt->execute($updateParams);
    }

    $pdo->commit();

    // Return fresh product row
    $stmt = $pdo->prepare("SELECT id, name, category, quantity, price, low_stock_threshold, expiry_date, supplier FROM products WHERE id = ?");
    $stmt->execute([(int)$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'product' => $product]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
