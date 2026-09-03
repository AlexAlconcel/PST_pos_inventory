<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$sort_by = $_GET['sort'] ?? 'quantity';
$sort_order = $_GET['order'] ?? 'ASC';
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Allowed sorting columns
$allowedSort = ['name', 'quantity', 'price', 'low_stock_threshold'];
if (!in_array($sort_by, $allowedSort)) {
    $sort_by = 'quantity';
}
if (!in_array($sort_order, ['ASC', 'DESC'])) {
    $sort_order = 'ASC';
}

// Build WHERE clause
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(name LIKE ? OR category LIKE ? OR CAST(quantity AS CHAR) LIKE ? OR CAST(price AS CHAR) LIKE ?)";
    $searchParam = '%' . $search . '%';
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

if (!empty($category)) {
    $where[] = "category = ?";
    $params[] = $category;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Check if is_active column exists, if not add it
try {
    $checkColumn = $pdo->query("SHOW COLUMNS FROM products LIKE 'is_active'");
    if ($checkColumn->rowCount() == 0) {
        $pdo->exec("ALTER TABLE products ADD COLUMN is_active TINYINT(1) DEFAULT 1 NOT NULL");
    }
} catch (Exception $e) {
    // Column might already exist or table doesn't exist yet
}

// Fetch inventory - Group by name and expiry_date, sum quantities
// Treat NULL and '0000-00-00' as the same expiry date
$query = "
    SELECT 
        id,
        name,
        category,
        quantity,
        price,
        low_stock_threshold,
        expiry_date,
        supplier,
        is_active,
        CASE
            WHEN expiry_date IS NOT NULL 
                 AND expiry_date != '0000-00-00' 
                 AND expiry_date != ''
                 AND DATE(expiry_date) < CURDATE() THEN 'EXPIRED'
            WHEN expiry_date IS NOT NULL 
                 AND expiry_date != '0000-00-00' 
                 AND expiry_date != ''
                 AND DATE(expiry_date) > CURDATE()
                 AND DATE(expiry_date) <= DATE_ADD(CURDATE(), INTERVAL 5 DAY) THEN 'EXPIRING SOON'
            WHEN quantity <= low_stock_threshold THEN 'LOW STOCK'
            ELSE 'IN STOCK'
        END AS status
    FROM (
        SELECT 
            MIN(id) as id,
            name,
            MIN(category) as category,
            SUM(quantity) as quantity,
            MIN(price) as price,
            MIN(low_stock_threshold) as low_stock_threshold,
            CASE 
                WHEN MIN(expiry_date) IS NULL OR MIN(expiry_date) = '0000-00-00' OR MIN(expiry_date) = '' THEN NULL
                ELSE MIN(expiry_date)
            END as expiry_date,
            MIN(supplier) as supplier,
            MIN(COALESCE(is_active, 1)) as is_active
        FROM products
        $whereClause
        GROUP BY name, 
                 CASE 
                     WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                     ELSE expiry_date
                 END
    ) as grouped_products
    ORDER BY $sort_by $sort_order
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group products by status
$byStatus = [
    'LOW STOCK' => array_filter($products, fn($p) => $p['status'] === 'LOW STOCK'),
    'EXPIRED' => array_filter($products, fn($p) => $p['status'] === 'EXPIRED'),
    'EXPIRING SOON' => array_filter($products, fn($p) => $p['status'] === 'EXPIRING SOON'),
    'IN STOCK' => array_filter($products, fn($p) => $p['status'] === 'IN STOCK'),
];

echo json_encode([
    'success' => true,
    'products' => $products,
    'by_status' => $byStatus,
    'summary' => [
        'total' => count($products),
        'low_stock' => count($byStatus['LOW STOCK']),
        'expired' => count($byStatus['EXPIRED']),
        'expiring_soon' => count($byStatus['EXPIRING SOON']),
        'good' => count($byStatus['IN STOCK'])
    ]
]);
?>
