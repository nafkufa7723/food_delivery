<?php
session_start();
require_once 'includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if user is admin
if ($_SESSION['user_role'] !== 'admin') {
    echo "<div style='text-align: center; padding: 50px; font-family: Arial;'>
            <h1>Access Denied</h1>
            <p>You don't have permission to access this page.</p>
            <a href='../frontend/index.php' style='color: #ff6b35;'>Go to Homepage</a>
          </div>";
    exit;
}

// Handle AJAX request for checking new orders
if (isset($_GET['check_new_orders'])) {
    header('Content-Type: application/json');
    
    $lastCheck = $_SESSION['last_order_check'] ?? date('Y-m-d H:i:s', strtotime('-5 minutes'));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as new_count, GROUP_CONCAT(DISTINCT order_number) as new_orders FROM orders WHERE created_at > ? AND status IN ('pending', 'preparing')");
    $stmt->execute([$lastCheck]);
    $result = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT order_number, customer_name, total_price, created_at FROM orders WHERE created_at > ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$lastCheck]);
    $recentOrders = $stmt->fetchAll();
    
    $_SESSION['last_order_check'] = date('Y-m-d H:i:s');
    
    echo json_encode([
        'new_count' => $result['new_count'] ?? 0,
        'new_orders' => $result['new_orders'] ?? '',
        'recent_orders' => $recentOrders
    ]);
    exit;
}

// Mark notification as read
if (isset($_POST['mark_read'])) {
    header('Content-Type: application/json');
    $_SESSION['last_order_check'] = date('Y-m-d H:i:s');
    echo json_encode(['success' => true]);
    exit;
}

// Handle POST requests for CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    // ============ RESTAURANT CRUD ============
    if ($_POST['action'] === 'add_restaurant') {
        $name = $_POST['name'] ?? '';
        $cuisine = $_POST['cuisine'] ?? '';
        $description = $_POST['description'] ?? '';
        $delivery_time = $_POST['delivery_time'] ?? '30 min';
        $rating = $_POST['rating'] ?? 4.5;
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        
        $stmt = $pdo->prepare("INSERT INTO restaurants (name, slug, cuisine, description, delivery_time, rating) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$name, $slug, $cuisine, $description, $delivery_time, $rating]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Restaurant added successfully' : 'Failed to add restaurant']);
        exit;
    }
    
    if ($_POST['action'] === 'edit_restaurant') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $cuisine = $_POST['cuisine'] ?? '';
        $description = $_POST['description'] ?? '';
        $delivery_time = $_POST['delivery_time'] ?? '30 min';
        $rating = $_POST['rating'] ?? 4.5;
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        
        $stmt = $pdo->prepare("UPDATE restaurants SET name = ?, slug = ?, cuisine = ?, description = ?, delivery_time = ?, rating = ? WHERE id = ?");
        $result = $stmt->execute([$name, $slug, $cuisine, $description, $delivery_time, $rating, $id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Restaurant updated successfully' : 'Failed to update restaurant']);
        exit;
    }
    
    if ($_POST['action'] === 'delete_restaurant') {
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM restaurants WHERE id = ?");
        $result = $stmt->execute([$id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Restaurant deleted successfully' : 'Failed to delete restaurant']);
        exit;
    }
    
    // ============ DRIVER CRUD ============
    if ($_POST['action'] === 'add_driver') {
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $status = $_POST['status'] ?? 'Available';
        
        $stmt = $pdo->prepare("INSERT INTO delivery_drivers (name, phone, status) VALUES (?, ?, ?)");
        $result = $stmt->execute([$name, $phone, $status]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Driver added successfully' : 'Failed to add driver']);
        exit;
    }
    
    if ($_POST['action'] === 'edit_driver') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $status = $_POST['status'] ?? 'Available';
        
        $stmt = $pdo->prepare("UPDATE delivery_drivers SET name = ?, phone = ?, status = ? WHERE id = ?");
        $result = $stmt->execute([$name, $phone, $status, $id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Driver updated successfully' : 'Failed to update driver']);
        exit;
    }
    
    if ($_POST['action'] === 'delete_driver') {
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM delivery_drivers WHERE id = ?");
        $result = $stmt->execute([$id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Driver deleted successfully' : 'Failed to delete driver']);
        exit;
    }
    
    // ============ MENU ITEM CRUD ============
    if ($_POST['action'] === 'add_menu_item') {
        $restaurant_id = $_POST['restaurant_id'] ?? 1;
        $category = $_POST['category'] ?? '';
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $emoji = $_POST['emoji'] ?? '🍔';
        
        $stmt = $pdo->prepare("INSERT INTO menu_items (restaurant_id, category, name, description, price, emoji) VALUES (?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$restaurant_id, $category, $name, $description, $price, $emoji]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Menu item added successfully' : 'Failed to add menu item', 'id' => $pdo->lastInsertId()]);
        exit;
    }
    
    if ($_POST['action'] === 'edit_menu_item') {
        $id = $_POST['id'] ?? 0;
        $restaurant_id = $_POST['restaurant_id'] ?? 1;
        $category = $_POST['category'] ?? '';
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $emoji = $_POST['emoji'] ?? '🍔';
        
        $stmt = $pdo->prepare("UPDATE menu_items SET restaurant_id = ?, category = ?, name = ?, description = ?, price = ?, emoji = ? WHERE id = ?");
        $result = $stmt->execute([$restaurant_id, $category, $name, $description, $price, $emoji, $id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Menu item updated successfully' : 'Failed to update menu item']);
        exit;
    }
    
    if ($_POST['action'] === 'delete_menu_item') {
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
        $result = $stmt->execute([$id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Menu item deleted successfully' : 'Failed to delete menu item']);
        exit;
    }
    
    // ============ USER CRUD ============
    if ($_POST['action'] === 'edit_user') {
        $id = $_POST['id'] ?? 0;
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? 'customer';
        
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
        $result = $stmt->execute([$name, $email, $role, $id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'User updated successfully' : 'Failed to update user']);
        exit;
    }
    
    if ($_POST['action'] === 'delete_user') {
        $id = $_POST['id'] ?? 0;
        if ($id == $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete your own account']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $result = $stmt->execute([$id]);
        echo json_encode(['success' => $result, 'message' => $result ? 'User deleted successfully' : 'Failed to delete user']);
        exit;
    }
}

// Fetch dashboard statistics
$stats = [];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
$stats['total_orders'] = $stmt->fetch()['total'];
$stmt = $pdo->query("SELECT SUM(total_price) as total FROM orders WHERE status != 'cancelled'");
$stats['total_revenue'] = $stmt->fetch()['total'] ?? 0;
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $stmt->fetch()['total'];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM restaurants");
$stats['total_restaurants'] = $stmt->fetch()['total'];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM delivery_drivers");
$stats['total_drivers'] = $stmt->fetch()['total'];
$stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE status IN ('pending', 'preparing')");
$stats['pending_orders'] = $stmt->fetch()['total'];
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$stats['today_orders'] = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FreshTable</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; overflow-x: hidden; }
        .admin-wrapper { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; z-index: 100; }
        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); }
        .sidebar::-webkit-scrollbar-thumb { background: #ff6b35; border-radius: 5px; }
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; background: linear-gradient(135deg, #0a090971 0%, #650c65 100%);}
        .sidebar-header .logo { font-size: 24px; font-weight: 800; display: flex; align-items: center; gap: 10px; }
        .sidebar-header .logo i { color: #ff6b35; font-size: 28px; }
        .sidebar-header .logo span { color: #ff6b35; }
        .sidebar-header .admin-badge { font-size: 12px; color: #888; margin-top: 8px; display: block; }
        .nav-item { padding: 14px 20px; margin: 5px 15px; border-radius: 12px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 12px; font-weight: 500; color: rgba(255,255,255,0.7);background: linear-gradient(135deg, #0a090971 0%, #650c65 100%); }
        .nav-item i { width: 24px; font-size: 18px; }
        .nav-item:hover { background: rgba(255,107,53,0.2); color: #ff6b35; }
        .nav-item.active { background: #ff6b35; color: white; box-shadow: 0 5px 15px rgba(255,107,53,0.3); }
        .main-content { flex: 1; margin-left: 280px; padding: 20px 30px; }
        .top-bar { background: white; border-radius: 16px; padding: 15px 25px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .page-title h1 { font-size: 24px; font-weight: 700; color: #333; }
        .page-title p { font-size: 14px; color: #888; margin-top: 5px; }
        .admin-info { display: flex; align-items: center; gap: 15px; }
        .admin-avatar { width: 45px; height: 45px; background: linear-gradient(135deg, #ff6b35, #ff8c5a); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; }
        
        /* Notification Bell Styles */
        .notification-area { position: relative; margin-right: 15px; }
        .notification-bell { cursor: pointer; font-size: 22px; color: #666; transition: all 0.3s; position: relative; }
        .notification-bell:hover { color: #ff6b35; }
        .notification-badge { position: absolute; top: -8px; right: -8px; background: #ef4444; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .notification-dropdown { position: absolute; top: 40px; right: 0; width: 350px; background: white; border-radius: 16px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); display: none; z-index: 1000; max-height: 400px; overflow-y: auto; }
        .notification-dropdown.show { display: block; animation: slideDown 0.3s ease; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .notification-header { padding: 15px; border-bottom: 1px solid #eee; font-weight: 700; display: flex; justify-content: space-between; }
        .notification-item { padding: 12px 15px; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: all 0.3s; display: flex; gap: 12px; align-items: center; }
        .notification-item:hover { background: #fef3c7; }
        .notification-item.unread { background: #fff5f0; }
        .notification-icon { width: 40px; height: 40px; background: #ff6b35; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; }
        .notification-content { flex: 1; }
        .notification-title { font-weight: 600; font-size: 14px; margin-bottom: 4px; }
        .notification-time { font-size: 11px; color: #888; }
        .mark-all-read { color: #ff6b35; cursor: pointer; font-size: 12px; }
        
        /* Toast Notification */
        .toast-notification { position: fixed; top: 80px; right: 20px; background: white; border-radius: 12px; padding: 15px 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); z-index: 1100; animation: slideInRight 0.3s ease; display: flex; align-items: center; gap: 12px; min-width: 300px; border-left: 4px solid #ff6b35; }
        @keyframes slideInRight { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .toast-notification i { font-size: 24px; color: #ff6b35; }
        .toast-notification .toast-content { flex: 1; }
        .toast-notification .toast-title { font-weight: 600; margin-bottom: 4px; }
        .toast-notification .toast-text { font-size: 12px; color: #666; }
        .toast-notification .toast-close { cursor: pointer; color: #999; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 20px; padding: 20px; transition: all 0.3s; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .stat-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .stat-header i { font-size: 35px; opacity: 0.3; }
        .stat-value { font-size: 32px; font-weight: 800; color: #333; margin-bottom: 5px; }
        .stat-label { color: #888; font-size: 14px; }
        .charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .chart-card { background: white; border-radius: 20px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .chart-card h3 { margin-bottom: 20px; font-size: 18px; font-weight: 600; color: #333; }
        canvas { max-height: 300px; }
        .recent-orders { background: white; border-radius: 20px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .section-header h3 { font-size: 18px; font-weight: 600; color: #333; }
        .view-all { color: #ff6b35; text-decoration: none; font-size: 14px; font-weight: 500; cursor: pointer; }
        .orders-table { width: 100%; border-collapse: collapse; }
        .orders-table th { text-align: left; padding: 12px; border-bottom: 1px solid #eee; color: #888; font-weight: 600; font-size: 13px; }
        .orders-table td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-preparing { background: #dbeafe; color: #2563eb; }
        .status-out_for_delivery { background: #fed7aa; color: #ea580c; }
        .status-delivered { background: #d1fae5; color: #059669; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; border-radius: 20px; max-width: 500px; width: 90%; max-height: 85vh; overflow-y: auto; animation: modalSlideIn 0.3s ease; }
        @keyframes modalSlideIn { from { transform: translateY(-50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-header { background: linear-gradient(135deg, #ff6b35, #ff8c5a); color: white; padding: 20px; border-radius: 20px 20px 0 0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { font-size: 20px; margin: 0; }
        .close-modal { background: none; border: none; color: white; font-size: 28px; cursor: pointer; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.3s; }
        .close-modal:hover { background: rgba(255,255,255,0.2); }
        .modal-body { padding: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; color: #333; margin-bottom: 8px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 10px; font-size: 14px; font-family: inherit; }
        .btn-submit { width: 100%; padding: 12px; background: #ff6b35; color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-submit:hover { background: #e55a2b; transform: translateY(-2px); }
        .btn-delete { background: #dc2626; margin-top: 10px; }
        .btn-delete:hover { background: #b91c1c; }
        .detail-row { display: flex; padding: 12px 0; border-bottom: 1px solid #eee; }
        .detail-label { width: 130px; font-weight: 600; color: #666; }
        .detail-value { flex: 1; color: #333; }
        .order-items-list { background: #f8f9fa; border-radius: 12px; padding: 15px; margin-top: 10px; }
        .order-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
        .order-item:last-child { border-bottom: none; }
        .quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 30px; }
        .action-btn { background: white; border: 1px solid #e5e7eb; border-radius: 12px; padding: 15px; display: flex; align-items: center; gap: 12px; cursor: pointer; transition: all 0.3s; text-decoration: none; color: #333; }
        .action-btn:hover { border-color: #ff6b35; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255,107,53,0.1); }
        .action-btn i { font-size: 24px; color: #ff6b35; }
        .action-btn span { font-weight: 600; }
        .action-btn small { font-size: 12px; color: #888; display: block; }
        .toast { position: fixed; bottom: 20px; right: 20px; background: white; padding: 12px 20px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); z-index: 9999; animation: slideIn 0.3s ease; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .edit-btn, .delete-btn { padding: 5px 10px; margin: 0 3px; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; }
        .edit-btn { background: #3b82f6; color: white; }
        .delete-btn { background: #ef4444; color: white; }
        
        /* Notification Actions */
        .notification-actions { display: flex; align-items: center; gap: 5px; }
        .notification-delete { background: none; border: none; color: #999; cursor: pointer; padding: 5px; border-radius: 50%; width: 25px; height: 25px; display: flex; align-items: center; justify-content: center; transition: all 0.3s; }
        .notification-delete:hover { background: #fee2e2; color: #dc2626; }
        
        /* Bell Ring Animation */
        @keyframes bellRing { 0% { transform: rotate(0deg); } 25% { transform: rotate(15deg); } 50% { transform: rotate(-15deg); } 75% { transform: rotate(5deg); } 100% { transform: rotate(0deg); } }
        .bell-ring { animation: bellRing 0.5s ease-in-out; color: #ff6b35 !important; }
        
        /* Clear All Button */
        .clear-all-btn { background: none; border: none; color: #dc2626; cursor: pointer; font-size: 12px; padding: 0 5px; }
        .clear-all-btn:hover { text-decoration: underline; }
        
        /* Mark as read button */
        .mark-read-btn { background: none; border: none; color: #22c55e; cursor: pointer; font-size: 12px; padding: 0 5px; }
        .mark-read-btn:hover { text-decoration: underline; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .charts-row { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo"><i class="fas fa-utensils"></i> Fresh<span>Table</span></div>
            <span class="admin-badge"><i class="fas fa-shield-alt"></i> Admin Portal</span>
        </div>
        <div class="nav-item active" onclick="showSection('dashboard')"><i class="fas fa-chart-line"></i> Dashboard</div>
        <div class="nav-item" onclick="showSection('orders')"><i class="fas fa-shopping-cart"></i> Orders</div>
        <div class="nav-item" onclick="showSection('restaurants')"><i class="fas fa-store"></i> Restaurants</div>
        <div class="nav-item" onclick="showSection('menu')"><i class="fas fa-utensils"></i> Menu Items</div>
        <div class="nav-item" onclick="showSection('drivers')"><i class="fas fa-truck"></i> Drivers</div>
        <div class="nav-item" onclick="showSection('users')"><i class="fas fa-users"></i> Users</div>
        <div class="nav-item" onclick="showSection('reports')"><i class="fas fa-file-alt"></i> Reports</div>
        <div class="nav-item" onclick="showSection('payments')"><i class="fas fa-credit-card"></i> Payments</div>
        <div style="margin-top: auto; padding: 20px;">
            <div class="nav-item" onclick="location.href='../frontend/index.php'"><i class="fas fa-home"></i> Back to Site</div>
            <div class="nav-item" onclick="location.href='login.php?logout=1'"><i class="fas fa-sign-out-alt"></i> Logout</div>
        </div>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>!</h1>
                <p>Here's what's happening with your business today</p>
            </div>
            <div style="display: flex; align-items: center;">
                <div class="notification-area">
                    <div class="notification-bell" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge" id="notificationBadge" style="display: none;">0</span>
                    </div>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <span>🔔 Notifications</span>
                            <div>
                                <button class="mark-read-btn" onclick="markAllAsRead()">Mark all read</button>
                                <button class="clear-all-btn" onclick="clearAllNotifications()">Clear all</button>
                            </div>
                        </div>
                        <div id="notificationList">
                            <div style="padding: 20px; text-align: center; color: #888;">Loading...</div>
                        </div>
                    </div>
                </div>
                <div class="admin-info">
                    <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?></div>
                    <div><strong><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin User'); ?></strong><p style="font-size: 12px; color: #888;">Super Administrator</p></div>
                </div>
            </div>
        </div>

        <div id="dashboard-section">
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-header"><div class="stat-value"><?php echo number_format($stats['total_revenue']); ?> ETB</div><i class="fas fa-dollar-sign"></i></div><div class="stat-label">Total Revenue</div></div>
                <div class="stat-card"><div class="stat-header"><div class="stat-value"><?php echo $stats['total_orders']; ?></div><i class="fas fa-shopping-cart"></i></div><div class="stat-label">Total Orders</div></div>
                <div class="stat-card"><div class="stat-header"><div class="stat-value"><?php echo $stats['total_users']; ?></div><i class="fas fa-users"></i></div><div class="stat-label">Total Users</div></div>
                <div class="stat-card"><div class="stat-header"><div class="stat-value"><?php echo $stats['today_orders']; ?></div><i class="fas fa-calendar-day"></i></div><div class="stat-label">Today's Orders</div></div>
            </div>
            <div class="charts-row">
                <div class="chart-card"><h3><i class="fas fa-chart-line"></i> Revenue Overview</h3><canvas id="revenueChart"></canvas></div>
                <div class="chart-card"><h3><i class="fas fa-chart-pie"></i> Order Status Distribution</h3><canvas id="statusChart"></canvas></div>
            </div>
            <div class="recent-orders">
                <div class="section-header"><h3><i class="fas fa-clock"></i> Recent Orders</h3><a href="#" class="view-all" onclick="showSection('orders'); return false;">View All →</a></div>
                <div style="overflow-x: auto;"><table class="orders-table" id="recentOrdersTable"><thead><tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead><tbody><tr><td colspan="6" style="text-align: center;">Loading orders...</td></tr></tbody></table></div>
            </div>
            <div class="quick-actions">
                <div class="action-btn" onclick="openAddRestaurantModal()"><i class="fas fa-plus-circle"></i><div><span>Add Restaurant</span><small>Add new restaurant to platform</small></div></div>
                <div class="action-btn" onclick="openAddDriverModal()"><i class="fas fa-user-plus"></i><div><span>Add Driver</span><small>Register new delivery driver</small></div></div>
                <div class="action-btn" onclick="openAddMenuItemModal()"><i class="fas fa-hamburger"></i><div><span>Add Menu Item</span><small>Add new dish to restaurant</small></div></div>
                <div class="action-btn" onclick="generateReport()"><i class="fas fa-download"></i><div><span>Generate Report</span><small>Download sales report</small></div></div>
            </div>
        </div>

        <div id="orders-section" style="display: none;">
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-value" id="pendingCount"><?php echo $stats['pending_orders']; ?></div><div class="stat-label">Pending Orders</div></div>
                <div class="stat-card"><div class="stat-value" id="todayCount"><?php echo $stats['today_orders']; ?></div><div class="stat-label">Today's Orders</div></div>
                <div class="stat-card"><div class="stat-value" id="totalCount"><?php echo $stats['total_orders']; ?></div><div class="stat-label">Total Orders</div></div>
            </div>
            <div class="recent-orders">
                <div class="section-header"><h3><i class="fas fa-shopping-cart"></i> All Orders</h3><button class="action-btn" onclick="refreshOrders()" style="padding: 8px 15px;"><i class="fas fa-sync-alt"></i> Refresh</button></div>
                <div style="overflow-x: auto;"><table class="orders-table" id="allOrdersTable"><thead><tr><th>Order ID</th><th>Customer</th><th>Items</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead><tbody id="ordersTableBody"><tr><td colspan="7" style="text-align: center;"><i class="fas fa-spinner fa-spin"></i> Loading orders...</td></tr></tbody></table></div>
            </div>
        </div>

        <div id="restaurants-section" style="display: none;">
            <div class="top-bar" style="margin-bottom: 20px;"><h2>Restaurant Management</h2><button class="action-btn" onclick="openAddRestaurantModal()" style="border: none; background: #ff6b35; color: white;"><i class="fas fa-plus"></i> Add Restaurant</button></div>
            <div class="recent-orders"><div style="overflow-x: auto;"><table class="orders-table" id="restaurantsTable"><thead><tr><th>ID</th><th>Name</th><th>Cuisine</th><th>Rating</th><th>Delivery Time</th><th>Actions</th></tr></thead><tbody><tr><td colspan="6">Loading restaurants...</td></tr></tbody></table></div></div>
        </div>

        <div id="menu-section" style="display: none;">
            <div class="top-bar" style="margin-bottom: 20px;"><h2>Menu Management</h2><button class="action-btn" onclick="openAddMenuItemModal()" style="border: none; background: #ff6b35; color: white;"><i class="fas fa-plus"></i> Add Menu Item</button></div>
            <div class="recent-orders"><div style="overflow-x: auto;"><table class="orders-table" id="menuTable"><thead><tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Restaurant</th><th>Actions</th></tr></thead><tbody><td><td colspan="6">Loading menu items...</td></tr></tbody></table></div></div>
        </div>

        <div id="drivers-section" style="display: none;">
            <div class="top-bar" style="margin-bottom: 20px;"><h2>Driver Management</h2><button class="action-btn" onclick="openAddDriverModal()" style="border: none; background: #ff6b35; color: white;"><i class="fas fa-plus"></i> Add Driver</button></div>
            <div class="recent-orders"><div style="overflow-x: auto;"><table class="orders-table" id="driversTable"><thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Status</th><th>Deliveries</th><th>Rating</th><th>Actions</th></tr></thead><tbody><tr><td colspan="7">Loading drivers...</td></tr></tbody></table></div></div>
        </div>

        <div id="users-section" style="display: none;">
            <div class="recent-orders"><h3 style="margin-bottom: 20px;">System Users</h3><div style="overflow-x: auto;"><table class="orders-table" id="usersTable"><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead><tbody><tr><td colspan="6">Loading users...</td></tr></tbody></table></div></div>
        </div>

        <div id="reports-section" style="display: none;">
            <div class="recent-orders">
                <h3 style="margin-bottom: 20px;"><i class="fas fa-chart-bar"></i> Generate Sales Report</h3>
                <div class="stats-grid" style="margin-bottom: 20px;">
                    <div class="stat-card"><div class="stat-value" id="reportTotalOrders"><?php echo $stats['total_orders']; ?></div><div class="stat-label">Total Orders</div></div>
                    <div class="stat-card"><div class="stat-value" id="reportTotalRevenue"><?php echo number_format($stats['total_revenue']); ?> ETB</div><div class="stat-label">Total Revenue</div></div>
                    <div class="stat-card"><div class="stat-value" id="reportAvgOrder"><?php echo $stats['total_orders'] > 0 ? round($stats['total_revenue'] / $stats['total_orders'], 2) : 0; ?> ETB</div><div class="stat-label">Avg Order Value</div></div>
                </div>
                <div class="form-group"><label>Select Date Range</label>
                    <select id="reportRange" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid #ddd;">
                        <option value="today">Today</option><option value="week">This Week</option><option value="month">This Month</option><option value="year">This Year</option><option value="all">All Time</option>
                    </select>
                </div>
                <button class="btn-submit" onclick="downloadReport()"><i class="fas fa-download"></i> Download Report (CSV)</button>
            </div>
        </div>

        <!-- Payments Section -->
        <div id="payments-section" style="display: none;">
            <div class="stats-grid">
                <div class="stat-card"><div class="stat-value" id="pendingPaymentsCount">0</div><div class="stat-label">Pending Verification</div></div>
                <div class="stat-card"><div class="stat-value" id="approvedPaymentsCount">0</div><div class="stat-label">Approved Payments</div></div>
                <div class="stat-card"><div class="stat-value" id="rejectedPaymentsCount">0</div><div class="stat-label">Rejected Payments</div></div>
            </div>
            <div class="recent-orders">
                <div class="section-header">
                    <h3><i class="fas fa-credit-card"></i> Payment Verification Requests</h3>
                    <button class="action-btn" onclick="loadPaymentProofs()" style="padding: 8px 15px;"><i class="fas fa-sync-alt"></i> Refresh</button>
                </div>
                <div style="overflow-x: auto;">
                    <table class="orders-table" id="paymentsTable">
                        <thead><tr><th>Order #</th><th>Customer</th><th>Amount</th><th>Payment Method</th><th>Transaction ID</th><th>Proof</th><th>Status</th><th>Submitted</th><th>Actions</th></tr></thead>
                        <tbody id="paymentsTableBody"><tr><td colspan="9" style="text-align: center;">Loading payment requests...</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div id="addRestaurantModal" class="modal" onclick="if(event.target === this) closeModal('addRestaurantModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-store"></i> Add New Restaurant</h2><button class="close-modal" onclick="closeModal('addRestaurantModal')">&times;</button></div><div class="modal-body"><form id="addRestaurantForm"><div class="form-group"><label>Restaurant Name</label><input type="text" id="restaurantName" required placeholder="e.g., Pizza Palace"></div><div class="form-group"><label>Cuisine Type</label><input type="text" id="restaurantCuisine" required placeholder="e.g., Italian, Ethiopian"></div><div class="form-group"><label>Description</label><textarea id="restaurantDesc" rows="3" placeholder="Describe the restaurant..."></textarea></div><div class="form-group"><label>Delivery Time</label><input type="text" id="restaurantDelivery" value="30-40 min"></div><div class="form-group"><label>Rating</label><input type="number" id="restaurantRating" step="0.1" value="4.5" min="0" max="5"></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add Restaurant</button></form></div></div></div>

<div id="editRestaurantModal" class="modal" onclick="if(event.target === this) closeModal('editRestaurantModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-edit"></i> Edit Restaurant</h2><button class="close-modal" onclick="closeModal('editRestaurantModal')">&times;</button></div><div class="modal-body"><form id="editRestaurantForm"><input type="hidden" id="editRestaurantId"><div class="form-group"><label>Restaurant Name</label><input type="text" id="editRestaurantName" required></div><div class="form-group"><label>Cuisine Type</label><input type="text" id="editRestaurantCuisine" required></div><div class="form-group"><label>Description</label><textarea id="editRestaurantDesc" rows="3"></textarea></div><div class="form-group"><label>Delivery Time</label><input type="text" id="editRestaurantDelivery"></div><div class="form-group"><label>Rating</label><input type="number" id="editRestaurantRating" step="0.1" min="0" max="5"></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Restaurant</button><button type="button" class="btn-submit btn-delete" onclick="deleteRestaurant()"><i class="fas fa-trash"></i> Delete Restaurant</button></form></div></div></div>

<div id="addDriverModal" class="modal" onclick="if(event.target === this) closeModal('addDriverModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-truck"></i> Add New Driver</h2><button class="close-modal" onclick="closeModal('addDriverModal')">&times;</button></div><div class="modal-body"><form id="addDriverForm"><div class="form-group"><label>Full Name</label><input type="text" id="driverName" required placeholder="e.g., Abraham Tesfaye"></div><div class="form-group"><label>Phone Number</label><input type="tel" id="driverPhone" required placeholder="e.g., +251 911 234 567"></div><div class="form-group"><label>Status</label><select id="driverStatus"><option value="Available">Available</option><option value="On Delivery">On Delivery</option><option value="Offline">Offline</option></select></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add Driver</button></form></div></div></div>

<div id="editDriverModal" class="modal" onclick="if(event.target === this) closeModal('editDriverModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-edit"></i> Edit Driver</h2><button class="close-modal" onclick="closeModal('editDriverModal')">&times;</button></div><div class="modal-body"><form id="editDriverForm"><input type="hidden" id="editDriverId"><div class="form-group"><label>Full Name</label><input type="text" id="editDriverName" required></div><div class="form-group"><label>Phone Number</label><input type="tel" id="editDriverPhone" required></div><div class="form-group"><label>Status</label><select id="editDriverStatus"><option value="Available">Available</option><option value="On Delivery">On Delivery</option><option value="Offline">Offline</option></select></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Driver</button><button type="button" class="btn-submit btn-delete" onclick="deleteDriver()"><i class="fas fa-trash"></i> Delete Driver</button></form></div></div></div>

<div id="addMenuItemModal" class="modal" onclick="if(event.target === this) closeModal('addMenuItemModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-utensils"></i> Add Menu Item</h2><button class="close-modal" onclick="closeModal('addMenuItemModal')">&times;</button></div><div class="modal-body"><form id="addMenuItemForm"><div class="form-group"><label>Restaurant</label><select id="menuRestaurantId" required></select></div><div class="form-group"><label>Category</label><input type="text" id="menuCategory" required placeholder="e.g., Pizza, Burger"></div><div class="form-group"><label>Item Name</label><input type="text" id="menuName" required placeholder="e.g., Margherita Pizza"></div><div class="form-group"><label>Description</label><textarea id="menuDesc" rows="2" placeholder="Describe the dish..."></textarea></div><div class="form-group"><label>Price (ETB)</label><input type="number" id="menuPrice" required step="0.01"></div><div class="form-group"><label>Emoji</label><input type="text" id="menuEmoji" value="🍔"></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Add Menu Item</button></form></div></div></div>

<div id="editMenuItemModal" class="modal" onclick="if(event.target === this) closeModal('editMenuItemModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-edit"></i> Edit Menu Item</h2><button class="close-modal" onclick="closeModal('editMenuItemModal')">&times;</button></div><div class="modal-body"><form id="editMenuItemForm"><input type="hidden" id="editMenuItemId"><div class="form-group"><label>Restaurant</label><select id="editMenuRestaurantId" required></select></div><div class="form-group"><label>Category</label><input type="text" id="editMenuCategory" required></div><div class="form-group"><label>Item Name</label><input type="text" id="editMenuName" required></div><div class="form-group"><label>Description</label><textarea id="editMenuDesc" rows="2"></textarea></div><div class="form-group"><label>Price (ETB)</label><input type="number" id="editMenuPrice" required step="0.01"></div><div class="form-group"><label>Emoji</label><input type="text" id="editMenuEmoji"></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Menu Item</button><button type="button" class="btn-submit btn-delete" onclick="deleteMenuItem()"><i class="fas fa-trash"></i> Delete Menu Item</button></form></div></div></div>

<div id="editUserModal" class="modal" onclick="if(event.target === this) closeModal('editUserModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-edit"></i> Edit User</h2><button class="close-modal" onclick="closeModal('editUserModal')">&times;</button></div><div class="modal-body"><form id="editUserForm"><input type="hidden" id="editUserId"><div class="form-group"><label>Full Name</label><input type="text" id="editUserName" required></div><div class="form-group"><label>Email</label><input type="email" id="editUserEmail" required></div><div class="form-group"><label>Role</label><select id="editUserRole"><option value="customer">Customer</option><option value="restaurant_owner">Restaurant Owner</option><option value="driver">Driver</option><option value="admin">Admin</option><option value="chef">Chef</option></select></div><button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update User</button><button type="button" class="btn-submit btn-delete" onclick="deleteUser()"><i class="fas fa-trash"></i> Delete User</button></form></div></div></div>

<div id="orderModal" class="modal" onclick="if(event.target === this) closeModal('orderModal')"><div class="modal-content"><div class="modal-header"><h2><i class="fas fa-receipt"></i> Order Details</h2><button class="close-modal" onclick="closeModal('orderModal')">&times;</button></div><div class="modal-body" id="orderModalBody">Loading...</div></div></div>

<div id="paymentModal" class="modal" onclick="if(event.target === this) closeModal('paymentModal')"><div class="modal-content" style="max-width: 700px;"><div class="modal-header"><h2><i class="fas fa-credit-card"></i> Payment Details</h2><button class="close-modal" onclick="closeModal('paymentModal')">&times;</button></div><div class="modal-body" id="paymentModalBody">Loading...</div></div></div>

<script>
    let revenueChart, statusChart;
    let notificationCheckInterval;
    let unreadNotifications = [];
    let allNotifications = [];
    let audio = new Audio('https://www.soundjay.com/misc/sounds/bell-ringing-05.mp3');

    // ============ NOTIFICATION SYSTEM ============
    function loadNotificationsFromStorage() {
        const saved = localStorage.getItem('admin_notifications');
        if (saved) {
            const parsed = JSON.parse(saved);
            allNotifications = parsed.all || [];
            unreadNotifications = parsed.unread || [];
            updateNotificationBadge();
            renderNotificationList();
        }
    }

    function saveNotificationsToStorage() {
        localStorage.setItem('admin_notifications', JSON.stringify({ all: allNotifications, unread: unreadNotifications }));
    }

    function addNotification(order) {
        const notification = {
            id: order.order_number,
            title: `New Order #${order.order_number}`,
            message: `${order.customer_name} - ${parseFloat(order.total_price).toFixed(2)} ETB`,
            time: new Date().toISOString(),
            read: false,
            order: order
        };
        if (!allNotifications.find(n => n.id === notification.id)) {
            allNotifications.unshift(notification);
            unreadNotifications.unshift(notification);
            saveNotificationsToStorage();
            updateNotificationBadge();
            renderNotificationList();
            playNotificationSound();
            showToastNotification(`New order #${order.order_number} received!`, order);
            return true;
        }
        return false;
    }

    function markAsRead(notificationId) {
        const notification = allNotifications.find(n => n.id === notificationId);
        if (notification && !notification.read) {
            notification.read = true;
            unreadNotifications = unreadNotifications.filter(n => n.id !== notificationId);
            saveNotificationsToStorage();
            updateNotificationBadge();
            renderNotificationList();
            showToast('Notification marked as read', 'success');
        }
    }

    function markAllAsRead() {
        allNotifications.forEach(n => n.read = true);
        unreadNotifications = [];
        saveNotificationsToStorage();
        updateNotificationBadge();
        renderNotificationList();
        showToast('All notifications marked as read', 'success');
        document.getElementById('notificationDropdown').classList.remove('show');
    }

    function deleteNotification(notificationId, event) {
        if (event) event.stopPropagation();
        allNotifications = allNotifications.filter(n => n.id !== notificationId);
        unreadNotifications = unreadNotifications.filter(n => n.id !== notificationId);
        saveNotificationsToStorage();
        updateNotificationBadge();
        renderNotificationList();
        showToast('Notification removed', 'success');
    }

    function clearAllNotifications() {
        if (confirm('Are you sure you want to clear all notifications?')) {
            allNotifications = [];
            unreadNotifications = [];
            saveNotificationsToStorage();
            updateNotificationBadge();
            renderNotificationList();
            showToast('All notifications cleared', 'success');
            document.getElementById('notificationDropdown').classList.remove('show');
        }
    }

    function updateNotificationBadge() {
        const badge = document.getElementById('notificationBadge');
        const count = unreadNotifications.length;
        if (count > 0) {
            badge.textContent = count > 9 ? '9+' : count;
            badge.style.display = 'flex';
            const bell = document.querySelector('.notification-bell');
            bell.classList.add('bell-ring');
            setTimeout(() => bell.classList.remove('bell-ring'), 1000);
        } else {
            badge.style.display = 'none';
        }
    }

    function renderNotificationList() {
        const listContainer = document.getElementById('notificationList');
        if (allNotifications.length === 0) {
            listContainer.innerHTML = `<div style="padding: 40px 20px; text-align: center; color: #888;"><i class="fas fa-bell-slash" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>No notifications yet</div>`;
            return;
        }
        listContainer.innerHTML = allNotifications.map(notification => `
            <div class="notification-item ${!notification.read ? 'unread' : ''}" onclick="viewOrderAndMarkRead('${notification.id}')">
                <div class="notification-icon"><i class="fas ${!notification.read ? 'fa-shopping-bag' : 'fa-receipt'}"></i></div>
                <div class="notification-content"><div class="notification-title">${notification.title}</div><div>${notification.message}</div><div class="notification-time">${formatNotificationTime(notification.time)}</div></div>
                <div class="notification-actions"><button class="notification-delete" onclick="deleteNotification('${notification.id}', event)" title="Delete"><i class="fas fa-times"></i></button></div>
            </div>
        `).join('');
    }

    function formatNotificationTime(isoTime) {
        const date = new Date(isoTime);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;
        if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
        return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
    }

    async function viewOrderAndMarkRead(orderId) {
        markAsRead(orderId);
        await viewOrderDetails(orderId);
    }

    async function checkNewOrders() {
        try {
            const response = await fetch(window.location.href + '?check_new_orders=1');
            const data = await response.json();
            if (data.recent_orders && data.recent_orders.length > 0) {
                let hasNew = false;
                for (const order of data.recent_orders) {
                    if (addNotification(order)) hasNew = true;
                }
                if (hasNew) {
                    loadRecentOrders();
                    if (document.getElementById('orders-section').style.display !== 'none') loadAllOrders();
                }
            }
        } catch (error) { console.error('Error checking notifications:', error); }
    }

    function playNotificationSound() { try { audio.play().catch(e => console.log('Audio play failed:', e)); } catch(e) { console.log('Audio error:', e); } }

    function showToastNotification(message, order) {
        const toastContainer = document.createElement('div');
        toastContainer.className = 'toast-notification';
        toastContainer.innerHTML = `<i class="fas fa-shopping-cart"></i><div class="toast-content"><div class="toast-title">🛵 New Order Alert!</div><div class="toast-text">${message}</div><div style="font-size: 11px; color: #ff6b35; margin-top: 5px;">Order #${order.order_number} - ${order.customer_name}</div></div><div class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></div>`;
        document.body.appendChild(toastContainer);
        setTimeout(() => { if (toastContainer.parentElement) toastContainer.remove(); }, 8000);
    }

    function toggleNotifications() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.classList.toggle('show');
        if (dropdown.classList.contains('show')) renderNotificationList();
    }

    document.addEventListener('click', function(event) {
        const dropdown = document.getElementById('notificationDropdown');
        const bell = document.querySelector('.notification-bell');
        if (dropdown && !dropdown.contains(event.target) && bell && !bell.contains(event.target)) dropdown.classList.remove('show');
    });

    window.addEventListener('beforeunload', function() { if (notificationCheckInterval) clearInterval(notificationCheckInterval); });

    // ============ CORE FUNCTIONS ============
    function showSection(section) {
        document.querySelectorAll('[id$="-section"]').forEach(el => el.style.display = 'none');
        const targetSection = document.getElementById(`${section}-section`);
        if (targetSection) targetSection.style.display = 'block';
        document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
        if (event && event.target) event.target.closest('.nav-item').classList.add('active');
        if (section === 'orders') loadAllOrders();
        if (section === 'restaurants') loadRestaurants();
        if (section === 'menu') loadMenuItems();
        if (section === 'drivers') loadDrivers();
        if (section === 'users') loadUsers();
        if (section === 'payments') loadPaymentProofs();
    }

    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}" style="color: ${type === 'success' ? '#22c55e' : '#ef4444'}; margin-right: 8px;"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    function closeModal(modalId) { document.getElementById(modalId).style.display = 'none'; }

    // ============ RESTAURANT CRUD ============
    function openAddRestaurantModal() { document.getElementById('addRestaurantModal').style.display = 'flex'; }
    
    document.getElementById('addRestaurantForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'add_restaurant');
        formData.append('name', document.getElementById('restaurantName').value);
        formData.append('cuisine', document.getElementById('restaurantCuisine').value);
        formData.append('description', document.getElementById('restaurantDesc').value);
        formData.append('delivery_time', document.getElementById('restaurantDelivery').value);
        formData.append('rating', document.getElementById('restaurantRating').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('addRestaurantModal'); document.getElementById('addRestaurantForm').reset(); loadRestaurants(); }
        else showToast(result.message, 'error');
    });

    async function editRestaurant(id) {
        const response = await fetch('../backend/restaurants_api.php');
        const restaurants = await response.json();
        const restaurant = restaurants.find(r => r.id == id);
        if (restaurant) {
            document.getElementById('editRestaurantId').value = restaurant.id;
            document.getElementById('editRestaurantName').value = restaurant.name;
            document.getElementById('editRestaurantCuisine').value = restaurant.category;
            document.getElementById('editRestaurantDesc').value = restaurant.desc || '';
            document.getElementById('editRestaurantDelivery').value = restaurant.delivery + ' min';
            document.getElementById('editRestaurantRating').value = restaurant.rating;
            document.getElementById('editRestaurantModal').style.display = 'flex';
        }
    }

    document.getElementById('editRestaurantForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'edit_restaurant');
        formData.append('id', document.getElementById('editRestaurantId').value);
        formData.append('name', document.getElementById('editRestaurantName').value);
        formData.append('cuisine', document.getElementById('editRestaurantCuisine').value);
        formData.append('description', document.getElementById('editRestaurantDesc').value);
        formData.append('delivery_time', document.getElementById('editRestaurantDelivery').value);
        formData.append('rating', document.getElementById('editRestaurantRating').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editRestaurantModal'); loadRestaurants(); }
        else showToast(result.message, 'error');
    });

    async function deleteRestaurant() {
        if (!confirm('Are you sure you want to delete this restaurant? This will also delete all its menu items!')) return;
        const formData = new FormData();
        formData.append('action', 'delete_restaurant');
        formData.append('id', document.getElementById('editRestaurantId').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editRestaurantModal'); loadRestaurants(); }
        else showToast(result.message, 'error');
    }

    // ============ DRIVER CRUD ============
    function openAddDriverModal() { document.getElementById('addDriverModal').style.display = 'flex'; }
    
    document.getElementById('addDriverForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'add_driver');
        formData.append('name', document.getElementById('driverName').value);
        formData.append('phone', document.getElementById('driverPhone').value);
        formData.append('status', document.getElementById('driverStatus').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('addDriverModal'); document.getElementById('addDriverForm').reset(); loadDrivers(); }
        else showToast(result.message, 'error');
    });

    async function editDriver(id) {
        const response = await fetch('../backend/driver_management.php');
        const drivers = await response.json();
        const driver = drivers.find(d => d.id == id);
        if (driver) {
            document.getElementById('editDriverId').value = driver.id;
            document.getElementById('editDriverName').value = driver.name;
            document.getElementById('editDriverPhone').value = driver.phone;
            document.getElementById('editDriverStatus').value = driver.status || 'Available';
            document.getElementById('editDriverModal').style.display = 'flex';
        }
    }

    document.getElementById('editDriverForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'edit_driver');
        formData.append('id', document.getElementById('editDriverId').value);
        formData.append('name', document.getElementById('editDriverName').value);
        formData.append('phone', document.getElementById('editDriverPhone').value);
        formData.append('status', document.getElementById('editDriverStatus').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editDriverModal'); loadDrivers(); }
        else showToast(result.message, 'error');
    });

    async function deleteDriver() {
        if (!confirm('Are you sure you want to delete this driver?')) return;
        const formData = new FormData();
        formData.append('action', 'delete_driver');
        formData.append('id', document.getElementById('editDriverId').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editDriverModal'); loadDrivers(); }
        else showToast(result.message, 'error');
    }

    // ============ MENU ITEM CRUD ============
    async function openAddMenuItemModal() { await loadRestaurantsForSelect(); document.getElementById('addMenuItemModal').style.display = 'flex'; }
    
    async function loadRestaurantsForSelect() {
        const response = await fetch('../backend/restaurants_api.php');
        const restaurants = await response.json();
        const select = document.getElementById('menuRestaurantId');
        select.innerHTML = restaurants.map(r => `<option value="${r.id}">${r.name}</option>`).join('');
    }

    document.getElementById('addMenuItemForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'add_menu_item');
        formData.append('restaurant_id', document.getElementById('menuRestaurantId').value);
        formData.append('category', document.getElementById('menuCategory').value);
        formData.append('name', document.getElementById('menuName').value);
        formData.append('description', document.getElementById('menuDesc').value);
        formData.append('price', document.getElementById('menuPrice').value);
        formData.append('emoji', document.getElementById('menuEmoji').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('addMenuItemModal'); document.getElementById('addMenuItemForm').reset(); loadMenuItems(); }
        else showToast(result.message, 'error');
    });

    async function editMenuItem(id) {
        const response = await fetch('../backend/menu_management.php?restaurant_id=1');
        const items = await response.json();
        const item = items.find(i => i.id == id);
        if (item) {
            await loadRestaurantsForSelectEdit(item.restaurant_id);
            document.getElementById('editMenuItemId').value = item.id;
            document.getElementById('editMenuCategory').value = item.category;
            document.getElementById('editMenuName').value = item.name;
            document.getElementById('editMenuDesc').value = item.description || '';
            document.getElementById('editMenuPrice').value = item.price;
            document.getElementById('editMenuEmoji').value = item.emoji || '🍔';
            document.getElementById('editMenuItemModal').style.display = 'flex';
        }
    }

    async function loadRestaurantsForSelectEdit(selectedId) {
        const response = await fetch('../backend/restaurants_api.php');
        const restaurants = await response.json();
        const select = document.getElementById('editMenuRestaurantId');
        select.innerHTML = restaurants.map(r => `<option value="${r.id}" ${r.id == selectedId ? 'selected' : ''}>${r.name}</option>`).join('');
    }

    document.getElementById('editMenuItemForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'edit_menu_item');
        formData.append('id', document.getElementById('editMenuItemId').value);
        formData.append('restaurant_id', document.getElementById('editMenuRestaurantId').value);
        formData.append('category', document.getElementById('editMenuCategory').value);
        formData.append('name', document.getElementById('editMenuName').value);
        formData.append('description', document.getElementById('editMenuDesc').value);
        formData.append('price', document.getElementById('editMenuPrice').value);
        formData.append('emoji', document.getElementById('editMenuEmoji').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editMenuItemModal'); loadMenuItems(); }
        else showToast(result.message, 'error');
    });

    async function deleteMenuItem() {
        if (!confirm('Are you sure you want to delete this menu item?')) return;
        const formData = new FormData();
        formData.append('action', 'delete_menu_item');
        formData.append('id', document.getElementById('editMenuItemId').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editMenuItemModal'); loadMenuItems(); }
        else showToast(result.message, 'error');
    }

    // ============ USER CRUD ============
    async function editUser(id) {
        const response = await fetch('../backend/users_api.php');
        const users = await response.json();
        const user = users.find(u => u.id == id);
        if (user) {
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editUserName').value = user.name;
            document.getElementById('editUserEmail').value = user.email;
            document.getElementById('editUserRole').value = user.role;
            document.getElementById('editUserModal').style.display = 'flex';
        }
    }

    document.getElementById('editUserForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('action', 'edit_user');
        formData.append('id', document.getElementById('editUserId').value);
        formData.append('name', document.getElementById('editUserName').value);
        formData.append('email', document.getElementById('editUserEmail').value);
        formData.append('role', document.getElementById('editUserRole').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editUserModal'); loadUsers(); }
        else showToast(result.message, 'error');
    });

    async function deleteUser() {
        if (!confirm('Are you sure you want to delete this user?')) return;
        const formData = new FormData();
        formData.append('action', 'delete_user');
        formData.append('id', document.getElementById('editUserId').value);
        const response = await fetch(window.location.href, { method: 'POST', body: formData });
        const result = await response.json();
        if (result.success) { showToast(result.message, 'success'); closeModal('editUserModal'); loadUsers(); }
        else showToast(result.message, 'error');
    }

    // ============ LOAD FUNCTIONS ============
    async function loadRecentOrders() {
        try {
            const response = await fetch('../backend/order_management.php');
            const orders = await response.json();
            const table = document.querySelector('#recentOrdersTable tbody');
            if (!orders || orders.length === 0) { table.innerHTML = '<tr><td colspan="6" style="text-align: center;">No orders found</td></tr>'; return; }
            table.innerHTML = orders.slice(0, 5).map(order => `
                <tr>
                    <td><strong>#${order.id}</strong></td>
                    <td>${escapeHtml(order.customer)}</td>
                    <td>${parseFloat(order.total).toFixed(2)} ETB</td>
                    <td><span class="status-badge status-${order.status.toLowerCase().replace(/ /g, '_')}">${order.status}</span></td>
                    <td>${order.time}</td>
                    <td><button class="action-btn" style="padding:5px 10px;" onclick="viewOrderDetails('${order.id}')">View</button></td>
                </tr>
            `).join('');
        } catch (error) { console.error('Error:', error); }
    }

    async function loadAllOrders() {
        try {
            const response = await fetch('../backend/order_management.php');
            const orders = await response.json();
            const tableBody = document.getElementById('ordersTableBody');
            if (!orders || orders.length === 0) { tableBody.innerHTML = '<tr><td colspan="7" style="text-align: center;">No orders found</td></tr>'; return; }
            const today = new Date().toDateString();
            const todayOrders = orders.filter(o => new Date(o.time).toDateString() === today);
            document.getElementById('pendingCount').innerHTML = orders.filter(o => o.status === 'Pending').length;
            document.getElementById('todayCount').innerHTML = todayOrders.length;
            document.getElementById('totalCount').innerHTML = orders.length;
            tableBody.innerHTML = orders.map(order => `
                <tr>
                    <td><strong>#${order.id}</strong></td>
                    <td>${escapeHtml(order.customer)}</td>
                    <td style="max-width:250px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${escapeHtml(order.items)}">${escapeHtml(order.items ? order.items.substring(0,40) : '-')}${order.items && order.items.length > 40 ? '...' : ''}</td>
                    <td>${parseFloat(order.total).toFixed(2)} ETB</td>
                    <td><select onchange="updateOrderStatus('${order.id}', this.value)" style="padding:5px 10px; border-radius:20px; background:${getStatusColor(order.status)}; color:white; border:none;"><option value="Pending" ${order.status === 'Pending' ? 'selected' : ''}>Pending</option><option value="Preparing" ${order.status === 'Preparing' ? 'selected' : ''}>Preparing</option><option value="Out for delivery" ${order.status === 'Out for delivery' ? 'selected' : ''}>Out for delivery</option><option value="Delivered" ${order.status === 'Delivered' ? 'selected' : ''}>Delivered</option></select></td>
                    <td>${order.time}</td>
                    <td>
                        <button class="action-btn" style="padding:5px 10px; background:#3b82f6; color:white; border:none; border-radius:8px;" onclick="viewOrderDetails('${order.id}')"><i class="fas fa-eye"></i> View</button>
                        <button class="action-btn" style="padding:5px 10px; background:#8b5cf6; color:white; border:none; border-radius:8px; margin-left:5px;" onclick="assignToChef('${order.id}')"><i class="fas fa-utensils"></i> Kitchen</button>
                    </td>
                </tr>
            `).join('');
        } catch (error) { console.error('Error loading orders:', error); }
    }

    async function updateOrderStatus(orderId, newStatus) {
        const formData = new FormData();
        formData.append('order_id', orderId);
        formData.append('status', newStatus.toLowerCase().replace(/ /g, '_'));
        try {
            const response = await fetch('../backend/order_management.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { showToast('Order status updated!', 'success'); loadAllOrders(); loadRecentOrders(); }
            else showToast('Error updating order', 'error');
        } catch (error) { showToast('Error updating order', 'error'); }
    }

    async function viewOrderDetails(orderId) {
        const modal = document.getElementById('orderModal');
        const modalBody = document.getElementById('orderModalBody');
        modal.style.display = 'flex';
        modalBody.innerHTML = '<div style="text-align:center; padding:40px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        try {
            const response = await fetch('../backend/order_management.php');
            const orders = await response.json();
            const order = orders.find(o => o.id === orderId);
            if (!order) { modalBody.innerHTML = '<div style="text-align:center; padding:40px;">Order not found</div>'; return; }
            const statusColor = getStatusColor(order.status);
            modalBody.innerHTML = `
                <div class="detail-row"><div class="detail-label">Order Number:</div><div class="detail-value"><strong>#${escapeHtml(order.id)}</strong></div></div>
                <div class="detail-row"><div class="detail-label">Customer:</div><div class="detail-value">${escapeHtml(order.customer)}</div></div>
                <div class="detail-row"><div class="detail-label">Date:</div><div class="detail-value">${escapeHtml(order.time)}</div></div>
                <div class="detail-row"><div class="detail-label">Status:</div><div class="detail-value"><span style="background:${statusColor}20; color:${statusColor}; padding:5px 12px; border-radius:20px;">${order.status}</span></div></div>
                <div class="detail-row"><div class="detail-label">Items:</div><div class="detail-value"><div class="order-items-list">${formatOrderItems(order.items)}</div></div></div>
                <div class="detail-row"><div class="detail-label">Total:</div><div class="detail-value"><strong style="color:#ff6b35; font-size:18px;">${parseFloat(order.total).toFixed(2)} ETB</strong></div></div>
            `;
        } catch (error) { modalBody.innerHTML = '<div style="text-align:center; padding:40px;">Error loading details</div>'; }
    }

    function assignToChef(orderId) {
        if(confirm('Forward this order to the kitchen?')) {
            fetch('../backend/assign_to_chef.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_id: orderId })
            }).then(res => res.json()).then(data => {
                if(data.success) showToast('Order forwarded to kitchen', 'success');
                else showToast(data.message || 'Error forwarding order', 'error');
                loadAllOrders();
                loadRecentOrders();
            }).catch(error => {
                showToast('Error forwarding order', 'error');
            });
        }
    }

    function formatOrderItems(itemsSummary) {
        if (!itemsSummary) return '<div>No items</div>';
        return itemsSummary.split(',').map(item => {
            const match = item.trim().match(/(.+?)\s*x\s*(\d+)/i);
            if (match) return `<div class="order-item"><span>${escapeHtml(match[1].trim())}</span><span>Quantity: ${match[2]}</span></div>`;
            return `<div class="order-item"><span>${escapeHtml(item.trim())}</span><span>Quantity: 1</span></div>`;
        }).join('');
    }

    function getStatusColor(status) {
        switch(status.toLowerCase()) {
            case 'pending': return '#f59e0b';
            case 'preparing': return '#3b82f6';
            case 'out for delivery': return '#8b5cf6';
            case 'delivered': return '#22c55e';
            default: return '#6b7280';
        }
    }

    async function loadRestaurants() {
        try {
            const response = await fetch('../backend/restaurants_api.php');
            const restaurants = await response.json();
            const table = document.querySelector('#restaurantsTable tbody');
            if (restaurants && restaurants.length > 0) {
                table.innerHTML = restaurants.map(r => `
                    <tr>
                        <td>${r.id}</td>
                        <td>${escapeHtml(r.name)}</td>
                        <td>${escapeHtml(r.category)}</td>
                        <td>⭐ ${r.rating}</td>
                        <td>${r.delivery} min</td>
                        <td><button class="edit-btn" onclick="editRestaurant(${r.id})"><i class="fas fa-edit"></i> Edit</button></td>
                    </tr>
                `).join('');
            } else { table.innerHTML = '<tr><td colspan="6">No restaurants found</td></tr>'; }
        } catch (error) { console.error('Error:', error); }
    }

    async function loadMenuItems() {
        try {
            const response = await fetch('../backend/menu_management.php?restaurant_id=1');
            const items = await response.json();
            const table = document.querySelector('#menuTable tbody');
            if (Array.isArray(items) && items.length > 0) {
                table.innerHTML = items.map(item => `
                    <tr>
                        <td>${item.id}</td>
                        <td>${escapeHtml(item.name)}</td>
                        <td>${escapeHtml(item.category)}</td>
                        <td>${item.price} ETB</td>
                        <td>Restaurant #${item.restaurant_id}</td>
                        <td><button class="edit-btn" onclick="editMenuItem(${item.id})"><i class="fas fa-edit"></i> Edit</button></td>
                    </tr>
                `).join('');
            } else { table.innerHTML = '<tr><td colspan="6">No menu items found</td></tr>'; }
        } catch (error) { console.error('Error:', error); }
    }

    async function loadDrivers() {
        try {
            const response = await fetch('../backend/driver_management.php');
            const drivers = await response.json();
            const table = document.querySelector('#driversTable tbody');
            if (Array.isArray(drivers) && drivers.length > 0) {
                table.innerHTML = drivers.map(d => `
                    <tr>
                        <td>${d.id}</td>
                        <td>${escapeHtml(d.name)}</td>
                        <td>${d.phone}</td>
                        <td><span class="status-badge">${d.status || 'Available'}</span></td>
                        <td>${d.deliveriesToday || 0}</td>
                        <td>⭐ ${d.rating || 5}</td>
                        <td><button class="edit-btn" onclick="editDriver(${d.id})"><i class="fas fa-edit"></i> Edit</button></td>
                    </tr>
                `).join('');
            } else { table.innerHTML = '<tr><td colspan="7">No drivers found</td></tr>'; }
        } catch (error) { console.error('Error:', error); }
    }

    async function loadUsers() {
        try {
            const response = await fetch('../backend/users_api.php');
            const users = await response.json();
            const table = document.querySelector('#usersTable tbody');
            if (Array.isArray(users) && users.length > 0) {
                table.innerHTML = users.map(u => `
                    <tr>
                        <td>${u.id}</td>
                        <td>${escapeHtml(u.name)}</td>
                        <td>${escapeHtml(u.email)}</td>
                        <td><span class="status-badge">${u.role}</span></td>
                        <td>${u.created_at || '-'}</td>
                        <td><button class="edit-btn" onclick="editUser(${u.id})"><i class="fas fa-edit"></i> Edit</button></td>
                    </tr>
                `).join('');
            } else { table.innerHTML = '<tr><td colspan="6">No users found</td></tr>'; }
        } catch (error) { console.error('Error:', error); }
    }

    async function loadPaymentProofs() {
        try {
            const response = await fetch('../backend/get_payment_proofs.php');
            const proofs = await response.json();
            const tableBody = document.getElementById('paymentsTableBody');
            if (!proofs || proofs.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="9" style="text-align: center;">No payment verification requests</td></tr>';
                document.getElementById('pendingPaymentsCount').innerHTML = '0';
                document.getElementById('approvedPaymentsCount').innerHTML = '0';
                document.getElementById('rejectedPaymentsCount').innerHTML = '0';
                return;
            }
            const pending = proofs.filter(p => p.status === 'pending').length;
            const approved = proofs.filter(p => p.status === 'approved').length;
            const rejected = proofs.filter(p => p.status === 'rejected').length;
            document.getElementById('pendingPaymentsCount').innerHTML = pending;
            document.getElementById('approvedPaymentsCount').innerHTML = approved;
            document.getElementById('rejectedPaymentsCount').innerHTML = rejected;
            tableBody.innerHTML = proofs.map(proof => {
                let proofHtml = '';
                if (proof.proof_image) {
                    const imageUrl = '/food_delivery/' + proof.proof_image;
                    proofHtml = `<a href="#" onclick="viewPaymentProof('${imageUrl}'); return false;" style="color: #22c55e;"><i class="fas fa-image"></i> View Proof</a>`;
                } else {
                    proofHtml = '<span style="color: #999;">No proof</span>';
                }
                let statusClass = proof.status === 'pending' ? 'status-pending' : (proof.status === 'approved' ? 'status-delivered' : 'status-pending');
                let statusText = proof.status === 'pending' ? 'Pending' : (proof.status === 'approved' ? 'Approved' : 'Rejected');
                return `
                    <tr>
                        <td><strong>#${escapeHtml(proof.order_number)}</strong></td>
                        <td>${escapeHtml(proof.customer_name)}</td>
                        <td>${parseFloat(proof.amount).toFixed(2)} ETB</td>
                        <td>${proof.payment_method.toUpperCase()}</td>
                        <td>${escapeHtml(proof.transaction_id || '-')}</td>
                        <td>${proofHtml}</td>
                        <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                        <td>${new Date(proof.submitted_at).toLocaleString()}</td>
                        <td>${proof.status === 'pending' ? `<button class="edit-btn" onclick="verifyPayment(${proof.id}, 'approved')">Approve</button><button class="delete-btn" onclick="verifyPayment(${proof.id}, 'rejected')">Reject</button>` : `<button class="edit-btn" onclick="viewPaymentDetails(${proof.id})">View</button>`}</td>
                    </tr>
                `;
            }).join('');
        } catch (error) { console.error('Error loading payment proofs:', error); }
    }

    function viewPaymentProof(imageUrl) {
        const modal = document.getElementById('paymentModal');
        const modalBody = document.getElementById('paymentModalBody');
        modal.style.display = 'flex';
        modalBody.innerHTML = `
            <div style="text-align: center;">
                <img src="${imageUrl}" style="max-width: 100%; max-height: 70vh; border-radius: 8px; margin-bottom: 10px;" onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23999\' stroke-width=\'2\'%3E%3Crect x=\'3\' y=\'3\' width=\'18\' height=\'18\' rx=\'2\' ry=\'2\'%3E%3C/rect%3E%3Ccircle cx=\'8.5\' cy=\'8.5\' r=\'1.5\'%3E%3C/circle%3E%3Cpolyline points=\'21 15 16 10 5 21\'%3E%3C/polyline%3E%3C/svg%3E';">
                <div style="margin-top: 15px;">
                    <button class="btn-submit" onclick="closeModal('paymentModal')" style="width: auto; padding: 8px 20px;">Close</button>
                    <a href="${imageUrl}" download class="btn-submit" style="width: auto; padding: 8px 20px; background: #3b82f6; text-decoration: none; display: inline-block;">Download</a>
                </div>
            </div>
        `;
    }

    async function viewPaymentDetails(proofId) {
        const modal = document.getElementById('paymentModal');
        const modalBody = document.getElementById('paymentModalBody');
        modal.style.display = 'flex';
        modalBody.innerHTML = '<div style="text-align:center; padding:40px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        try {
            const response = await fetch(`../backend/get_payment_proofs.php?id=${proofId}`);
            const proof = await response.json();
            let imageHtml = '';
            if (proof.proof_image) {
                const imageUrl = '/food_delivery/' + proof.proof_image;
                imageHtml = `<div style="text-align: center;"><img src="${imageUrl}" style="max-width: 300px; border-radius: 8px; border: 1px solid #ddd; cursor: pointer;" onclick="viewPaymentProof('${imageUrl}')"><div style="margin-top: 8px;"><small><a href="${imageUrl}" download style="color: #22c55e;">Download Image</a></small></div></div>`;
            } else {
                imageHtml = '<p style="color: #999;">No proof image available</p>';
            }
            modalBody.innerHTML = `
                <div class="detail-row"><div class="detail-label">Order Number:</div><div class="detail-value"><strong>#${escapeHtml(proof.order_number)}</strong></div></div>
                <div class="detail-row"><div class="detail-label">Customer:</div><div class="detail-value">${escapeHtml(proof.customer_name)}<br><small>${escapeHtml(proof.customer_phone)}</small></div></div>
                <div class="detail-row"><div class="detail-label">Amount:</div><div class="detail-value"><strong style="color:#ff6b35;">${parseFloat(proof.amount).toFixed(2)} ETB</strong></div></div>
                <div class="detail-row"><div class="detail-label">Payment Method:</div><div class="detail-value">${proof.payment_method.toUpperCase()}</div></div>
                <div class="detail-row"><div class="detail-label">Transaction ID:</div><div class="detail-value">${escapeHtml(proof.transaction_id || 'N/A')}</div></div>
                <div class="detail-row"><div class="detail-label">Payment Proof:</div><div class="detail-value">${imageHtml}</div></div>
                <div class="detail-row"><div class="detail-label">Customer Notes:</div><div class="detail-value">${escapeHtml(proof.notes || 'No notes')}</div></div>
                <div class="detail-row"><div class="detail-label">Status:</div><div class="detail-value"><span class="status-badge status-${proof.status}">${proof.status === 'pending' ? 'Pending' : proof.status === 'approved' ? 'Approved' : 'Rejected'}</span></div></div>
                ${proof.admin_notes ? `<div class="detail-row"><div class="detail-label">Admin Notes:</div><div class="detail-value">${escapeHtml(proof.admin_notes)}</div></div>` : ''}
                ${proof.status === 'pending' ? `<div style="margin-top: 20px; display: flex; gap: 10px;"><button class="btn-submit" onclick="verifyPayment(${proof.id}, 'approved'); closeModal('paymentModal');" style="background: #22c55e;">Approve Payment</button><button class="btn-submit btn-delete" onclick="verifyPayment(${proof.id}, 'rejected'); closeModal('paymentModal');">Reject Payment</button></div>` : ''}
            `;
        } catch (error) { modalBody.innerHTML = '<div style="text-align:center; padding:40px;">Error loading details</div>'; }
    }

    async function verifyPayment(proofId, action) {
        if (!confirm(`${action === 'approved' ? 'Approve' : 'Reject'} this payment?`)) return;
        const adminNotes = action === 'rejected' ? prompt('Please provide a reason for rejection (optional):') : '';
        const formData = new FormData();
        formData.append('proof_id', proofId);
        formData.append('action', action);
        if (adminNotes) formData.append('admin_notes', adminNotes);
        try {
            const response = await fetch('../backend/verify_payment.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) { showToast(`Payment ${action}ed successfully!`, 'success'); loadPaymentProofs(); }
            else { showToast(result.message || 'Error updating payment', 'error'); }
        } catch (error) { showToast('Error processing request', 'error'); }
    }

    function refreshOrders() { loadAllOrders(); showToast('Refreshing orders...', 'info'); }
    function generateReport() { showSection('reports'); }
    function downloadReport() { const range = document.getElementById('reportRange').value; window.location.href = `../backend/export_report.php?range=${range}`; }
    function escapeHtml(str) { if (!str) return ''; return str.replace(/[&<>]/g, m => m === '&' ? '&amp;' : m === '<' ? '&lt;' : '&gt;'); }

    function initCharts() {
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        revenueChart = new Chart(revenueCtx, { type: 'line', data: { labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], datasets: [{ label: 'Revenue (ETB)', data: [12500, 14200, 13800, 15600, 18900, 21000, 19800], borderColor: '#ff6b35', backgroundColor: 'rgba(255,107,53,0.1)', tension: 0.4, fill: true }] }, options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } } });
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        statusChart = new Chart(statusCtx, { type: 'doughnut', data: { labels: ['Pending', 'Preparing', 'Out for Delivery', 'Delivered'], datasets: [{ data: [12, 18, 25, 45], backgroundColor: ['#fbbf24', '#3b82f6', '#f97316', '#22c55e'], borderWidth: 0 }] }, options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } } });
    }

    document.addEventListener('DOMContentLoaded', function() { 
        loadRecentOrders(); 
        initCharts(); 
        document.getElementById('dashboard-section').style.display = 'block';
        loadNotificationsFromStorage();
        notificationCheckInterval = setInterval(checkNewOrders, 10000);
        checkNewOrders();
    });
</script>
</body>
</html>