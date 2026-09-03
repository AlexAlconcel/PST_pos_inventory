<?php
require_once '../config.php';
requireLogin();
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'error' => 'Missing product id.']);
    exit;
}

try {
    // First, check if is_active column exists, if not add it
    $checkColumn = $pdo->query("SHOW COLUMNS FROM products LIKE 'is_active'");
    if ($checkColumn->rowCount() == 0) {
        $pdo->exec("ALTER TABLE products ADD COLUMN is_active TINYINT(1) DEFAULT 1 NOT NULL");
    }
    
    // Get current status
    $stmt = $pdo->prepare("SELECT is_active FROM products WHERE id = ?");
    $stmt->execute([(int)$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'error' => 'Product not found.']);
        exit;
    }
    
    // Toggle status (1 -> 0, 0 -> 1)
    $newStatus = $product['is_active'] ? 0 : 1;
    
    // Update product status
    $stmt = $pdo->prepare("UPDATE products SET is_active = ? WHERE id = ?");
    $stmt->execute([$newStatus, (int)$id]);
    
    echo json_encode([
        'success' => true,
        'is_active' => $newStatus,
        'message' => $newStatus ? 'Product activated' : 'Product disabled'
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
