<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$search   = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$sort     = $_GET['sort'] ?? 'name';
$page     = (int)($_GET['page'] ?? 1);
$limit    = 20; 
$offset   = ($page - 1) * $limit;

// Allowed sorting
$allowed_sorts = ['name', 'price', 'quantity', 'created_at'];
$sort = in_array($sort, $allowed_sorts) ? $sort : 'name';

// Base query
$query = "FROM products WHERE 1=1";
$params = [];
$types = "";

// Search filter
if (!empty($search)) {
    $query .= " AND name LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

// Category filter
if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

// COUNT total
$countSql = "SELECT COUNT(*) AS total " . $query;
$countStmt = $pdo->prepare($countSql);

if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}

$countStmt->execute();
$countResult = $countStmt->get_result()->fetch_assoc();
$total = $countResult['total'];

// PRODUCT list
$productSql = "SELECT id, name, category, quantity, price, image, supplier, low_stock_threshold, expiry_date " . $query . " ORDER BY $sort ASC LIMIT ? OFFSET ?";
$productStmt = $pdo->prepare($productSql);

// Add pagination params
$paramsWithPaging = $params;
$paramsWithPaging[] = $limit;
$paramsWithPaging[] = $offset;

$typesWithPaging = $types . "ii";

$productStmt->bind_param($typesWithPaging, ...$paramsWithPaging);
$productStmt->execute();
$result = $productStmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    if (empty($row['image'])) {
        $row['image'] = 'public/default-product.png';
    }
    $products[] = $row;
}

// Final JSON response
echo json_encode([
    "success"  => true,
    "products" => $products,
    "total"    => $total,
    "page"     => $page,
    "pages"    => ceil($total / $limit)
]);
?>
