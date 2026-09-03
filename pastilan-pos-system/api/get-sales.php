<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['q'] ?? '');
$limit = 15;
$limit = (int)$limit;
$offset = ($page - 1) * $limit;

$query = "SELECT s.*, u.username FROM sales s 
          JOIN users u ON s.cashier_id = u.id 
          WHERE DATE(s.created_at) BETWEEN ? AND ? ";

if ($search !== '') {
    $query .= "AND (s.invoice_no LIKE ? OR s.customer_name LIKE ? OR u.username LIKE ?) ";
}

$query .= "ORDER BY s.created_at DESC 
           LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($query);
$stmt->bindValue(1, $start_date);
$stmt->bindValue(2, $end_date);

$bindIndex = 3;
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt->bindValue($bindIndex++, $like);
    $stmt->bindValue($bindIndex++, $like);
    $stmt->bindValue($bindIndex++, $like);
}

$stmt->bindValue($bindIndex++, $limit, PDO::PARAM_INT);
$stmt->bindValue($bindIndex, $offset, PDO::PARAM_INT);
$stmt->execute();
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count total (respecting search)
$countQuery = "SELECT COUNT(*) as count FROM sales s 
               JOIN users u ON s.cashier_id = u.id 
               WHERE DATE(s.created_at) BETWEEN ? AND ? ";
if ($search !== '') {
    $countQuery .= "AND (s.invoice_no LIKE ? OR s.customer_name LIKE ? OR u.username LIKE ?)";
}
$countStmt = $pdo->prepare($countQuery);
$countParams = [$start_date, $end_date];
if ($search !== '') {
    $countParams[] = $like;
    $countParams[] = $like;
    $countParams[] = $like;
}
$countStmt->execute($countParams);
 $countRow = $countStmt->fetch();
 $total = (int)($countRow['count'] ?? 0);

// Calculate totals for report (respecting search)
$totalQuery = "SELECT 
               SUM(s.total_amount) as total_sales,
               COUNT(*) as num_transactions
               FROM sales s
               JOIN users u ON s.cashier_id = u.id
               WHERE DATE(s.created_at) BETWEEN ? AND ? ";
if ($search !== '') {
    $totalQuery .= "AND (s.invoice_no LIKE ? OR s.customer_name LIKE ? OR u.username LIKE ?)";
}
$totalStmt = $pdo->prepare($totalQuery);
$totalParams = [$start_date, $end_date];
if ($search !== '') {
    $totalParams[] = $like;
    $totalParams[] = $like;
    $totalParams[] = $like;
}
$totalStmt->execute($totalParams);
 $totals = $totalStmt->fetch();

echo json_encode([
    'success' => true,
    'sales' => $sales,
    'totals' => $totals,
    'page' => $page,
    'pages' => $total > 0 ? ceil($total / $limit) : 0,
    'total_count' => $total
]);
?>
