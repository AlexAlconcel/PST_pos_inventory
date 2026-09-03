<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/dashboard.css">
</head>
<body class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header">
        <h1 class="sidebar-title">PST Express</h1>
        <span class="sidebar-subtitle">Pastil Sa Tabi - Silang</span>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item active">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Dashboard</span>
            </a>
            <a href="pos.php" class="nav-item">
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
                <h2>Dashboard</h2>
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
            <div class="dashboard-grid">
                <!-- Summary Cards -->
                <div class="card stat-card">
                    <div class="stat-icon total-products">📦</div>
                    <div class="stat-content">
                        <h3 class="stat-label">Total Products</h3>
                        <p class="stat-value" id="total-products">0</p>
                    </div>
                </div>
                
                <div class="card stat-card">
                    <div class="stat-icon sales-today">💰</div>
                    <div class="stat-content">
                        <h3 class="stat-label">Sales Today</h3>
                        <p class="stat-value" id="sales-today">₱0.00</p>
                    </div>
                </div>
                
                <div class="card stat-card">
                    <div class="stat-icon transactions">🧾</div>
                    <div class="stat-content">
                        <h3 class="stat-label">Transactions</h3>
                        <p class="stat-value" id="transactions-today">0</p>
                    </div>
                </div>
                
                <div class="card stat-card">
                    <div class="stat-icon low-stock">⚠️</div>
                    <div class="stat-content">
                        <h3 class="stat-label">Low Stock</h3>
                        <p class="stat-value" id="low-stock-count">0</p>
                    </div>
                </div>
                
                <!-- Low Stock Alerts -->
                <div class="card card-full">
                    <div class="card-header">
                        <h3>Low Stock Alerts</h3>
                    </div>
                    <div class="card-body">
                        <div id="low-stock-list" class="alert-list">
                            <p class="text-muted">Loading...</p>
                        </div>
                    </div>
                </div>
                
                <!-- Expiration Reminder (5 days before expiration) -->
                <!-- This section receives notifications from inventory.php for products expiring within 5 days -->
                <div class="card card-full almost-expired-alert">
                    <div class="card-header">
                        <h3>⏰ Expiration Reminder (5 days)</h3>
                        <span class="alert-count" id="almost-expired-count">0</span>
                    </div>
                    <div class="card-body">
                        <!-- This placeholder will be replaced by dashboard.js with actual expiration reminder data from inventory -->
                        <div id="almost-expired-list" class="alert-list">
                            <p class="text-muted">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="js/theme.js"></script>
    <script src="js/utils.js"></script>
    <script src="js/dashboard.js"></script>
</body>
</html>
