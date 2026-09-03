<?php
require_once '../config.php';
requireLogin();

// Date range (default last 30 days)
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end_date']   ?? date('Y-m-d');

// Get detailed sales rows
$query = "SELECT s.id,
                 s.invoice_no,
                 u.username,
                 s.customer_name,
                 s.total_amount,
                 s.payment_amount,
                 s.change_amount,
                 s.payment_type,
                 s.created_at
          FROM sales s
          JOIN users u ON s.cashier_id = u.id
          WHERE DATE(s.created_at) BETWEEN ? AND ?
          ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$start_date, $end_date]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary totals
$totalsQuery = "SELECT
                   COALESCE(SUM(total_amount),0)   AS total_sales,
                   COALESCE(SUM(payment_amount),0) AS total_paid,
                   COUNT(*)                        AS num_transactions
                FROM sales
                WHERE DATE(created_at) BETWEEN ? AND ?";

$tstmt = $pdo->prepare($totalsQuery);
$tstmt->execute([$start_date, $end_date]);
$totals = $tstmt->fetch(PDO::FETCH_ASSOC);

$totalSales     = (float)($totals['total_sales'] ?? 0);
$totalPaid      = (float)($totals['total_paid'] ?? 0);
$numTransactions = (int)($totals['num_transactions'] ?? 0);
$avg            = $numTransactions > 0 ? $totalSales / $numTransactions : 0;

// Plain CSV download (walang pag-link sa specific app – bahala ang OS/user)
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="sales-report-' . date('Y-m-d-H-i-s') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// Gagamit tayo ng standard CSV na may comma delimiter
$delimiter = ","; 

$output = fopen('php://output', 'w');
// UTF-8 BOM para tama ang encoding sa Excel
fprintf($output, "\xEF\xBB\xBF");

// Isang flat / enumerated table lang, walang extra sections
// Header row – bawat column may malinaw na label
fputcsv($output, [
    'No',
    'Invoice',
    'Date',
    'Cashier',
    'Customer',
    'Item No',
    'Item Name',
    'Price',
    'Qty',
    'Amount',
    'Payment Type',
    'Change',
    'Total'
], $delimiter);

// Prepare item lookup per sale
$itemStmt = $pdo->prepare(
    "SELECT si.product_id, si.quantity, si.unit_price, si.subtotal, p.name
     FROM sales_items si
     JOIN products p ON si.product_id = p.id
     WHERE si.sale_id = ?"
);

$rowNumber = 1;

// Enumerated rows – tig-isang linya per item, kasama ang sale info
foreach ($sales as $row) {
    $itemStmt->execute([$row['id']]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $item) {
        $amount = (float)$item['unit_price'] * (float)$item['quantity'];
        fputcsv($output, [
            $rowNumber,
            $row['invoice_no'],
            $row['created_at'],
            $row['username'],
            $row['customer_name'],
            $item['product_id'],
            $item['name'],
            number_format((float)$item['unit_price'], 2),
            number_format((float)$item['quantity'], 2),
            number_format($amount, 2),
            $row['payment_type'],
            number_format((float)$row['change_amount'], 2),
            number_format((float)$item['subtotal'], 2)
        ], $delimiter);
        $rowNumber++;
    }
}

// Summary rows: Total Sales at Number of Transactions
fputcsv($output, [], $delimiter);
fputcsv($output, ['Total Sales', number_format($totalSales, 2)], $delimiter);
fputcsv($output, ['Number of Transactions', $numTransactions], $delimiter);

fclose($output);
exit;
?>
