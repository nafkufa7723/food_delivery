<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

$user = requireAuth(['driver']);

try {
    // Driver earns 15% of the total price per delivery
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total_trips, SUM(total_price * 0.15) as total_earnings 
        FROM orders 
        WHERE assigned_driver_id = ? AND status = 'delivered'
    ");
    $stmt->execute([$user['driver_id']]);
    echo json_encode($stmt->fetch());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}