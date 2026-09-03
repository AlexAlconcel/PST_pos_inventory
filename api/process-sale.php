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

    // Server-side validation: payment must be enough
    if ($payment_amount < $total_amount) {
        echo json_encode([
            'success' => false,
            'error' => 'Amount paid is not enough to cover the total amount.',
        ]);
        $pdo->rollBack();
        exit;
    }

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
    
    // For each cart item, find products matching name+category+price and deduct from soonest expiring first
    foreach ($items as $item) {
        $itemName = $item['name'] ?? '';
        $itemCategory = $item['category'] ?? '';
        $itemPrice = (float)($item['price'] ?? 0);
        $itemQty = (int)($item['quantity'] ?? 0);
        $remainingQty = $itemQty;
        
        // Find all products matching name+category+price, ordered by expiry_date ASC (soonest first, NULL last)
        $findProducts = $pdo->prepare("
            SELECT id, quantity, expiry_date 
            FROM products 
            WHERE name = ? 
              AND category = ? 
              AND price = ?
              AND COALESCE(is_active, 1) = 1
              AND quantity > 0
            ORDER BY 
              CASE 
                WHEN expiry_date IS NULL OR expiry_date = '0000-00-00' OR expiry_date = '' THEN 1
                ELSE 0
              END,
              expiry_date ASC,
              id ASC
        ");
        $findProducts->execute([$itemName, $itemCategory, $itemPrice]);
        $matchingProducts = $findProducts->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($matchingProducts)) {
            throw new Exception("Product not found or out of stock: {$itemName}");
        }
        
        // Deduct quantity from products expiring soonest first (FIFO)
        foreach ($matchingProducts as $product) {
            if ($remainingQty <= 0) break;
            
            $productId = (int)$product['id'];
            $productQty = (int)$product['quantity'];
            $deductQty = min($remainingQty, $productQty);
            
            // Update product quantity
            $updateStmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
            $updateStmt->execute([$deductQty, $productId]);
            
            // Insert sale item record
            $stmt->execute([
                $sale_id,
                $productId,
                $deductQty,
                $itemPrice,
                $deductQty * $itemPrice
            ]);
            
            $remainingQty -= $deductQty;
        }
        
        // If we couldn't fulfill the entire quantity, rollback
        if ($remainingQty > 0) {
            throw new Exception("Insufficient stock for: {$itemName}. Required: {$itemQty}, Available: " . ($itemQty - $remainingQty));
        }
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
