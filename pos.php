<?php
require_once 'config.php';
requireLogin();

// Fetch products from database
// NOTE: `pastilan_pst.sql` defines `products` without an `image` column,
// so we only select the existing fields to avoid query errors.
$products = [];
$search = $_GET['search'] ?? '';
try {
    // Check if is_active column exists, if not add it
    try {
        $checkColumn = $pdo->query("SHOW COLUMNS FROM products LIKE 'is_active'");
        if ($checkColumn->rowCount() == 0) {
            $pdo->exec("ALTER TABLE products ADD COLUMN is_active TINYINT(1) DEFAULT 1 NOT NULL");
        }
    } catch (Exception $e) {
        // Column might already exist or table doesn't exist yet
    }
    
    // For POS, merge products that have the same name, category, and price,
    // regardless of expiry date. This avoids duplicate buttons for the same item.
    $params = [];
    $where = "WHERE COALESCE(is_active, 1) = 1";
    if (!empty($search)) {
        $where .= " AND name LIKE ?";
        $params[] = "%$search%";
    }

    $query = "
        SELECT 
            MIN(id) AS id,
            name,
            category,
            price,
            SUM(quantity) AS quantity
        FROM products
        $where
        GROUP BY name, category, price
        ORDER BY name
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group products by main POS categories
    $groupedProducts = [
        'Pastil' => [],
        'Drinks' => [],
        'Add Ons' => [],
        'Others' => [],
    ];

    foreach ($products as $p) {
        $category = $p['category'] ?? '';
        if (isset($groupedProducts[$category])) {
            $groupedProducts[$category][] = $p;
        } else {
            $groupedProducts['Others'][] = $p;
        }
    }
} catch (PDOException $e) {
    // Optional: log the error in development
    // error_log('POS products query error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <link rel="stylesheet" href="styles/toast.css">
    <link rel="stylesheet" href="styles/pos.css">
</head>
<body class="app-layout">
    <!-- ... existing sidebar ... -->
    <aside class="sidebar">
        <div class="sidebar-header">
        <h1 class="sidebar-title">PST Express</h1>
        <span class="sidebar-subtitle">Pastil Sa Tabi - Silang</span>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>
            <a href="pos.php" class="nav-item active">
                <span class="nav-icon">🛒</span>
                <span class="nav-label">POS</span>
            </a>
            <a href="sales-history.php" class="nav-item">
                <span class="nav-icon">📋</span>
                <span class="nav-label">Sales History</span>
            </a>
            <a href="inventory.php" class="nav-item">
                <span class="nav-icon">📈</span>
                <span class="nav-label">Inventory</span>
            </a>
            <a href="analytics.php" class="nav-item">
                <span class="nav-icon">📉</span>
                <span class="nav-label">Analytics</span>
            </a>
            <?php if (hasRole('admin')): ?>

            <?php endif; ?>
        </nav>
        
        <div class="sidebar-footer">
            <a href="api/logout.php" class="btn btn-logout">
                <span class="nav-icon">🚪</span>
                <span class="nav-label">Logout</span>
            </a>
        </div>
    </aside>
    
    <main class="main-content">
        <header class="top-bar">
            <div class="top-bar-left">
                <h2>Point of Sale</h2>
            </div>
            <div class="top-bar-right">
                <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
                    <span class="theme-toggle-icon" data-theme-icon>🌙</span>
                    <span class="theme-toggle-label" data-theme-label>Dark</span>
                </button>
                <span class="current-time" id="current-time"></span>
            </div>
        </header>
        
        <div class="pos-container">
            <!-- Products Section -->
            <div class="pos-products">
                <div class="products-header">
                    
                </div>
                
                <div id="products-grid">
                    <?php
                        $allEmpty = empty($products);
                        $sectionLabels = [
                            'Pastil' => 'Foods',
                            'Drinks' => 'Drinks',
                            'Add Ons' => 'Add Ons',
                            'Others' => 'Others'
                        ];
                    ?>
                    <?php if ($allEmpty): ?>
                        <p class="text-center" id="no-products-msg">No products found.</p>
                    <?php else: ?>
                        <?php foreach ($sectionLabels as $catKey => $label): ?>
                            <?php if (!empty($groupedProducts[$catKey])): ?>
                                <div class="category-section">
                                    <h3 class="category-title"><?php echo htmlspecialchars($label); ?></h3>
                                    <div class="products-grid">
                                        <?php foreach ($groupedProducts[$catKey] as $product): ?>
                                            <div
                                                class="product-card"
                                                data-name="<?php echo htmlspecialchars(strtolower($product['name'])); ?>"
                                                onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', '<?php echo htmlspecialchars($product['category']); ?>', <?php echo $product['price']; ?>, <?php echo $product['quantity']; ?>)"
                                            >
                                                <div class="product-image">
                                                    <img src="public/placeholder.jpg" alt="<?php echo htmlspecialchars($product['name']); ?>" onerror="this.src='public/placeholder.jpg'">
                                                </div>
                                                <div class="product-info">
                                                    <h4 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h4>
                                                    <div class="product-price">₱<?php echo number_format($product['price'], 2); ?></div>
                                                    <button class="btn btn-primary btn-sm add-to-cart-btn" onclick="event.stopPropagation(); addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', '<?php echo htmlspecialchars($product['category']); ?>', <?php echo $product['price']; ?>, <?php echo $product['quantity']; ?>)">
                                                        Add to Cart
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <hr class="category-divider">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <p class="text-center" id="no-products-msg" style="display: none;">No products found.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Cart Section -->
            <div class="pos-cart">
                <div class="cart-header">
                    <h3>Cart</h3>
                    <button id="clear-cart-btn" class="btn-text">Clear</button>
                </div>
                
                <div class="cart-items" id="cart-items">
                    <p class="empty-message">No items in cart</p>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="subtotal">₱0.00</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="total">₱0.00</span>
                    </div>
                </div>
                
                <div class="payment-section">
                    <div class="form-group">
                        <label>Customer Name</label>
                        <input type="text" id="customer-name" class="form-control" placeholder="Customer name (optional)">
                    </div>

                    <div class="payment-row">
                        <div class="form-group" style="width: 140px;">
                            <label>Payment Type</label>
                            <select id="payment-type" class="form-control" style="width: 100%;">
                                <option value="cash">Cash</option>
                            </select>
                        </div>
                        <div class="form-group" style="width: 140px;">
                            <label>Amount Paid</label>
                            <input type="number" id="payment-amount" placeholder="0.00" step="0.01" class="form-control" style="width: 100%;">
                        </div>
                    </div>
                    
                    <div class="summary-row change">
                        <span>Change</span>
                        <span id="change-amount">₱0.00</span>
                    </div>
                </div>
                
                <div class="cart-actions">
                    <button id="checkout-btn" class="btn btn-primary btn-block">Complete Sale</button>
                </div>
            </div>
        </div>
    </main>
    
<!-- Receipt Modal - Hidden by default, only shows after Complete Sale button is clicked -->
<div id="receipt-modal" class="modal">
    <div class="modal-content receipt-modal">
        <div class="receipt-header">
            <div>
                <h2>PST Express</h2>
                <p>Receipt</p>
            </div>
            <button type="button"
                    id="close-receipt-btn"
                    class="modal-close"
                    onclick="closeReceiptModal(event)"
                    title="Close">×</button>
        </div>

        <div class="receipt-body" id="receipt-content">
            <!-- Receipt will be generated here after Complete Sale -->
        </div>

        <div class="receipt-actions">
            <button id="print-receipt-btn"
                    onclick="printLastReceipt()"
                    class="btn-print">
                Print
            </button>
        </div>
    </div>
</div>

    
    <script src="js/theme.js"></script>
    <script src="js/utils.js"></script>
    <script src="js/pos.js"></script>
</body>
</html>
