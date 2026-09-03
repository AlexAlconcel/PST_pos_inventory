<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$sale_id = (int)($_GET['id'] ?? 0);

if ($sale_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

// Get sale header
$stmt = $pdo->prepare("SELECT s.*, u.username FROM sales s 
                       JOIN users u ON s.cashier_id = u.id 
                       WHERE s.id = ?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();

if (!$sale) {
    echo json_encode(['success' => false, 'error' => 'Sale not found']);
    exit;
}

// Get sale items
$stmt = $pdo->prepare("SELECT si.*, p.name FROM sales_items si 
                       JOIN products p ON si.product_id = p.id 
                       WHERE si.sale_id = ?");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'sale' => $sale,
    'items' => $items
]);
?>
