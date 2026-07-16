<?php
require_once 'includes/db.php';

header('Content-Type: application/json');

$orderNumber = $_GET['order_number'] ?? '';

if (empty($orderNumber)) {
    echo json_encode(['error' => 'Missing order number']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();

    if ($order) {
        $status = $order['status'];
        
        // Auto-update status based on time (simulation)
        $created_time = strtotime($order['created_at']);
        $elapsed = time() - $created_time;
        
        if ($status === 'pending' && $elapsed > 10) {
            $status = 'preparing';
            $stmt = $pdo->prepare("UPDATE orders SET status = 'preparing' WHERE order_number = ?");
            $stmt->execute([$orderNumber]);
        }
        if ($status === 'preparing' && $elapsed > 30) {
            $status = 'out_for_delivery';
            $stmt = $pdo->prepare("UPDATE orders SET status = 'out_for_delivery' WHERE order_number = ?");
            $stmt->execute([$orderNumber]);
        }
        if ($status === 'out_for_delivery' && $elapsed > 60) {
            $status = 'delivered';
            $stmt = $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE order_number = ?");
            $stmt->execute([$orderNumber]);
        }
        
        echo json_encode([
            'status' => $status,
            'payment_status' => $order['payment_status'] ?? 'pending',
            'payment_method' => $order['payment_method'] ?? 'cash',
            'eta_minutes' => $order['eta_minutes'] ?? '20-30',
            'items_summary' => $order['items_summary'],
            'total_price' => $order['total_price'],
            'driver' => [
                'name' => 'Abraham Tesfaye',
                'phone' => '+251 911 234 567'
            ]
        ]);
    } else {
        echo json_encode(['status' => 'Not Found']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>