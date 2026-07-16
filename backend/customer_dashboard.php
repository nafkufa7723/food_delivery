<?php
session_start();
require_once __DIR__ . '/../backend/includes/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - FreshTable</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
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

        <div id="page-profile" class="page active">
            <div class="profile-layout">
                <div class="profile-sidebar">
                    <div class="profile-avatar" id="profile-avatar"></div>
                    <div class="profile-name" id="profile-name"></div>
                    <div class="profile-email" id="profile-email"></div>
                    <div class="profile-menu">
                        <div class="profile-menu-item active" onclick="showProfileTab('orders', this)">📦 Orders</div>
                        <div class="profile-menu-item" onclick="showProfileTab('details', this)">👤 Details</div>
                        <div class="profile-menu-item" onclick="showProfileTab('addresses', this)">🏠 Addresses</div>
                        <div class="profile-menu-item" onclick="showProfileTab('social', this)">🌐 Social</div>
                        <div class="profile-menu-item" onclick="showProfileTab('security', this)">🛡️ Security</div>
                    </div>
                </div>
                <div id="profile-content" class="profile-main-content"></div>
            </div>
        </div>
    </div>

    <div id="review-modal" class="modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.8); z-index:1000; align-items:center; justify-content:center; padding:20px;">
        <div class="auth-box" style="max-width:400px; position:relative;">
            <button onclick="closeReviewModal()" style="position:absolute; top:15px; right:15px; background:none; border:none; color:var(--muted); cursor:pointer;">✕</button>
            <h2 style="margin-bottom:10px;">Rate your experience</h2>
            <div class="rating-input" style="display:flex; gap:10px; justify-content:center; margin-bottom:20px; font-size:32px; cursor:pointer;">
                <span onclick="setRating(1)">⭐</span><span onclick="setRating(2)">⭐</span><span onclick="setRating(3)">⭐</span><span onclick="setRating(4)">⭐</span><span onclick="setRating(5)">⭐</span>
            </div>
            <textarea id="review-comment" class="form-input" placeholder="Any comments?" style="height:100px; margin-bottom:20px; resize:none;"></textarea>
            <button class="btn btn-accent" style="width:100%;" onclick="submitReview()">Submit Review</button>
        </div>
    </div>

    <div id="toasts" class="toast-container"></div>
    <script src="script.js"></script>
    <script>document.addEventListener('DOMContentLoaded', initCustomerDashboardPage);</script>
</body>
</html>