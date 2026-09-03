<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$items = json_decode($_POST['items'] ?? '[]', true);
$payment_amount = (float)($_POST['payment_amount'] ?? 0);
$payment_type = $_POST['payment_type'] ?? 'cash';
$customer_name = trim($_POST['customer_name'] ?? '');

if (empty($items)) {
    echo json_encode(['success' => false, 'error' => 'No items in cart']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Calculate totals (tax removed)
    $subtotal = array_sum(array_column($items, 'subtotal'));
    $total_amount = $subtotal;
    $change_amount = $payment_amount - $total_amount;
    
    // Generate invoice number
    $invoice_no = 'PST-' . date('YmdHis') . '-' . rand(1000, 9999);
    
    // Insert sale including optional customer name (no tax column)
    $stmt = $pdo->prepare(
        "INSERT INTO sales (invoice_no, cashier_id, customer_name, total_amount, payment_type, payment_amount, change_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $invoice_no,
        $_SESSION['user_id'],
        $customer_name ?: null,
        $total_amount,
        $payment_type,
        $payment_amount,
        $change_amount
    ]);
    
    $sale_id = $pdo->lastInsertId();
    
    // Insert sale items and update inventory
    $stmt = $pdo->prepare(
        "INSERT INTO sales_items (sale_id, product_id, quantity, unit_price, subtotal)
         VALUES (?, ?, ?, ?, ?)"
    );
    
    $updateStmt = $pdo->prepare(
        "UPDATE products SET quantity = quantity - ? WHERE id = ?"
    );
    
    foreach ($items as $item) {
        $stmt->execute([
            $sale_id,
            $item['id'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        ]);
        
        $updateStmt->execute([$item['quantity'], $item['id']]);
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'sale_id' => $sale_id,
        'invoice_no' => $invoice_no,
        'total_amount' => $total_amount,
        'change_amount' => $change_amount,
        'customer_name' => $customer_name,
        'payment_amount' => $payment_amount
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
