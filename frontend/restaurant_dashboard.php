<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Restaurant Panel - FreshTable</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div id="app">
        <nav>
            <div class="nav-logo" onclick="location.href='index.php'">🍔 Fresh<span>Table</span></div>
            <div class="nav-actions">
                <a href="index.php" class="btn btn-ghost">Home</a>
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="../backend/admin_dashboard.php" style="background: #ff6b35; color: white; padding: 8px 15px; border-radius: 25px;">
                        <i class="fas fa-crown"></i> Admin Panel
                    </a>
                <?php endif; ?>
                <a href="../backend/login.php?logout=1" class="btn btn-outline">Logout</a>
            </div>
        </nav>
        <div id="page-restaurant" class="page active">
            <div class="admin-layout">
                <div class="admin-sidebar">
                    <div class="admin-sidebar-title">Kitchen Manager</div>
                    <div class="admin-nav-item active" onclick="showRestTab('live-orders', this)">🔥 Live Orders</div>
                    <div class="admin-nav-item" onclick="showRestTab('menu-edit', this)">📜 Edit Menu</div>
                    <div class="admin-nav-item" onclick="showRestTab('reports', this)">📈 Sales Report</div>
                </div>
                <div id="restaurant-content" class="admin-content"></div>
            </div>
        </div>
    </div>
    <div id="toasts" class="toast-container"></div>
    <script src="script.js"></script>
    <script>document.addEventListener('DOMContentLoaded', initRestaurantDashboardPage);</script>
</body>
</html>