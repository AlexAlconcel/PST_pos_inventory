<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

// Total Products - Count unique combinations of name and expiry_date
// Treat NULL and '0000-00-00' as the same expiry date
$stmt = $pdo->query("
    SELECT COUNT(*) as count
    FROM (
        SELECT name, 
               CASE 
                   WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                   ELSE expiry_date
               END as expiry_date
        FROM products
        GROUP BY name, 
                 CASE 
                     WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                     ELSE expiry_date
                 END
    ) as unique_products
");
$totalProducts = $stmt->fetch()['count'];

// Total Sales Today
$stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(created_at) = CURDATE()");
$salesToday = $stmt->fetch()['total'];

// Total Transactions Today
$stmt = $pdo->query("SELECT COUNT(*) as count FROM sales WHERE DATE(created_at) = CURDATE()");
$transactionsToday = $stmt->fetch()['count'];

// Low Stock Alerts
// Group by name and expiry_date to match inventory logic
$stmt = $pdo->query("
    SELECT 
        MIN(id) as id,
        name,
        SUM(quantity) as quantity,
        MIN(low_stock_threshold) as low_stock_threshold
    FROM products
    GROUP BY name, 
             CASE 
                 WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                 ELSE expiry_date
             END
    HAVING SUM(quantity) <= MIN(low_stock_threshold)
    ORDER BY SUM(quantity) ASC
    LIMIT 5
");
$lowStockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Expired Products (expiry_date is in the past and not NULL/0000-00-00)
// Group by name and expiry_date to match inventory logic
$stmt = $pdo->query("
    SELECT 
        MIN(id) as id,
        name,
        SUM(quantity) as quantity,
        expiry_date,
        DATEDIFF(CURDATE(), expiry_date) as days_expired
    FROM (
        SELECT 
            id,
            name,
            quantity,
            CASE 
                WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                ELSE expiry_date
            END as expiry_date
        FROM products
    ) as normalized_products
    WHERE expiry_date IS NOT NULL 
      AND DATE(expiry_date) < CURDATE()
    GROUP BY name, expiry_date
    ORDER BY expiry_date ASC
    LIMIT 10
");
$expiredItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Almost Expired Products (expiring within 5 days - 1 to 5 days from today)
// This query uses the EXACT same logic as get-inventory.php to detect "EXPIRING SOON" products
// Products shown here will match exactly what shows as "EXPIRING SOON" in inventory.php
// Uses the same query structure and CASE statement logic as inventory.php
$stmt = $pdo->query("
    SELECT 
        id,
        name,
        quantity,
        expiry_date,
        is_active,
        DATEDIFF(expiry_date, CURDATE()) as days_until_expiry
    FROM (
        SELECT 
            id,
            name,
            quantity,
            expiry_date,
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
                SUM(quantity) as quantity,
                MIN(low_stock_threshold) as low_stock_threshold,
                CASE 
                    WHEN MIN(expiry_date) IS NULL OR MIN(expiry_date) = '0000-00-00' OR MIN(expiry_date) = '' THEN NULL
                    ELSE MIN(expiry_date)
                END as expiry_date,
                MIN(COALESCE(is_active, 1)) as is_active
            FROM products
            GROUP BY name, 
                     CASE 
                         WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                         ELSE expiry_date
                     END
        ) as grouped_products
    ) as products_with_status
    WHERE status = 'EXPIRING SOON'
    ORDER BY expiry_date ASC
    LIMIT 50
");
try {
    $almostExpiredItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Ensure it's always an array for dashboard.js
    if (!is_array($almostExpiredItems)) {
        $almostExpiredItems = [];
    }
} catch (Exception $e) {
    // Log error and return empty array
    error_log("Error fetching almost expired items: " . $e->getMessage());
    $almostExpiredItems = [];
}

// Expired Products Analytics
// Group by name and expiry_date to match inventory logic
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as count,
        SUM(quantity) as total_quantity
    FROM (
        SELECT 
            name,
            SUM(quantity) as quantity,
            CASE 
                WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                ELSE expiry_date
            END as expiry_date
        FROM products
        GROUP BY name, 
                 CASE 
                     WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                     ELSE expiry_date
                 END
    ) as grouped_products
    WHERE expiry_date IS NOT NULL 
      AND DATE(expiry_date) < CURDATE()
");
$expiredStats = $stmt->fetch(PDO::FETCH_ASSOC);

// Almost Expired Products Analytics
// Group by name and expiry_date to match inventory logic
$stmt = $pdo->query("
    SELECT 
        COUNT(*) as count,
        SUM(quantity) as total_quantity
    FROM (
        SELECT 
            name,
            SUM(quantity) as quantity,
            CASE 
                WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                ELSE expiry_date
            END as expiry_date
        FROM products
        GROUP BY name, 
                 CASE 
                     WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN NULL
                     ELSE expiry_date
                 END
    ) as grouped_products
    WHERE expiry_date IS NOT NULL 
      AND DATE(expiry_date) > CURDATE()
      AND DATE(expiry_date) <= DATE_ADD(CURDATE(), INTERVAL 5 DAY)
");
$almostExpiredStats = $stmt->fetch(PDO::FETCH_ASSOC);

// Debug: Log the almost expired items count for troubleshooting
error_log("Dashboard: Almost expired items count: " . count($almostExpiredItems));
if (count($almostExpiredItems) > 0) {
    error_log("Dashboard: Sample item: " . json_encode($almostExpiredItems[0]));
}

echo json_encode([
    'success' => true,
    'total_products' => $totalProducts,
    'sales_today' => (float)$salesToday,
    'transactions_today' => $transactionsToday,
    'low_stock_items' => $lowStockItems,
    'expired_items' => $expiredItems,
    'almost_expired_items' => $almostExpiredItems, // Notification data for dashboard expiration reminder - matches inventory "EXPIRING SOON" status
    'expired_stats' => [
        'count' => (int)$expiredStats['count'],
        'total_quantity' => (int)$expiredStats['total_quantity']
    ],
    'almost_expired_stats' => [
        'count' => (int)$almostExpiredStats['count'],
        'total_quantity' => (int)$almostExpiredStats['total_quantity']
    ]
]);
?>
