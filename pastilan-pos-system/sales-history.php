<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales History - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <link rel="stylesheet" href="styles/toast.css">
    <link rel="stylesheet" href="styles/sales.css">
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
            <a href="pos.php" class="nav-item">
                <span class="nav-icon">🛒</span>
                <span class="nav-label">POS</span>
            </a>
            <a href="sales-history.php" class="nav-item active">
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
                <h2>Sales History & Reports</h2>
            </div>
            <div class="top-bar-right">
                <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
                    <span class="theme-toggle-icon" data-theme-icon>🌙</span>
                    <span class="theme-toggle-label" data-theme-label>Dark</span>
                </button>
                <span class="current-time" id="current-time"></span>
                <div class="user-info">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
            </div>
        </header>
        
        <div class="content">
            <!-- Summary Cards -->
            <div class="report-summary">
                <div class="summary-card">
                    <h4>Total Sales</h4>
                    <p class="summary-value" id="total-sales">₱0.00</p>
                </div>
                <div class="summary-card">
                    <h4>Transactions</h4>
                    <p class="summary-value" id="total-transactions">0</p>
                </div>
                <div class="summary-card">
                    <h4>Avg. Transaction</h4>
                    <p class="summary-value" id="avg-transaction">₱0.00</p>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="sales-filters">
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" id="start-date" class="form-control">
                </div>
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" id="end-date" class="form-control">
                </div>
                <div class="filter-group" style="flex:1; max-width: 320px;">
                    <label>Search</label>
                    <input
                        type="text"
                        id="sales-search"
                        class="search-box form-control"
                        placeholder="Search by customer, cashier, or invoice..."
                    >
                </div>
                <button id="filter-btn" class="btn btn-primary">Filter</button>
                <button id="refresh-btn" class="btn btn-outline">Refresh</button>
                <button id="export-btn" class="btn btn-secondary">Export CSV</button>
            </div>
            
            <!-- Sales Table -->
            <div class="sales-table-wrapper">
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Customer</th>
                            <th>Cashier</th>
                            <th>Amount</th>
                            <th>Paid</th>
                            <th>Payment Type</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="sales-list">
                        <tr><td colspan="8" class="text-center">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Action Buttons Template (hidden, used for cloning) -->
            <template id="action-buttons-template">
                <div class="action-buttons">
                    <button class="btn-view" data-action="view">
                        <span class="btn-icon">🔍</span>
                        <span>View</span>
                    </button>
                    <button class="btn-print" data-action="print">
                        <span class="btn-icon">🖨️</span>
                        <span>Print</span>
                    </button>
                </div>
            </template>
            
            <div class="pagination" id="pagination"></div>
        </div>
    </main>
    
    <!-- Detail Modal -->
    <div id="detail-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Receipt Details</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div id="detail-content" class="modal-body">
                <!-- Details will be loaded here -->
            </div>
            <div id="detail-modal-footer" class="modal-footer" style="display: none; padding: var(--space-md); border-top: 1px solid var(--color-border); display: flex; gap: 0.5rem; justify-content: flex-end;">
                <!-- Buttons will be loaded here -->
            </div>
        </div>
    </div>
    
    <script src="js/theme.js"></script>
    <script src="js/utils.js"></script>
    <script src="js/sales-history.js"></script>
</body>
</html>
