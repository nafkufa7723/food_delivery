<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$order_id = $input['order_id'] ?? '';

if (!$order_id) {
    echo json_encode(['success' => false, 'message' => 'Order ID required']);
    exit;
}

try {
    // Get order details
    $stmt = $pdo->prepare("SELECT order_number, restaurant_id FROM orders WHERE order_number = ? OR id = ?");
    $stmt->execute([$order_id, $order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    // Update order status to pending (ready for chef)
    $stmt = $pdo->prepare("UPDATE orders SET status = 'pending' WHERE order_number = ?");
    $stmt->execute([$order['order_number']]);
    
    // Add to timeline
    $stmt = $pdo->prepare("INSERT INTO order_timeline (order_number, status, updated_by, notes) VALUES (?, 'forwarded_to_kitchen', ?, ?)");
    $stmt->execute([$order['order_number'], $_SESSION['user_name'], 'Order forwarded to kitchen']);
    
    // Get chef for this restaurant
    $stmt = $pdo->prepare("SELECT user_id FROM chefs WHERE restaurant_id = ?");
    $stmt->execute([$order['restaurant_id']]);
    $chef = $stmt->fetch();
    
    if ($chef) {
        $stmt = $pdo->prepare("INSERT INTO role_notifications (user_id, order_number, title, message, type) VALUES (?, ?, ?, ?, 'new_order')");
        $stmt->execute([$chef['user_id'], $order['order_number'], 'New Order Assigned', "New order #{$order['order_number']} has been assigned to your kitchen. Please start preparing.", 'new_order']);
    }
    
    echo json_encode(['success' => true, 'message' => 'Order forwarded to kitchen']);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>