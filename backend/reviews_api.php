<?php
require_once 'includes/db.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['error' => 'Login required']);
            exit;
        }

        $orderId = $_POST['order_id'] ?? '';
        $restaurantId = $_POST['restaurant_id'] ?? 0;
        $rating = intval($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if (!$orderId || !$restaurantId || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'error' => 'Invalid review data']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO reviews (order_id, restaurant_id, customer_name, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$orderId, $restaurantId, $_SESSION['user_name'], $rating, $comment]);
        echo json_encode(['success' => true, 'message' => 'Review submitted successfully!']);
    } elseif ($method === 'GET') {
        $restaurantId = $_GET['restaurant_id'] ?? 0;
        if (!$restaurantId) { echo json_encode([]); exit; }

        $stmt = $pdo->prepare("SELECT customer_name, rating, comment, DATE_FORMAT(created_at, '%b %d, %Y') as date FROM reviews WHERE restaurant_id = ? ORDER BY created_at DESC");
        $stmt->execute([$restaurantId]);
        $reviews = $stmt->fetchAll();
        echo json_encode($reviews);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>