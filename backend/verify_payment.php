<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$proof_id = $_POST['proof_id'] ?? 0;
$action = $_POST['action'] ?? '';
$admin_notes = $_POST['admin_notes'] ?? '';

if (!$proof_id || !in_array($action, ['approved', 'rejected'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Update payment proof status
    $stmt = $pdo->prepare("UPDATE payment_proofs SET status = ?, reviewed_at = NOW(), reviewed_by = ?, admin_notes = ? WHERE id = ?");
    $stmt->execute([$action, $_SESSION['user_name'] ?? 'Admin', $admin_notes, $proof_id]);
    
    // Get order number and restaurant_id
    $stmt = $pdo->prepare("SELECT p.order_number, o.restaurant_id FROM payment_proofs p JOIN orders o ON p.order_number = o.order_number WHERE p.id = ?");
    $stmt->execute([$proof_id]);
    $result = $stmt->fetch();
    $order_number = $result['order_number'];
    $restaurant_id = $result['restaurant_id'];
    
    if ($action === 'approved') {
        // Update order status to 'pending' (ready for chef)
        $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'paid', status = 'pending' WHERE order_number = ?");
        $stmt->execute([$order_number]);
        
        // Add to timeline
        $stmt = $pdo->prepare("INSERT INTO order_timeline (order_number, status, updated_by, notes) VALUES (?, 'payment_verified', ?, ?)");
        $stmt->execute([$order_number, $_SESSION['user_name'], 'Payment verified and forwarded to kitchen']);
        
        // Notify chef
        $stmt = $pdo->prepare("SELECT user_id FROM chefs WHERE restaurant_id = ?");
        $stmt->execute([$restaurant_id]);
        $chef = $stmt->fetch();
        
        if ($chef) {
            $stmt = $pdo->prepare("INSERT INTO role_notifications (user_id, order_number, title, message, type) VALUES (?, ?, ?, ?, 'new_order')");
            $stmt->execute([$chef['user_id'], $order_number, 'New Order Assigned', "New order #{$order_number} has been assigned to your kitchen. Please start preparing.", 'new_order']);
        }
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET payment_status = 'failed', status = 'cancelled' WHERE order_number = ?");
        $stmt->execute([$order_number]);
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => $action === 'approved' ? 'Payment approved. Order forwarded to kitchen.' : 'Payment rejected', 'order_number' => $order_number]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>