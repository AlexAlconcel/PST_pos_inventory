<?php
require_once 'config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Pastilan (PST)</title>
    <link rel="stylesheet" href="styles/main.css">
    <link rel="stylesheet" href="styles/dashboard.css">
    <link rel="stylesheet" href="styles/analytics.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="app-layout">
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
            <a href="sales-history.php" class="nav-item">
                <span class="nav-icon">📋</span>
                <span class="nav-label">Sales History</span>
            </a>
            <a href="inventory.php" class="nav-item">
                <span class="nav-icon">📈</span>
                <span class="nav-label">Inventory</span>
            </a>
            <a href="analytics.php" class="nav-item active">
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
                <h2>Sales Analytics</h2>
            </div>
            <div class="top-bar-right">
                <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
                    <span class="theme-toggle-icon" data-theme-icon>🌙</span>
                    <span class="theme-toggle-label" data-theme-label>Dark</span>
                </button>
                <span class="current-time" id="current-time"></span>
            </div>
        </header>
        
        <div class="analytics-container">
            <!-- Period Selector -->
            <div class="analytics-controls">
                <div class="period-selector">
                    <button class="period-btn active" data-period="daily">Daily</button>
                    <button class="period-btn" data-period="weekly">Weekly</button>
                    <button class="period-btn" data-period="monthly">Monthly</button>
                    <button class="period-btn" data-period="yearly">Yearly</button>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="summary-cards">
                <div class="summary-card">
                    <div class="card-icon">💰</div>
                    <div class="card-content">
                        <div class="card-label">Total Sales</div>
                        <div class="card-value" id="total-sales">₱0.00</div>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="card-icon">🛒</div>
                    <div class="card-content">
                        <div class="card-label">Total Transactions</div>
                        <div class="card-value" id="total-transactions">0</div>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="card-icon">📊</div>
                    <div class="card-content">
                        <div class="card-label">Average Sale</div>
                        <div class="card-value" id="avg-sale">₱0.00</div>
                    </div>
                </div>
                <div class="summary-card">
                    <div class="card-icon">📈</div>
                    <div class="card-content">
                        <div class="card-label">Peak Sales</div>
                        <div class="card-value" id="peak-sales">₱0.00</div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-grid">
                <!-- Sales Line Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Sales Trend</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="sales-chart"></canvas>
                    </div>
                </div>
                
                <!-- Transactions Bar Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Transaction Count</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="transactions-chart"></canvas>
                    </div>
                </div>
                
                <!-- Average Sale Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Average Sale Amount</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="avg-sale-chart"></canvas>
                    </div>
                </div>
                
                <!-- Sales Distribution Pie Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3>Sales Distribution</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="distribution-chart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script src="js/theme.js"></script>
    <script src="js/utils.js"></script>
    <script src="js/analytics.js"></script>
</body>
</html>

