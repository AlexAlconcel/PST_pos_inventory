<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$period = $_GET['period'] ?? 'daily'; // daily, weekly, monthly, yearly

try {
    $data = [];
    
    switch ($period) {
        case 'daily':
            // Last 30 days
            $query = "
                SELECT 
                    DATE(created_at) as date,
                    SUM(total_amount) as total_sales,
                    COUNT(*) as transaction_count,
                    AVG(total_amount) as avg_sale
                FROM sales
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(created_at)
                ORDER BY date ASC
            ";
            break;
            
        case 'weekly':
            // Last 12 weeks
            $query = "
                SELECT 
                    YEAR(created_at) as year,
                    WEEK(created_at) as week,
                    DATE(DATE_SUB(created_at, INTERVAL WEEKDAY(created_at) DAY)) as week_start,
                    SUM(total_amount) as total_sales,
                    COUNT(*) as transaction_count,
                    AVG(total_amount) as avg_sale
                FROM sales
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK)
                GROUP BY YEAR(created_at), WEEK(created_at)
                ORDER BY year ASC, week ASC
            ";
            break;
            
        case 'monthly':
            // Last 12 months
            $query = "
                SELECT 
                    YEAR(created_at) as year,
                    MONTH(created_at) as month,
                    DATE_FORMAT(created_at, '%Y-%m') as month_label,
                    SUM(total_amount) as total_sales,
                    COUNT(*) as transaction_count,
                    AVG(total_amount) as avg_sale
                FROM sales
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                GROUP BY YEAR(created_at), MONTH(created_at)
                ORDER BY year ASC, month ASC
            ";
            break;
            
        case 'yearly':
            // All years
            $query = "
                SELECT 
                    YEAR(created_at) as year,
                    SUM(total_amount) as total_sales,
                    COUNT(*) as transaction_count,
                    AVG(total_amount) as avg_sale
                FROM sales
                GROUP BY YEAR(created_at)
                ORDER BY year ASC
            ";
            break;
            
        default:
            throw new Exception('Invalid period');
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data based on period
    foreach ($results as $row) {
        switch ($period) {
            case 'daily':
                $data[] = [
                    'label' => date('M d', strtotime($row['date'])),
                    'date' => $row['date'],
                    'total_sales' => (float)$row['total_sales'],
                    'transaction_count' => (int)$row['transaction_count'],
                    'avg_sale' => (float)$row['avg_sale']
                ];
                break;
                
            case 'weekly':
                $data[] = [
                    'label' => 'Week ' . $row['week'] . ' ' . $row['year'],
                    'week_start' => $row['week_start'],
                    'year' => (int)$row['year'],
                    'week' => (int)$row['week'],
                    'total_sales' => (float)$row['total_sales'],
                    'transaction_count' => (int)$row['transaction_count'],
                    'avg_sale' => (float)$row['avg_sale']
                ];
                break;
                
            case 'monthly':
                $monthName = date('M', mktime(0, 0, 0, $row['month'], 1));
                $data[] = [
                    'label' => $monthName . ' ' . $row['year'],
                    'month_label' => $row['month_label'],
                    'year' => (int)$row['year'],
                    'month' => (int)$row['month'],
                    'total_sales' => (float)$row['total_sales'],
                    'transaction_count' => (int)$row['transaction_count'],
                    'avg_sale' => (float)$row['avg_sale']
                ];
                break;
                
            case 'yearly':
                $data[] = [
                    'label' => (string)$row['year'],
                    'year' => (int)$row['year'],
                    'total_sales' => (float)$row['total_sales'],
                    'transaction_count' => (int)$row['transaction_count'],
                    'avg_sale' => (float)$row['avg_sale']
                ];
                break;
        }
    }
    
    // Calculate summary statistics
    $summary = [
        'total_sales' => array_sum(array_column($data, 'total_sales')),
        'total_transactions' => array_sum(array_column($data, 'transaction_count')),
        'avg_sale' => count($data) > 0 ? array_sum(array_column($data, 'avg_sale')) / count($data) : 0,
        'max_sale' => count($data) > 0 ? max(array_column($data, 'total_sales')) : 0,
        'min_sale' => count($data) > 0 ? min(array_column($data, 'total_sales')) : 0
    ];
    
    echo json_encode([
        'success' => true,
        'period' => $period,
        'data' => $data,
        'summary' => $summary
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

