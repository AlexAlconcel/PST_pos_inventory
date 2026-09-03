<?php
require_once 'config.php';
// requireLogin(); // Commented out for testing

header('Content-Type: application/json');

$sort_by = $_GET['sort'] ?? 'quantity';
$sort_order = $_GET['order'] ?? 'ASC';

if (!in_array($sort_by, ['name', 'quantity', 'price', 'low_stock_threshold'])) {
    $sort_by = 'quantity';
}
if (!in_array($sort_order, ['ASC', 'DESC'])) {
    $sort_order = 'ASC';
}

// Get inventory with status
$stmt = $pdo->query("
    SELECT id, name, category, quantity, price, low_stock_threshold, expiry_date, supplier,
           CASE
               WHEN quantity <= low_stock_threshold THEN 'low'
               WHEN expiry_date AND DATE(expiry_date) < CURDATE() THEN 'expired'
               ELSE 'good'
           END as status
    FROM products
    ORDER BY $sort_by $sort_order
");

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by status
$byStatus = [
    'low' => array_filter($products, fn($p) => $p['status'] === 'low'),
    'expired' => array_filter($products, fn($p) => $p['status'] === 'expired'),
    'good' => array_filter($products, fn($p) => $p['status'] === 'good')
];

echo json_encode([
    'success' => true,
    'products' => $products,
    'by_status' => $byStatus,
    'summary' => [
        'total' => count($products),
        'low_stock' => count($byStatus['low']),
        'expired' => count($byStatus['expired']),
        'good' => count($byStatus['good'])
    ]
]);
?>
