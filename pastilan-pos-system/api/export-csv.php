<?php
require_once '../config.php';
requireLogin();

$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$query = "SELECT s.id, s.invoice_no, u.username, s.customer_name, s.total_amount, 
           s.payment_type, s.created_at
       FROM sales s 
       JOIN users u ON s.cashier_id = u.id 
       WHERE DATE(s.created_at) BETWEEN ? AND ? 
       ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create CSV
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales-' . date('Y-m-d-H-i-s') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Invoice', 'Cashier', 'Customer', 'Amount', 'Payment Type', 'Date']);
// Fetch sales rows with payment and change
$query = "SELECT s.id, s.invoice_no, u.username, s.customer_name, s.total_amount, s.payment_amount, s.change_amount, s.payment_type, s.created_at
          FROM sales s
          JOIN users u ON s.cashier_id = u.id
          WHERE DATE(s.created_at) BETWEEN ? AND ?
          ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary totals
$totalsQuery = "SELECT
                   COALESCE(SUM(total_amount),0) as total_sales,
                   COALESCE(SUM(payment_amount),0) as total_paid,
                   COUNT(*) as num_transactions
                FROM sales
                WHERE DATE(created_at) BETWEEN ? AND ?";

$tstmt = $pdo->prepare($totalsQuery);
$tstmt->execute([$start_date, $end_date]);
$totals = $tstmt->fetch(PDO::FETCH_ASSOC);

$totalSales = (float)($totals['total_sales'] ?? 0);
$totalPaid = (float)($totals['total_paid'] ?? 0);
$numTransactions = (int)($totals['num_transactions'] ?? 0);
$avg = $numTransactions > 0 ? $totalSales / $numTransactions : 0;

// Create CSV (presentable)
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales-report-' . date('Y-m-d-H-i-s') . '.csv"');

$output = fopen('php://output', 'w');

// Report title and date range
fputcsv($output, ['Sales Report - Pastilan (PST)']);
fputcsv($output, ['Date Range', "$start_date to $end_date"]);
fputcsv($output, []);

// Summary section
fputcsv($output, ['Summary']);
fputcsv($output, ['Total Sales', 'Total Paid', 'Transactions', 'Average Transaction']);
fputcsv($output, [
    '₱' . number_format($totalSales, 2),
    '₱' . number_format($totalPaid, 2),
    $numTransactions,
    '₱' . number_format($avg, 2)
]);
fputcsv($output, []);

// Table header
fputcsv($output, ['Invoice', 'Date', 'Cashier', 'Customer', 'Amount', 'Paid', 'Change', 'Payment Type']);


require_once '../config.php';
requireLogin();

$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

$query = "SELECT s.id, s.invoice_no, u.username, s.customer_name, s.total_amount, s.payment_amount, s.change_amount, s.payment_type, s.created_at
          FROM sales s
          JOIN users u ON s.cashier_id = u.id
          WHERE DATE(s.created_at) BETWEEN ? AND ?
          ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary totals
$totalsQuery = "SELECT
                   COALESCE(SUM(total_amount),0) as total_sales,
                   COALESCE(SUM(payment_amount),0) as total_paid,
                   COUNT(*) as num_transactions
                FROM sales
                WHERE DATE(created_at) BETWEEN ? AND ?";

$tstmt = $pdo->prepare($totalsQuery);
$tstmt->execute([$start_date, $end_date]);
$totals = $tstmt->fetch(PDO::FETCH_ASSOC);

$totalSales = (float)($totals['total_sales'] ?? 0);
$totalPaid = (float)($totals['total_paid'] ?? 0);
$numTransactions = (int)($totals['num_transactions'] ?? 0);
$avg = $numTransactions > 0 ? $totalSales / $numTransactions : 0;

// Create CSV (presentable)
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales-report-' . date('Y-m-d-H-i-s') . '.csv"');

$output = fopen('php://output', 'w');

// Report title and date range
fputcsv($output, ['Sales Report - Pastilan (PST)']);
fputcsv($output, ['Date Range', "$start_date to $end_date"]);
fputcsv($output, []);

// Summary section
fputcsv($output, ['Summary']);
fputcsv($output, ['Total Sales', 'Total Paid', 'Transactions', 'Average Transaction']);
fputcsv($output, [
    number_format($totalSales, 2),
    number_format($totalPaid, 2),
    $numTransactions,
    number_format($avg, 2)
]);
fputcsv($output, []);

// Table header (no Customer Phone column)
fputcsv($output, ['Invoice', 'Date', 'Cashier', 'Customer', 'Amount', 'Paid', 'Change', 'Payment Type']);

foreach ($sales as $row) {
    fputcsv($output, [
        $row['invoice_no'],
        $row['created_at'],
        $row['username'],
        $row['customer_name'],
        number_format((float)$row['total_amount'], 2),
        number_format((float)$row['payment_amount'], 2),
        number_format((float)$row['change_amount'], 2),
        $row['payment_type']
    ]);
}

fclose($output);
exit;
?>
