<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver Dashboard - FreshTable</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div id="app">
        <nav>
            <div class="nav-logo" onclick="location.href='index.php'">🍔 Fresh<span>Table</span></div>
            <div class="nav-actions">
                <a href="index.php" class="btn btn-ghost">Home</a>
                <a href="../backend/login.php?logout=1" class="btn btn-outline">Logout</a>
            </div>
        </nav>
        <div id="page-driver" class="page active">
            <div class="admin-layout">
                <div class="admin-sidebar">
                    <div class="admin-sidebar-title">Delivery Agent</div>
                    <div class="admin-nav-item active" onclick="showDriverTab('tasks', this)">🛵 New Tasks</div>
                    <div class="admin-nav-item" onclick="showDriverTab('history', this)">📜 My History</div>
                    <div class="admin-nav-item" onclick="showDriverTab('earnings', this)">💰 Earnings</div>
                </div>
                <div id="driver-content" class="admin-content"></div>
            </div>
        </div>
    </div>
    <script src="script.js"></script>
    <script>document.addEventListener('DOMContentLoaded', initDriverDashboardPage);</script>
</body>
</html>