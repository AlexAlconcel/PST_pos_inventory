<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// GET - Retrieve products
if ($method === 'GET') {
    // Check if specific product requested
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => $product ? true : false,
            'products' => $product ? [$product] : [],
            'total' => $product ? 1 : 0,
            'page' => 1,
            'pages' => 1
        ]);
        exit;
    }

    $search = $_GET['search'] ?? '';
    $category = $_GET['category'] ?? '';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT * FROM products WHERE 1=1";
    $params = [];
    
    if ($search) {
        $query .= " AND name LIKE ?";
        $params[] = "%$search%";
    }
    
    if ($category) {
        $query .= " AND category = ?";
        $params[] = $category;
    }
    
    // Count total
    $countQuery = "SELECT COUNT(*) as count FROM products WHERE 1=1";
    if ($search) $countQuery .= " AND name LIKE ?";
    if ($category) $countQuery .= " AND category = ?";
    
    $countStmt = $pdo->prepare($countQuery);
    $countStmt->execute($params);
    $total = $countStmt->fetch()['count'];
    
    // Get data
    $query .= " ORDER BY name ASC LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'total' => $total,
        'page' => $page,
        'pages' => ceil($total / $limit)
    ]);
}

// POST - Create product
else if ($method === 'POST') {
    $name = $_POST['name'] ?? '';
    $category = $_POST['category'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $expiry_date = $_POST['expiry_date'] ?? null;
    $supplier = $_POST['supplier'] ?? '';
    $low_stock_threshold = (int)($_POST['low_stock_threshold'] ?? 5);
    
    if (empty($name) || empty($category) || $price <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }
    
    $stmt = $pdo->prepare(
        "INSERT INTO products (name, category, quantity, price, expiry_date, supplier, low_stock_threshold) 
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    
    if ($stmt->execute([$name, $category, $quantity, $price, $expiry_date, $supplier, $low_stock_threshold])) {
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Insert failed']);
    }
}

// PUT - Update product (use POST with _method)
else if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
    $id = (int)($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $category = $_POST['category'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $expiry_date = $_POST['expiry_date'] ?? null;
    $supplier = $_POST['supplier'] ?? '';
    $low_stock_threshold = (int)($_POST['low_stock_threshold'] ?? 5);
    
    if ($id <= 0 || empty($name) || empty($category) || $price <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }
    
    $stmt = $pdo->prepare(
        "UPDATE products SET name = ?, category = ?, quantity = ?, price = ?, expiry_date = ?, supplier = ?, low_stock_threshold = ? WHERE id = ?"
    );
    
    if ($stmt->execute([$name, $category, $quantity, $price, $expiry_date, $supplier, $low_stock_threshold, $id])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Update failed']);
    }
}

// DELETE - Delete product
else if ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'DELETE') {
    $id = (int)($_POST['id'] ?? 0);
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid ID']);
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$id])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Delete failed']);
    }
}
?>
