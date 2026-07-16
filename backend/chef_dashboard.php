<?php
session_start();
require_once 'includes/db.php';

// Check if user is chef
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'chef') {
    header('Location: login.php');
    exit;
}

// Get chef's restaurant ID
$stmt = $pdo->prepare("SELECT restaurant_id FROM chefs WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$chef = $stmt->fetch();
$restaurant_id = $chef['restaurant_id'] ?? 0;

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $order_number = $_POST['order_number'] ?? '';
    $action = $_POST['action'] ?? '';
    
    $status_map = [
        'start_preparing' => 'preparing',
        'mark_ready' => 'ready_for_pickup',
        'mark_completed' => 'completed'
    ];
    
    if (isset($status_map[$action])) {
        $new_status = $status_map[$action];
        $stmt = $pdo->prepare("UPDATE orders SET status = ?, chef_notes = ? WHERE order_number = ?");
        $stmt->execute([$new_status, $_POST['notes'] ?? '', $order_number]);
        
        // Add to timeline
        $stmt = $pdo->prepare("INSERT INTO order_timeline (order_number, status, updated_by) VALUES (?, ?, ?)");
        $stmt->execute([$order_number, $new_status, $_SESSION['user_name']]);
        
        echo json_encode(['success' => true]);
        exit;
    }
}

// Fetch orders for this restaurant
$stmt = $pdo->prepare("
    SELECT o.*, 
           CASE 
               WHEN o.status = 'pending' THEN 'New Order'
               WHEN o.status = 'preparing' THEN 'Preparing'
               WHEN o.status = 'ready_for_pickup' THEN 'Ready for Pickup'
               WHEN o.status = 'out_for_delivery' THEN 'Out for Delivery'
               WHEN o.status = 'delivered' THEN 'Completed'
               ELSE o.status
           END as status_label
    FROM orders o 
    WHERE o.restaurant_id = ? 
    ORDER BY 
        CASE 
            WHEN o.status = 'pending' THEN 1
            WHEN o.status = 'preparing' THEN 2
            WHEN o.status = 'ready_for_pickup' THEN 3
            ELSE 4
        END,
        o.created_at ASC
");
$stmt->execute([$restaurant_id]);
$orders = $stmt->fetchAll();

// Get statistics
$stats = [
    'new_orders' => count(array_filter($orders, fn($o) => $o['status'] === 'pending')),
    'preparing' => count(array_filter($orders, fn($o) => $o['status'] === 'preparing')),
    'ready' => count(array_filter($orders, fn($o) => $o['status'] === 'ready_for_pickup')),
    'completed_today' => count(array_filter($orders, fn($o) => $o['status'] === 'delivered' && date('Y-m-d', strtotime($o['created_at'])) === date('Y-m-d')))
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chef Dashboard - FreshTable</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f5f7fa; }
        
        .sidebar { width: 280px; background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%); color: white; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header .logo { font-size: 24px; font-weight: 800; display: flex; align-items: center; gap: 10px; }
        .sidebar-header .logo i { color: #ff6b35; }
        .nav-item { padding: 15px 25px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,0.7); }
        .nav-item:hover, .nav-item.active { background: rgba(255,107,53,0.2); color: #ff6b35; }
        
        .main-content { margin-left: 280px; padding: 20px 30px; }
        .top-bar { background: white; border-radius: 16px; padding: 15px 25px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 20px; padding: 20px; text-align: center; }
        .stat-value { font-size: 32px; font-weight: 800; color: #ff6b35; }
        .stat-label { color: #666; margin-top: 5px; }
        
        .orders-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 25px; }
        .order-card { background: white; border-radius: 20px; padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .order-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .order-number { font-weight: 800; font-size: 18px; }
        .order-status { padding: 4px 12px; border-radius: 50px; font-size: 12px; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #d97706; }
        .status-preparing { background: #dbeafe; color: #2563eb; }
        .status-ready_for_pickup { background: #d1fae5; color: #059669; }
        
        .order-items { margin: 15px 0; max-height: 150px; overflow-y: auto; }
        .order-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        
        .action-buttons { display: flex; gap: 10px; margin-top: 15px; }
        .btn-start { background: #3b82f6; color: white; border: none; padding: 10px; border-radius: 12px; cursor: pointer; font-weight: 600; flex: 1; }
        .btn-ready { background: #22c55e; color: white; border: none; padding: 10px; border-radius: 12px; cursor: pointer; font-weight: 600; flex: 1; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: white; border-radius: 20px; max-width: 500px; width: 90%; padding: 25px; }
        .modal-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        
        .toast { position: fixed; bottom: 20px; right: 20px; background: white; padding: 12px 20px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); z-index: 1100; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header"><div class="logo"><i class="fas fa-utensils"></i> Chef Panel</div></div>
    <div class="nav-item active" onclick="showTab('orders')"><i class="fas fa-clipboard-list"></i> Orders</div>
    <div class="nav-item" onclick="showTab('completed')"><i class="fas fa-check-circle"></i> Completed</div>
    <div class="nav-item" onclick="location.href='../frontend/index.php'"><i class="fas fa-home"></i> Back to Site</div>
    <div class="nav-item" onclick="location.href='login.php?logout=1'"><i class="fas fa-sign-out-alt"></i> Logout</div>
</div>

<div class="main-content">
    <div class="top-bar">
        <div><h2>👨‍🍳 Chef Dashboard</h2><p>Manage your kitchen orders</p></div>
        <div>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-value" id="newCount"><?php echo $stats['new_orders']; ?></div><div class="stat-label">New Orders</div></div>
        <div class="stat-card"><div class="stat-value" id="preparingCount"><?php echo $stats['preparing']; ?></div><div class="stat-label">Preparing</div></div>
        <div class="stat-card"><div class="stat-value" id="readyCount"><?php echo $stats['ready']; ?></div><div class="stat-label">Ready for Pickup</div></div>
        <div class="stat-card"><div class="stat-value" id="completedCount"><?php echo $stats['completed_today']; ?></div><div class="stat-label">Completed Today</div></div>
    </div>
    
    <div id="ordersTab">
        <div class="orders-container" id="ordersContainer"></div>
    </div>
    <div id="completedTab" style="display: none;">
        <div class="orders-container" id="completedContainer"></div>
    </div>
</div>

<div id="notesModal" class="modal">
    <div class="modal-content">
        <div class="modal-header"><h3>Add Preparation Notes</h3><button onclick="closeModal()">&times;</button></div>
        <textarea id="modalNotes" rows="4" style="width:100%; padding:10px; border-radius:10px; border:1px solid #ddd;" placeholder="Add any special notes about this order..."></textarea>
        <button class="btn-start" style="margin-top:15px;" onclick="confirmAction()">Confirm</button>
    </div>
</div>

<script>
    let currentOrder = null;
    let currentAction = null;
    let allOrders = <?php echo json_encode($orders); ?>;
    
    function showTab(tab) {
        document.getElementById('ordersTab').style.display = tab === 'orders' ? 'block' : 'none';
        document.getElementById('completedTab').style.display = tab === 'completed' ? 'block' : 'none';
        renderOrders();
    }
    
    function renderOrders() {
        const activeOrders = allOrders.filter(o => o.status !== 'delivered');
        const completedOrders = allOrders.filter(o => o.status === 'delivered');
        
        document.getElementById('ordersContainer').innerHTML = activeOrders.map(order => `
            <div class="order-card">
                <div class="order-header">
                    <span class="order-number">#${order.order_number}</span>
                    <span class="order-status status-${order.status}">${getStatusLabel(order.status)}</span>
                </div>
                <div><strong>Customer:</strong> ${order.customer_name}</div>
                <div><strong>Time:</strong> ${new Date(order.created_at).toLocaleTimeString()}</div>
                <div class="order-items"><strong>Items:</strong><br>${formatItems(order.items_summary)}</div>
                ${order.chef_notes ? `<div><strong>Notes:</strong> ${order.chef_notes}</div>` : ''}
                ${renderActions(order)}
            </div>
        `).join('');
        
        document.getElementById('completedContainer').innerHTML = completedOrders.map(order => `
            <div class="order-card">
                <div class="order-header">
                    <span class="order-number">#${order.order_number}</span>
                    <span class="order-status status-delivered">✅ Completed</span>
                </div>
                <div><strong>Customer:</strong> ${order.customer_name}</div>
                <div><strong>Completed:</strong> ${new Date(order.created_at).toLocaleString()}</div>
                <div class="order-items"><strong>Items:</strong><br>${formatItems(order.items_summary)}</div>
            </div>
        `).join('');
        
        // Update stats
        document.getElementById('newCount').innerHTML = allOrders.filter(o => o.status === 'pending').length;
        document.getElementById('preparingCount').innerHTML = allOrders.filter(o => o.status === 'preparing').length;
        document.getElementById('readyCount').innerHTML = allOrders.filter(o => o.status === 'ready_for_pickup').length;
    }
    
    function getStatusLabel(status) {
        const labels = { 'pending': '🆕 New Order', 'preparing': '🍳 Preparing', 'ready_for_pickup': '✅ Ready for Pickup', 'out_for_delivery': '🛵 Out for Delivery', 'delivered': '🎉 Completed' };
        return labels[status] || status;
    }
    
    function formatItems(items) {
        if (!items) return 'No items';
        return items.split(',').map(i => `<div class="order-item"><span>${i.trim()}</span></div>`).join('');
    }
    
    function renderActions(order) {
        if (order.status === 'pending') {
            return `<div class="action-buttons"><button class="btn-start" onclick="openModal('${order.order_number}', 'start_preparing')">▶️ Start Preparing</button></div>`;
        } else if (order.status === 'preparing') {
            return `<div class="action-buttons"><button class="btn-ready" onclick="openModal('${order.order_number}', 'mark_ready')">✅ Mark Ready for Pickup</button></div>`;
        } else if (order.status === 'ready_for_pickup') {
            return `<div class="action-buttons"><button class="btn-start" style="background:#8b5cf6;" onclick="confirmActionWithNoModal('${order.order_number}', 'mark_completed')">📦 Confirm Completion</button></div>`;
        }
        return '';
    }
    
    function openModal(orderNumber, action) {
        currentOrder = orderNumber;
        currentAction = action;
        document.getElementById('notesModal').style.display = 'flex';
    }
    
    function closeModal() { document.getElementById('notesModal').style.display = 'none'; }
    
    function confirmAction() {
        const notes = document.getElementById('modalNotes').value;
        performAction(currentOrder, currentAction, notes);
        closeModal();
    }
    
    function confirmActionWithNoModal(orderNumber, action) {
        performAction(orderNumber, action, '');
    }
    
    async function performAction(orderNumber, action, notes) {
        const formData = new FormData();
        formData.append('order_number', orderNumber);
        formData.append('action', action);
        if (notes) formData.append('notes', notes);
        
        try {
            const response = await fetch(window.location.href, { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                showToast('Order status updated!', 'success');
                location.reload();
            }
        } catch (error) { showToast('Error updating order', 'error'); }
    }
    
    function showToast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    renderOrders();
</script>
</body>
</html>