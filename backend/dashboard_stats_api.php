<?php
require_once 'includes/db.php';

// Ensure user is Admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

header('Content-Type: application/json');

try {
    // No changes needed here, this file was already updated correctly in the previous turn.
    // This diff is just to confirm no further changes are required based on the current context.
    // Revenue Today
    $revenueStmt = $pdo->query("SELECT SUM(total_price) as total FROM orders WHERE DATE(created_at) = CURDATE()");
    $revenueToday = $revenueStmt->fetch()['total'] ?? 0;

    // Orders Today
    $ordersTodayStmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()");
    $ordersToday = $ordersTodayStmt->fetch()['count'];

    // Active Orders
    $activeStmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE status IN ('pending', 'preparing', 'out_for_delivery')");
    $activeOrders = $activeStmt->fetch()['count'];

    // Avg Rating
    $ratingStmt = $pdo->query("SELECT AVG(rating) as avg FROM restaurants");
    $avgRating = round($ratingStmt->fetch()['avg'] ?? 0, 1);
    // Placeholder for change vs yesterday/last week (requires more complex logic and historical data)
    // For this request, these values remain static.
    $revenueChange = '↑ 18%';
    $ordersChange = '↑ 12 more';
    $ratingChange = '↑ 0.1';

    echo json_encode([
        'revenueToday' => $revenueToday,
        'ordersToday' => $ordersToday,
        'activeOrders' => $activeOrders,
        'avgRating' => $avgRating,
        'revenueChange' => $revenueChange,
        'ordersChange' => $ordersChange,
        'ratingChange' => $ratingChange
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>